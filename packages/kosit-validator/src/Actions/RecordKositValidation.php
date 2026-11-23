<?php

declare(strict_types=1);

namespace Moox\KositValidator\Actions;

use Illuminate\Support\Facades\Storage;
use Moox\KositValidator\DTOs\KositResult;
use Moox\KositValidator\Models\KositValidation;
use Moox\KositValidator\Support\KositOutputPath;
use RuntimeException;

final class RecordKositValidation
{
    public function __invoke(KositResult $result): KositValidation
    {
        return KositValidation::create([
            'disk' => KositOutputPath::disk(),
            'input_path' => $this->snapshotInput($result->xmlPath),
            'report_xml_path' => KositOutputPath::relative($result->reportXmlPath),
            'report_html_path' => KositOutputPath::relative($result->reportHtmlPath),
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
        $directory = trim((string) config('kosit-validator.output.inputs_directory', 'kosit-inputs'), '/');
        $relative = $directory.'/'.$hash.'/'.basename($inputPath);
        $disk = Storage::disk(KositOutputPath::disk());

        if (! $disk->exists($relative)) {
            $stream = fopen($inputPath, 'rb');
            if ($stream === false) {
                throw new RuntimeException("Could not read the KoSIT input {$inputPath}.");
            }

            try {
                if (! $disk->writeStream($relative, $stream)) {
                    throw new RuntimeException("Could not archive the KoSIT input {$inputPath}.");
                }
            } finally {
                fclose($stream);
            }
        }

        return $relative;
    }
}
