<?php

declare(strict_types=1);

namespace Moox\KositValidator\Http\Controllers;

use Moox\KositValidator\Models\KositValidation;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class KositReportController
{
    public function html(KositValidation $validation): BinaryFileResponse
    {
        $htmlPath = $validation->resolvedReportHtmlPath();

        if ($htmlPath === null) {
            abort(404, __('kosit-validator::fields.kosit_report_not_found'));
        }

        return response()->file($htmlPath, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline' 'self'; img-src data:; sandbox allow-same-origin",
        ]);
    }

    public function downloadInputFile(KositValidation $validation): BinaryFileResponse
    {
        return $this->download($validation->resolvedInputPath(), 'application/xml');
    }

    public function downloadReportXml(KositValidation $validation): BinaryFileResponse
    {
        return $this->download($validation->resolvedReportXmlPath(), 'application/xml');
    }

    public function downloadReportHtml(KositValidation $validation): BinaryFileResponse
    {
        return $this->download($validation->resolvedReportHtmlPath(), 'text/html; charset=UTF-8');
    }

    private function download(?string $absolutePath, string $contentType): BinaryFileResponse
    {
        if ($absolutePath === null) {
            abort(404);
        }

        return response()
            ->download($absolutePath, basename($absolutePath), [
                'Content-Type' => $contentType,
                'Content-Disposition' => 'attachment; filename="'.basename($absolutePath).'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
    }
}
