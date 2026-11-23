<?php

declare(strict_types=1);

namespace Moox\VeraPdf\Actions;

use Illuminate\Support\Facades\Storage;
use Moox\VeraPdf\DTOs\VeraPdfResult;
use Moox\VeraPdf\Models\VeraPdfValidation;
use Moox\VeraPdf\Support\VeraPdfOutputPath;
use RuntimeException;

final class RecordVeraPdfValidation
{
    public function __invoke(VeraPdfResult $result): VeraPdfValidation
    {
        return VeraPdfValidation::create([
            'disk' => VeraPdfOutputPath::disk(),
            'input_path' => $this->snapshotInput($result->pdfPath),
            'report_xml_path' => VeraPdfOutputPath::relative($result->reportXmlPath),
            'report_html_path' => VeraPdfOutputPath::relative($result->reportHtmlPath),
            'passed' => $result->passed(),
            'errors' => $result->validationMessages(),
            'validated_at' => now(),
        ]);
    }

    /**
     * Copies the validated bytes to `{inputs_directory}/{sha256}/{filename}`, so later overwrites
     * of the source cannot change what this validation points at. Identical bytes share one copy.
     */
    private function snapshotInput(?string $inputPath): ?string
    {
        if ($inputPath === null || ! is_file($inputPath)) {
            return null;
        }

        $hash = hash_file('sha256', $inputPath);
        $directory = trim((string) config('verapdf.output.inputs_directory', 'verapdf-inputs'), '/');
        $relative = $directory.'/'.$hash.'/'.basename($inputPath);
        $disk = Storage::disk(VeraPdfOutputPath::disk());

        if (! $disk->exists($relative)) {
            $stream = fopen($inputPath, 'rb');
            if ($stream === false) {
                throw new RuntimeException("Could not read the veraPDF input {$inputPath}.");
            }

            try {
                if (! $disk->writeStream($relative, $stream)) {
                    throw new RuntimeException("Could not archive the veraPDF input {$inputPath}.");
                }
            } finally {
                fclose($stream);
            }
        }

        return $relative;
    }
}
