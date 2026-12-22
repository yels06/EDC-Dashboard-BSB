<?php

// Urutan menu mengikuti prototipe. Impor diakses lewat topbar.
return [
    'dashboard'   => ['label' => 'Dashboard',             'icon' => 'House',         'permission' => 'dashboard.view'],
    'transaksi'   => ['label' => 'Monitoring Transaksi',  'icon' => 'ArrowRightLeft','permission' => 'transactions.view'],
    'qris'        => ['label' => 'QRIS',                  'icon' => 'QrCode',        'permission' => 'qris.view'],
    'status-edc'  => ['label' => 'Status EDC',            'icon' => 'MonitorCheck',  'permission' => 'machines.view'],
    'merchant'    => ['label' => 'Merchant',              'icon' => 'Store',         'permission' => 'merchants.view'],
    'laporan'     => ['label' => 'Laporan',               'icon' => 'FileChartColumn','permission' => 'reports.view'],
    'pengaturan'  => ['label' => 'Pengaturan',            'icon' => 'Settings',      'permission' => 'settings.manage'],
];
