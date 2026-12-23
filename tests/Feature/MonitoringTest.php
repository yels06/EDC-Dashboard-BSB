<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    public function test_seeder_is_repeatable_and_keeps_passwords(): void
    {
        $password = $this->account('Viewer')->password;
        $this->seed();
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('machines', 3);
        $this->assertDatabaseCount('transactions', 3);
        $this->assertSame($password, $this->account('Viewer')->password);
    }

    public function test_two_days_and_single_days_reconcile(): void
    {
        $this->actingAs($this->account('Administrator'));
        foreach ([
            ['', 3, 100000, 2],
            ['?end=2026-12-18', 2, 40000, 1],
            ['?start=2026-12-19', 1, 60000, 1],
            ['?channel=OFF%20US', 0, 0, 0],
        ] as [$query, $qty, $total, $active]) {
            $summary = $this->get('/dashboard'.$query)->assertOk()->viewData('summary');
            $this->assertSame($qty, $summary['qty']);
            $this->assertSame($total, (int) $summary['total']);
            $this->assertSame($active, $summary['active']);
            $this->assertSame(3, $summary['active'] + $summary['inactive']);
        }
        $this->get('/status-edc')->assertSee('T02')->assertSee('Tanpa transaksi');
        $this->get('/merchant?q=T03&branch=B')->assertSee('Koperasi Cemara')->assertDontSee('Toko Anggrek');
        $this->from('/dashboard')->get('/dashboard?start=2026-12-20&end=2026-12-18')
            ->assertSessionHasErrors('end');
    }

    public function test_zero_and_leading_zero_are_preserved(): void
    {
        DB::table('machines')->where('terminal_code', 'T01')->update(['terminal_code' => '0007']);
        DB::table('transactions')->where('nominal', 15000)->update(['nominal' => 0]);
        $response = $this->actingAs($this->account('Monitoring'))->get('/transaksi?q=0007')
            ->assertOk()->assertSee('0007')->assertSee('Rp0')->assertSee('Rp25.000');
        $this->assertSame(2, $response->viewData('summary')['qty']);
    }

    public function test_filtered_csv_and_excel_have_the_same_totals(): void
    {
        $this->actingAs($this->account('Administrator'));
        $csv = $this->get('/laporan/ekspor/csv?branch=A')->assertOk()->streamedContent();
        $this->assertStringContainsString('2026-12-18,2,40000', $csv);
        $this->assertStringNotContainsString('2026-12-19', $csv);

        $file = tempnam(sys_get_temp_dir(), 'edc');
        try {
            file_put_contents($file, $this->get('/laporan/ekspor/xlsx?branch=A')->assertOk()->streamedContent());
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame(2, $sheet->getHighestRow());
            $this->assertEquals('2026-12-18', $sheet->getCell('A2')->getValue());
            $this->assertEquals(2, $sheet->getCell('B2')->getValue());
            $this->assertEquals(40000, $sheet->getCell('C2')->getValue());
        } finally {
            @unlink($file);
        }
    }

    public function test_unpublished_batches_and_out_of_range_dates_are_excluded(): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $draftBatch = DB::table('import_batches')->insertGetId([
            'source' => 'transaksi', 'reference' => 'draft-tx-01',
            'status' => 'draft', 'imported_at' => now(), ...$now,
        ]);
        $publishedBatch = DB::table('import_batches')->where('reference', 'demo-transaksi-01')->value('id');
        $snapshotId = DB::table('machine_snapshots')->first()->id;

        DB::table('transactions')->insert([
            [
                'machine_snapshot_id' => $snapshotId, 'import_batch_id' => $draftBatch, 'source_row' => 2,
                'local_date' => '2026-12-18', 'local_time' => '12:00:00', 'channel' => 'ON US', 'nominal' => 999000, ...$now,
            ],
            [
                'machine_snapshot_id' => $snapshotId, 'import_batch_id' => $publishedBatch, 'source_row' => 10,
                'local_date' => '2026-12-17', 'local_time' => '23:59:59', 'channel' => 'ON US', 'nominal' => 50000, ...$now,
            ],
            [
                'machine_snapshot_id' => $snapshotId, 'import_batch_id' => $publishedBatch, 'source_row' => 11,
                'local_date' => '2026-12-20', 'local_time' => '00:00:00', 'channel' => 'ON US', 'nominal' => 70000, ...$now,
            ],
        ]);

        $summary = $this->actingAs($this->account('Administrator'))
            ->get('/transaksi')
            ->assertOk()
            ->viewData('summary');

        $this->assertSame(3, $summary['qty']);
        $this->assertSame(100000, (int) $summary['total']);
    }

    public function test_search_escapes_like_wildcards(): void
    {
        $this->actingAs($this->account('Monitoring'));

        $this->assertSame(0, $this->get('/transaksi?q=%25')
            ->assertOk()
            ->assertDontSee('T01')
            ->viewData('summary')['qty']);

        $this->assertSame(0, $this->get('/transaksi?q=T_1')
            ->assertOk()
            ->assertDontSee('T01')
            ->viewData('summary')['qty']);

        $this->assertSame(2, $this->get('/transaksi?q=%20T01%20')
            ->assertOk()
            ->assertSee('T01')
            ->viewData('summary')['qty']);

        $this->assertSame(0, $this->get('/transaksi?q=!')
            ->assertOk()
            ->viewData('summary')['qty']);
    }

    public function test_machine_branch_transfer_splits_activity_by_snapshot(): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $machineId = DB::table('machines')->where('terminal_code', 'T01')->value('id');
        $branchB = DB::table('branches')->where('code', 'B')->value('id');
        $masterBatch = DB::table('import_batches')->where('reference', 'demo-master-01')->value('id');
        $txBatch = DB::table('import_batches')->where('reference', 'demo-transaksi-01')->value('id');

        DB::table('machine_snapshots')
            ->where('machine_id', $machineId)
            ->where('effective_from', '2026-12-18')
            ->update(['effective_until' => '2026-12-18']);

        $newSnapshot = DB::table('machine_snapshots')->insertGetId([
            'machine_id' => $machineId, 'branch_id' => $branchB, 'import_batch_id' => $masterBatch,
            'merchant_name' => 'Toko Anggrek Pindah', 'admin_status' => 'AKTIF',
            'effective_from' => '2026-12-19', ...$now,
        ]);
        DB::table('transactions')->insert([
            'machine_snapshot_id' => $newSnapshot, 'import_batch_id' => $txBatch, 'source_row' => 20,
            'local_date' => '2026-12-19', 'local_time' => '10:00:00', 'channel' => 'OFF US', 'nominal' => 30000, ...$now,
        ]);

        $this->actingAs($this->account('Administrator'));

        // Cabang A hanya melihat aktivitas snapshot 18 Des (2 baris, Rp40.000).
        $branchASummary = $this->get('/status-edc?branch=A&q=T01')->assertOk()->viewData('summary');
        $this->assertSame(2, $branchASummary['qty']);
        $this->assertSame(40000, (int) $branchASummary['total']);

        // Cabang B hanya melihat aktivitas snapshot 19 Des (1 baris, Rp30.000).
        $branchBSummary = $this->get('/status-edc?branch=B&q=T01')->assertOk()->viewData('summary');
        $this->assertSame(1, $branchBSummary['qty']);
        $this->assertSame(30000, (int) $branchBSummary['total']);

        // Semua cabang menggabungkan aktivitas di bawah snapshot terbaru (3 baris, Rp70.000).
        $all = $this->get('/status-edc?q=T01')->assertOk()->viewData('records');
        $this->assertSame(1, $all->total());
        $this->assertSame('Toko Anggrek Pindah', $all->first()->merchant_name);
        $this->assertSame(3, (int) $all->first()->qty);
        $this->assertSame(70000, (int) $all->first()->total);
    }

    public function test_per_page_defaults_to_10_and_supports_30_and_50(): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $branchA = DB::table('branches')->where('code', 'A')->value('id');
        $masterBatch = DB::table('import_batches')->where('reference', 'demo-master-01')->value('id');
        $txBatch = DB::table('import_batches')->where('reference', 'demo-transaksi-01')->value('id');

        $snapshots = [];
        for ($i = 1; $i <= 52; $i++) {
            $code = sprintf('M%03d', $i);
            $machineId = DB::table('machines')->insertGetId([
                'terminal_code' => $code, 'type' => 'EDC', ...$now,
            ]);
            $snapshots[] = DB::table('machine_snapshots')->insertGetId([
                'machine_id' => $machineId, 'branch_id' => $branchA, 'import_batch_id' => $masterBatch,
                'merchant_name' => "Merchant Uji {$i}", 'admin_status' => 'AKTIF',
                'effective_from' => '2026-12-18', ...$now,
            ]);
        }

        $txRows = [];
        foreach ($snapshots as $idx => $snapshotId) {
            $txRows[] = [
                'machine_snapshot_id' => $snapshotId, 'import_batch_id' => $txBatch, 'source_row' => 100 + $idx,
                'local_date' => '2026-12-18', 'local_time' => sprintf('10:%02d:00', $idx % 60),
                'channel' => 'ON US', 'nominal' => 1000, ...$now,
            ];
        }
        DB::table('transactions')->insert($txRows);

        $this->actingAs($this->account('Administrator'));

        foreach (['/transaksi', '/status-edc', '/merchant'] as $path) {
            $default = $this->get($path)
                ->assertOk()
                ->assertSee('name="per_page"', false)
                ->assertSee('<option value="10" selected>10</option>', false)
                ->assertSee('<option value="30"', false)
                ->assertSee('<option value="50"', false);
            $this->assertSame(10, $default->viewData('perPage'));
            $this->assertCount(10, $default->viewData('records')->items());
            $this->assertSame(55, $default->viewData('records')->total());

            $thirty = $this->get($path.'?branch=A&per_page=30')
                ->assertOk()
                ->assertSee('<option value="30" selected>30</option>', false)
                ->assertSee('<input type="hidden" name="per_page" value="30">', false);
            $this->assertSame(30, $thirty->viewData('perPage'));
            $this->assertCount(30, $thirty->viewData('records')->items());
            $this->assertStringContainsString('per_page=30', $thirty->viewData('records')->url(2));
            $this->assertStringContainsString('branch=A', $thirty->viewData('records')->url(2));

            $fifty = $this->get($path.'?per_page=50')
                ->assertOk()
                ->assertSee('<option value="50" selected>50</option>', false);
            $this->assertSame(50, $fifty->viewData('perPage'));
            $this->assertCount(50, $fifty->viewData('records')->items());
        }

        // Pastikan total nominal transaksi tetap menghitung seluruh hasil filter, bukan hanya 10 baris.
        $summary = $this->get('/transaksi?per_page=10')->assertOk()->viewData('summary');
        $this->assertSame(55, $summary['qty']);
        $this->assertSame(152000, (int) $summary['total']);

        // Nilai per_page di luar opsi 10/30/50 ditolak validasi.
        $this->from('/transaksi')->get('/transaksi?per_page=25')->assertSessionHasErrors('per_page');
        $this->from('/status-edc')->get('/status-edc?per_page=abc')->assertSessionHasErrors('per_page');
    }

    public function test_status_edc_lists_active_machines_before_inactive(): void
    {
        $this->actingAs($this->account('Administrator'));

        // Pada 19 Des 2026 hanya T03 yang bertransaksi; T01 dan T02 tanpa transaksi.
        $records = $this->get('/status-edc?start=2026-12-19&end=2026-12-19')
            ->assertOk()
            ->viewData('records')
            ->items();

        $this->assertSame(['T03', 'T01', 'T02'], array_column($records, 'terminal_code'));
    }
}
