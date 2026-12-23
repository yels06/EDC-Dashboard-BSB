<?php

// Label mobile menandai pintasan di navigasi bawah.
return [
    'dashboard'   => ['label' => 'Dashboard',             'icon' => 'House',         'permission' => 'dashboard.view',    'mobile' => 'Beranda'],
    'transaksi'   => ['label' => 'Monitoring Transaksi',  'icon' => 'ArrowRightLeft','permission' => 'transactions.view', 'mobile' => 'Transaksi'],
    'status-edc'  => ['label' => 'Status EDC',            'icon' => 'MonitorCheck',  'permission' => 'machines.view',     'mobile' => 'Status EDC'],
    'merchant'    => ['label' => 'Merchant',              'icon' => 'Store',         'permission' => 'merchants.view'],
    'laporan'     => ['label' => 'Laporan',               'icon' => 'FileChartColumn','permission' => 'reports.view',     'mobile' => 'Laporan'],
    'pengaturan'  => ['label' => 'Pengaturan',            'icon' => 'Settings',      'permission' => 'settings.manage'],
];
