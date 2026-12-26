<?php

return [
    'disk' => 'esurat',
    'max_upload_kb' => (int) env('ESURAT_MAX_UPLOAD_KB', 10240),
    'per_page' => 10,
];
