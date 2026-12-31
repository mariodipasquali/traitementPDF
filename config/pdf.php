<?php

return [
    'disk' => env('PDF_DISK', 'local'),
    'max_upload_size' => 51200,
    'ghostscript' => [
        'binary' => env('GHOSTSCRIPT_BINARY', 'gs'),
        'timeout' => (int) env('GHOSTSCRIPT_TIMEOUT', 120),
    ],
];
