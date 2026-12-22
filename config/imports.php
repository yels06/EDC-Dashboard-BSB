<?php

// Format sementara untuk data sintetis. Kunci di kiri mengikuti berkas sumber.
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
];
