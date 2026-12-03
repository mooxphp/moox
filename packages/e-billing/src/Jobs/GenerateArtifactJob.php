<?php

declare(strict_types=1);

namespace Moox\EBilling\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Moox\EBilling\Actions\ApplyUploadedRecipientEmailAction;
use Moox\EBilling\Actions\DiscardIdenticalContentDuplicateAction;
use Moox\EBilling\Actions\ScheduleMasterDataRecheckAction;
use Moox\EBilling\Adapters\ZugferdInvoiceAdapter;
use Moox\EBilling\Contracts\PdfaNormalizerInterface;
use Moox\EBilling\Contracts\SourcePdfPreparerInterface;
use Moox\EBilling\Data\EffectiveFormat;
use Moox\EBilling\Data\Invoice as InvoiceDto;
use Moox\EBilling\Enums\EBillingAttachmentProcessingStatus;
use Moox\EBilling\Events\ArtifactGenerated;
use Moox\EBilling\Formats\ArtifactKind;
use Moox\EBilling\Formats\Contracts\HybridArtifactGeneratorStrategyInterface;
use Moox\EBilling\Formats\Exceptions\FormatPreferenceUnavailableException;
use Moox\EBilling\Formats\FormatRegistry;
use Moox\EBilling\Models\EbillingDocument;
use Moox\EBilling\Services\CopyPdfComposer;
use Moox\EBilling\Services\InboxMessagePipelineFinalizer;
use Moox\EBilling\Services\InvoiceFieldValidator;
use Moox\EBilling\Services\ParsedInvoiceMapper;
use Moox\EBilling\Support\ConfiguredEn16931CodeResolver;
use Moox\EBilling\Support\DocumentTypeCodeResolver;
use Moox\EBilling\Support\EBillingArtifactNaming;
use Moox\EBilling\Support\EBillingFormatResolver;
use Moox\EBilling\Support\EBillingQueues;
use Moox\EBilling\Support\InvoiceNumberDuplicateChecker;
use Moox\EBilling\Support\SourceContentHasher;
use Moox\Invoice\Models\Invoice;
use Moox\Jobs\Traits\JobProgress;
use Moox\MailInbox\Enums\InboxAttachmentProcessingStatus;
use Throwable;

class GenerateArtifactJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use JobProgress;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $maxExceptions = 2;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300];

    public function __construct(
        public string $ebillingDocumentId,
    ) {
        $this->onQueue(EBillingQueues::validation());
    }

    public function handle(
        FormatRegistry $formatRegistry,
        EBillingFormatResolver $formatResolver,
        ParsedInvoiceMapper $parsedInvoiceMapper,
        InvoiceFieldValidator $invoiceFieldValidator,
        SourcePdfPreparerInterface $sourcePdfPreparer,
        PdfaNormalizerInterface $pdfaNormalizer,
        CopyPdfComposer $copyPdfComposer,
        SourceContentHasher $sourceContentHasher,
        InvoiceNumberDuplicateChecker $duplicateChecker,
        DocumentTypeCodeResolver $documentTypeCodeResolver,
        DiscardIdenticalContentDuplicateAction $discardIdenticalContentDuplicate,
        ApplyUploadedRecipientEmailAction $applyUploadedRecipientEmail,
    ): void {
        $this->setProgress(0);

        $document = EbillingDocument::query()->find($this->ebillingDocumentId);

        if (! $document instanceof EbillingDocument) {
            Log::warning('[EBilling] GenerateArtifactJob: document not found', [
                'ebilling_document_id' => $this->ebillingDocumentId,
            ]);
            $this->setProgress(100);

            return;
        }

        $attachment = $document->inboxAttachment();

        $retryableStatuses = [
            EBillingAttachmentProcessingStatus::Generating,
            EBillingAttachmentProcessingStatus::GenerationFailed,
            EBillingAttachmentProcessingStatus::Validating,
            EBillingAttachmentProcessingStatus::ValidationFailed,
            EBillingAttachmentProcessingStatus::ValidatorError,
        ];

        $canRun = in_array($document->gateway_status, $retryableStatuses, true);

        if ($attachment !== null) {
            $canRun = $attachment->isPdf() && (
                $attachment->processing_status === InboxAttachmentProcessingStatus::Processing->value
                || $canRun
            );
        }

        if (! $canRun) {
            $this->setProgress(100);

            return;
        }

        $this->setProgress(10);

        $document->gateway_status = EBillingAttachmentProcessingStatus::Generating;
        $document->save();

        $billData = $document->bill_data;
        if (! is_array($billData) || $billData === []) {
            Log::error('GenerateArtifactJob: bill_data missing, cannot generate artifact without parsed data', [
                'ebilling_document_id' => $document->getKey(),
            ]);
            $this->setProgress(100);

            return;
        }

        $this->setProgress(25);

        $sourceHash = $sourceContentHasher->ensureOnDocument($document->fresh() ?? $document);

        // The payload is read only until the case has its Invoice (ADR 0013); later runs generate from its rows.
        $invoice = $document->invoice;
        $mappedBillData = null;
        if ($invoice === null) {
            $dto = InvoiceDto::fromArray($billData);
            $documentType = null;
            try {
                $documentType = $documentTypeCodeResolver->resolveFromCodeOrLabel(
                    $dto->documentTypeCode,
                    $dto->documentType,
                );
            } catch (Throwable) {
                $documentType = null;
            }

            if (is_string($sourceHash) && $sourceHash !== '' && is_string($documentType) && $documentType !== '') {
                $identical = $duplicateChecker->findIdenticalContentDuplicate(
                    invoiceNumber: (string) $dto->invoiceNumber,
                    documentType: $documentType,
                    sourceContentHash: $sourceHash,
                    exceptDocumentId: (string) $document->getKey(),
                    sellerVatId: $dto->supplierVatId,
                    intakeRecipientEmail: $document->intakeRecipientEmail(),
                );

                if ($identical !== null) {
                    $discardIdenticalContentDuplicate->execute($document->fresh() ?? $document, $identical);
                    $this->setProgress(100);

                    return;
                }
            }

            $invoice = $parsedInvoiceMapper->createFromDto($dto, $document);
            $mappedBillData = $dto->toArray();
        }

        $document = $document->fresh(['source', 'invoice']) ?? $document;
        $this->applyUploadedRecipientEmail($applyUploadedRecipientEmail, $document);
        $invoice = $document->fresh(['invoice'])->invoice ?? $document->invoice;

        if (! $invoice instanceof Invoice) {
            throw new LogicException(
                "Ebilling document [{$document->getKey()}] has no invoice after mapping; cannot generate artifact."
            );
        }

        $documentType = $invoice->document_type;

        $this->setProgress(40);

        // Every run generates from the Invoice rows; a code configured after mapping is checked here (ADR 0014).
        app(ConfiguredEn16931CodeResolver::class)->assertAllowanceChargeReasonCodesFromConfig();

        $invoiceFieldValidator->fillFieldValidations($document);
        $document->refresh();

        $effective = $this->resolveFormat($formatResolver, $document);
        if ($effective === null) {
            return;
        }

        $formatId = $effective->format;
        $definition = $formatRegistry->get($formatId);
        $xml = $definition->strategy->generateXml(
            new ZugferdInvoiceAdapter($invoice, recipientEmail: $document->recipientEmail()),
            $effective->profile,
        );

        $diskName = (string) config('e-billing.zugferd.storage_disk', 'zugferd');
        $scope = is_string($document->scope) && $document->scope !== '' ? $document->scope : 'manual';
        $relativeDir = $scope.'/'.EBillingArtifactNaming::invoiceDatePathSegment($invoice->invoice_date);

        $existingXmlPath = $document->xml_storage_path;
        if (
            is_string($existingXmlPath)
            && $existingXmlPath !== ''
            && Storage::disk($diskName)->exists($existingXmlPath)
        ) {
            $relativeXmlPath = $existingXmlPath;
        } else {
            $basename = EBillingArtifactNaming::uniqueBasenameFor($document->sourceOriginalFilename(), $diskName, $relativeDir);
            $relativeXmlPath = $relativeDir.'/'.$basename.'.xml';
        }

        Storage::disk($diskName)->put($relativeXmlPath, $xml);

        $this->setProgress(60);

        $relativePdfPath = null;
        $relativeCopyPdfPath = null;
        $preparedPdfPath = null;
        $normalizedPdfPath = null;

        try {
            if ($definition->artifactKind === ArtifactKind::Pdf) {
                $strategy = $definition->strategy;
                if (! $strategy instanceof HybridArtifactGeneratorStrategyInterface) {
                    throw new LogicException(
                        "Format [{$formatId}] declares a PDF artifact but its strategy does not "
                        .'implement HybridArtifactGeneratorStrategyInterface.'
                    );
                }

                $preparedPdfPath = $sourcePdfPreparer->prepare($document);
                $normalizedPdfPath = $pdfaNormalizer->normalize($preparedPdfPath);
                $pdfBinary = $strategy->mergeXmlIntoPdf($xml, $normalizedPdfPath, $documentType);
                $basename = pathinfo($relativeXmlPath, PATHINFO_FILENAME);
                $dir = pathinfo($relativeXmlPath, PATHINFO_DIRNAME);
                $existingPdfPath = $document->pdf_storage_path;
                if (is_string($existingPdfPath) && $existingPdfPath !== '') {
                    $relativePdfPath = $existingPdfPath;
                } else {
                    $relativePdfPath = $dir.'/'.$basename.'.pdf';
                }

                Storage::disk($diskName)->put($relativePdfPath, $pdfBinary);
            } elseif ($definition->artifactKind === ArtifactKind::Xml) {
                $preparedPdfPath = $sourcePdfPreparer->prepare($document);
                $copyBinary = $copyPdfComposer->stamp($preparedPdfPath);
                $basename = pathinfo($relativeXmlPath, PATHINFO_FILENAME);
                $dir = pathinfo($relativeXmlPath, PATHINFO_DIRNAME);
                $existingCopyPath = $document->copy_pdf_storage_path;
                if (is_string($existingCopyPath) && $existingCopyPath !== '') {
                    $relativeCopyPdfPath = $existingCopyPath;
                } else {
                    $relativeCopyPdfPath = $dir.'/'.$basename.'_copy.pdf';
                }

                Storage::disk($diskName)->put($relativeCopyPdfPath, $copyBinary);
            }
        } finally {
            $this->cleanupTemporaryPdf($preparedPdfPath, $document);
            $this->cleanupTemporaryPdf($normalizedPdfPath, $document);
        }

        $this->setProgress(80);

        $document->format = $formatId;
        $document->profile = $effective->profile;
        $document->storage_disk = $diskName;
        $document->xml_storage_path = $relativeXmlPath;
        $document->pdf_storage_path = $relativePdfPath;
        $document->copy_pdf_storage_path = $relativeCopyPdfPath;
        if ($mappedBillData !== null) {
            $document->bill_data = $mappedBillData;
        }
        $document->artifact_content_hash = null;
        $document->gateway_status = EBillingAttachmentProcessingStatus::Validating;
        $document->save();

        $document->refresh();
        $invoiceFieldValidator->validate($document);

        // Before validation queues auto-approval, which must see a pending recheck (ADR 0023).
        app(ScheduleMasterDataRecheckAction::class)->execute($document);

        $this->setProgress(90);

        event(new ArtifactGenerated($document->getKey(), $formatId));

        ValidateArtifactJob::dispatch($document->getKey());

        $this->setProgress(100);
    }

    public function failed(?Throwable $exception = null): void
    {
        $document = EbillingDocument::query()->find($this->ebillingDocumentId);

        if (! $document instanceof EbillingDocument) {
            return;
        }

        $document->gateway_status = EBillingAttachmentProcessingStatus::GenerationFailed;
        $document->save();

        $attachment = $document->inboxAttachment();
        $attachment?->markAsFailed($exception?->getMessage() ?? 'GenerateArtifactJob failed');

        if ($attachment !== null) {
            try {
                app(InboxMessagePipelineFinalizer::class)
                    ->finalizeAfterAttachmentPipelineStep($attachment->inbox_message_id);
            } catch (Throwable $e) {
                Log::error('[EBilling] GenerateArtifactJob failed() finalizer error', [
                    'exception' => $e,
                    'ebilling_document_id' => $document->getKey(),
                ]);
            }
        }
    }

    /**
     * The uploader's recipient address is a review aid: a failure is logged, never fails generation (ADR 0020).
     */
    private function applyUploadedRecipientEmail(
        ApplyUploadedRecipientEmailAction $action,
        EbillingDocument $document,
    ): void {
        try {
            $action->execute($document);
        } catch (Throwable $exception) {
            Log::error('[EBilling] GenerateArtifactJob: uploaded recipient email could not be applied', [
                'ebilling_document_id' => $document->getKey(),
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Format and profile freeze with the first artifact, so a failing preference lookup must not silently ship the
     * default to a recipient who asked for another format (ADR 0020): earlier attempts are released for a retry, the
     * last one generates the default and holds the document for a person. Null when released.
     */
    private function resolveFormat(EBillingFormatResolver $formatResolver, EbillingDocument $document): ?EffectiveFormat
    {
        try {
            return $formatResolver->resolveForGeneration($document);
        } catch (FormatPreferenceUnavailableException $exception) {
            $context = ['ebilling_document_id' => $document->getKey(), 'exception' => $exception->getPrevious()];

            if ($this->canRetry()) {
                Log::warning('[EBilling] GenerateArtifactJob: format preference unavailable, retrying', $context);
                $this->release($this->backoff[$this->attempts() - 1] ?? end($this->backoff));

                return null;
            }

            Log::error(
                '[EBilling] GenerateArtifactJob: format preference unavailable, default format generated and held',
                $context,
            );
            $document->holdForApproval('format_preference_unavailable');
            $document->save();

            return $formatResolver->resolveDefault();
        }
    }

    /**
     * A queued attempt before the last one; a synchronous run has nothing to release to and counts as the last.
     */
    protected function canRetry(): bool
    {
        return $this->job !== null && $this->attempts() < $this->tries;
    }

    private function cleanupTemporaryPdf(?string $path, EbillingDocument $document): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        try {
            if ($path === $document->sourceFullPath()) {
                return;
            }
        } catch (Throwable) {
            // Source may already be gone; still try to remove the temp file.
        }

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
