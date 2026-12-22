<?php

// K01. Izin tindakan tetap terpisah dari izin melihat halaman.
$monitor = ['dashboard.view', 'transactions.view', 'qris.view', 'machines.view'];
$operator = [...$monitor, 'merchants.view', 'reports.view'];

return [
    'Administrator' => [
        ...$operator, 'settings.manage', 'imports.create', 'imports.history',
        'reports.export', 'reports.print',
    ],
    'Operasional' => $operator,
    'Monitoring' => $monitor,
    'Viewer' => ['reports.view'],
];
