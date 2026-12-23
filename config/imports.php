<?php

// Format baku dan pemetaan workbook sumber. Kolom null dibaca sebagai header, tanpa disimpan.
return [
    'max_kb' => 2048,
    'max_rows' => 2000,
    'max_expanded_kb' => 8192,
    'sheets' => [
        'master' => ['EDC', 'MINI ATM'],
        'transaksi' => ['ON US', 'OFF US', 'MINI ATM'],
    ],
    'headers' => [
        'master' => [
            'TERMINAL' => 'terminal_code',
            'CABANG' => 'branch_code',
            'MERCHANT' => 'merchant_name',
            'MULAI' => 'effective_from',
            'SELESAI' => 'effective_until',
        ],
        'transaksi' => [
            'TERMINAL' => 'terminal_code',
            'CABANG' => 'branch_code',
            'TANGGAL' => 'local_date',
            'JAM' => 'local_time',
            'KANAL' => 'channel',
            'NOMINAL' => 'nominal',
        ],
    ],
    'workbooks' => [
        'master' => [
            'summary_sheet' => 'DATA MESIN EDC DAN MINI ATM',
            'headers' => [
                'NO' => null,
                'KANTOR' => 'branch_code',
                'TGL_AKTIF' => 'effective_from',
                'ID_EDC' => 'terminal_code',
                'STS' => 'admin_status',
                'MERCHANT' => 'merchant_name',
                'ALAMAT' => null,
                'APP' => null,
                'AC' => null,
            ],
        ],
        'transaksi' => [
            'headers' => [
                'LOCAL_DATE' => 'local_date',
                'LOCAL_TIME' => 'local_time',
                'VXEDCC' => 'terminal_code',
                'VXNAME' => null,
                'VXBRCH' => 'branch_code',
                'VXACS2' => null,
                'ISSUER' => null,
                'AMOUNT' => 'amount',
                'NOMINAL' => 'nominal',
                'ISS' => null,
                'RESPCODE' => 'respcode',
                'VXACS1' => null,
                'PCODE' => 'pcode',
            ],
        ],
    ],
];
