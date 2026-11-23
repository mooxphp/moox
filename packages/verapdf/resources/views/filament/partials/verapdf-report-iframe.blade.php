@php
    /** @var \Moox\VeraPdf\Models\VeraPdfValidation $record */
@endphp
<div class="w-full">
    @if ($record->resolvedReportHtmlPath() !== null)
        <iframe
            src="{{ route('verapdf.report.html', $record) }}"
            class="h-[80vh] min-h-[600px] w-full rounded-lg border border-gray-200 dark:border-gray-700"
            sandbox="allow-same-origin"
            title="{{ __('verapdf::fields.validation_report') }}"
        ></iframe>
    @else
        <div class="p-4 text-sm italic text-gray-500 dark:text-gray-400">
            {{ __('verapdf::fields.no_report_available') }}
        </div>
    @endif
</div>
