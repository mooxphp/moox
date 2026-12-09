<?php

declare(strict_types=1);

return [

    /*
    | Livewire WithFileUploads::_uploadErrored() uses validation.uploaded and
    | validation.attributes.{field}. Merged into the app validation namespace by
    | EBillingServiceProvider (not under the e-billing:: prefix).
    */

    'uploaded' => 'The :attribute failed to upload.',

    'attributes' => [
        'pdf' => 'PDF',
        'pdfs' => 'PDF files',
    ],

];
