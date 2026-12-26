<?php

return [
    'admin' => [
        'nama_lengkap' => env('BEM_SEED_ADMIN_NAME', 'Admin Sekretariat BEM'),
        'email' => env('BEM_SEED_ADMIN_EMAIL'),
        'password' => env('BEM_SEED_ADMIN_PASSWORD'),
    ],
    'ormawa_1' => [
        'nama_lengkap' => env('BEM_SEED_ORMAWA_1_NAME', 'Pengurus Ormawa Sistem Informasi'),
        'asal_organisasi' => env('BEM_SEED_ORMAWA_1_ORG', 'Ormawa Sistem Informasi'),
        'email' => env('BEM_SEED_ORMAWA_1_EMAIL'),
        'password' => env('BEM_SEED_ORMAWA_1_PASSWORD'),
    ],
    'ormawa_2' => [
        'nama_lengkap' => env('BEM_SEED_ORMAWA_2_NAME', 'Pengurus Ormawa Seni & Musik'),
        'asal_organisasi' => env('BEM_SEED_ORMAWA_2_ORG', 'Ormawa Seni & Musik'),
        'email' => env('BEM_SEED_ORMAWA_2_EMAIL'),
        'password' => env('BEM_SEED_ORMAWA_2_PASSWORD'),
    ],
];
