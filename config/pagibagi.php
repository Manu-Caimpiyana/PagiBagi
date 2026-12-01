<?php

return [
    'kop_sekolah' => [
        'logo_path' => env('SCHOOL_LOGO_PATH', 'images/logo-wikrama.png'),
        'nama_singkat' => env('SCHOOL_SHORT_NAME', 'WIKRAMA'),
        'nama_resmi' => env('SCHOOL_NAME', 'SMK Wikrama Bogor'),
        'yayasan' => env('SCHOOL_FOUNDATION', 'YAYASAN PRAWITAMA'),
        'jenjang' => env('SCHOOL_LEVEL', 'Sekolah Menengah Kejuruan'),
        'bidang_keahlian' => explode('|', (string) env(
            'SCHOOL_MAJORS',
            'BISNIS DAN MANAJEMEN|TEKNOLOGI INFORMASI DAN KOMUNIKASI|PARIWISATA'
        )),
        'alamat' => env('SCHOOL_ADDRESS', 'Jl. Raya Wangun Kel. Sindangsari Bogor'),
        'telp_faks' => env('SCHOOL_PHONE', '(0251) 8242411'),
        'email' => env('SCHOOL_EMAIL', 'prohumasi@smkwikrama.sch.id'),
        'website' => env('SCHOOL_WEBSITE', 'www.smkwikrama.sch.id'),
        'style' => [
            'primary_color' => '#002B9B',
            'separator_type' => 'double-line',
        ],
    ],

    'testing' => [
        'allow_non_friday_submission' => filter_var(
            env('PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION', false),
            FILTER_VALIDATE_BOOLEAN
        ),
    ],
];
