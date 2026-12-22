<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportEnhancementTest extends TestCase
{
    public function test_report_and_print_reconcile_daily_branch_and_machine_totals(): void
    {
        $this->actingAs($this->account('Administrator'));

        $report = $this->get('/laporan?start=2026-12-18&end=2026-12-19')->assertOk();
        $report->assertSee('Rekap harian')
            ->assertSee('Rekap per cabang')
            ->assertSee('Rekap per mesin')
            ->assertSee('T01')
            ->assertSee('T02')
            ->assertSee('T03')
            ->assertSee('Tanpa transaksi')
            ->assertSee('Rp40.000')
            ->assertSee('Rp60.000')
            ->assertSee('Rp100.000');

        $branchSummary = $report->viewData('branchSummary')->keyBy('branch_code');
        $this->assertSame(2, $branchSummary->count());
        $this->assertSame(40000, (int) $branchSummary['A']->total);
        $this->assertSame(60000, (int) $branchSummary['B']->total);
        $this->assertSame(100000, (int) $branchSummary->sum('total'));

        $machineSummary = $report->viewData('machineSummary')->keyBy('terminal_code');
        $this->assertSame(3, $machineSummary->count());
        $this->assertSame(40000, (int) $machineSummary['T01']->total);
        $this->assertSame(0, (int) $machineSummary['T02']->total);
        $this->assertSame(60000, (int) $machineSummary['T03']->total);

        $this->get('/laporan/cetak?start=2026-12-18&end=2026-12-19')
            ->assertOk()
            ->assertSee('Rekap harian')
            ->assertSee('Rekap per cabang')
            ->assertSee('Rekap per mesin')
            ->assertSee('T02')
            ->assertSee('Rp100.000');
    }

    public function test_branch_scoped_user_cannot_see_other_branch_in_report_print_or_exports(): void
    {
        $user = $this->account('Administrator');
        $branchA = DB::table('branches')->where('code', 'A')->value('id');
        $user->forceFill(['all_branches' => false, 'branch_id' => $branchA])->save();

        $this->actingAs($user)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('Cabang A')
            ->assertDontSee('Cabang B')
            ->assertDontSee('T03')
            ->assertSee('Rp40.000');

        $this->get('/laporan/cetak')
            ->assertOk()
            ->assertSee('Cabang A')
            ->assertDontSee('Cabang B')
            ->assertDontSee('T03');

        $csvMesin = $this->get('/laporan/ekspor/csv?type=mesin')->assertOk()->streamedContent();
        $this->assertStringContainsString('T01', $csvMesin);
        $this->assertStringContainsString('T02', $csvMesin);
        $this->assertStringNotContainsString('T03', $csvMesin);

        $file = tempnam(sys_get_temp_dir(), 'edc_scope');
        try {
            file_put_contents($file, $this->get('/laporan/ekspor/xlsx')->assertOk()->streamedContent());
            $book = IOFactory::load($file);
            $branchSheet = $book->getSheetByName('Rekap cabang');
            $this->assertSame(2, $branchSheet->getHighestRow());
            $this->assertSame('A', $branchSheet->getCell('A2')->getValue());

            $machineSheet = $book->getSheetByName('Rekap mesin');
            $this->assertSame(3, $machineSheet->getHighestRow());
            $this->assertSame('T01', $machineSheet->getCell('A2')->getValue());
            $this->assertSame('T02', $machineSheet->getCell('A3')->getValue());
        } finally {
            @unlink($file);
        }
    }

    public function test_multisheet_xlsx_preserves_leading_zero_codes_and_numeric_nominals(): void
    {
        DB::table('machines')->where('terminal_code', 'T01')->update(['terminal_code' => '0007']);
        DB::table('transactions')->where('nominal', 15000)->update(['pcode' => '011000', 'respcode' => '00']);

        $this->actingAs($this->account('Administrator'));
        $file = tempnam(sys_get_temp_dir(), 'edc_xlsx');
        try {
            file_put_contents($file, $this->get('/laporan/ekspor/xlsx')->assertOk()->streamedContent());
            $book = IOFactory::load($file);
            $this->assertSame(
                ['Rekap harian', 'Rekap cabang', 'Rekap mesin', 'Detail transaksi'],
                $book->getSheetNames()
            );

            $machineSheet = $book->getSheetByName('Rekap mesin');
            $terminalCell = $machineSheet->getCell('A2');
            $this->assertSame(DataType::TYPE_STRING, $terminalCell->getDataType());
            $this->assertSame('0007', $terminalCell->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $machineSheet->getCell('G2')->getDataType());
            $this->assertEquals(40000, $machineSheet->getCell('G2')->getValue());

            $detailSheet = $book->getSheetByName('Detail transaksi');
            $this->assertSame(4, $detailSheet->getHighestRow());
            $this->assertSame(DataType::TYPE_STRING, $detailSheet->getCell('C2')->getDataType());
            $this->assertSame(DataType::TYPE_NUMERIC, $detailSheet->getCell('K2')->getDataType());
            $this->assertSame('B', $detailSheet->getCell('F2')->getValue());
            $this->assertSame('A', $detailSheet->getCell('F3')->getValue());

            // Cari baris dengan PCODE 011000 untuk memastikan nol di depan tetap utuh
            $pcodes = [
                $detailSheet->getCell('I2')->getValue(),
                $detailSheet->getCell('I3')->getValue(),
                $detailSheet->getCell('I4')->getValue(),
            ];
            $this->assertContains('011000', $pcodes);
        } finally {
            @unlink($file);
        }
    }

    public function test_csv_supports_cabang_mesin_detail_and_rejects_invalid_type(): void
    {
        $this->actingAs($this->account('Administrator'));

        $cabang = $this->get('/laporan/ekspor/csv?type=cabang')->assertOk()->streamedContent();
        $this->assertStringContainsString('Kode cabang', $cabang);
        $this->assertStringContainsString('A,"Cabang A",2,1,1,2,40000', $cabang);

        $detail = $this->get('/laporan/ekspor/csv?type=detail')->assertOk()->streamedContent();
        $this->assertStringContainsString('PCODE,RESPCODE', $detail);
        $this->assertStringContainsString('09:05:03', $detail);
        $this->assertStringContainsString(',A,"Cabang A","ON US",', $detail);

        $this->get('/laporan/ekspor/csv?type=ngasal')->assertNotFound();
    }

    public function test_transferred_machine_preserves_historical_branch_totals(): void
    {
        $branchB = DB::table('branches')->where('code', 'B')->value('id');
        $machine = DB::table('machines')->where('terminal_code', 'T01')->value('id');
        $snapshot = DB::table('machine_snapshots')->where('machine_id', $machine)->first();

        DB::table('machine_snapshots')->where('id', $snapshot->id)
            ->update(['effective_until' => '2026-12-18']);
        DB::table('machine_snapshots')->insert([
            'machine_id' => $machine,
            'branch_id' => $branchB,
            'import_batch_id' => $snapshot->import_batch_id,
            'merchant_name' => 'Toko Anggrek',
            'effective_from' => '2026-12-19',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->account('Administrator'));
        $response = $this->get('/laporan')->assertOk();
        $branches = $response->viewData('branchSummary')->keyBy('branch_code');
        $machines = $response->viewData('machineSummary')->keyBy('terminal_code');
        $summary = $response->viewData('summary');

        $this->assertSame(2, $branches['A']->population);
        $this->assertSame(2, $branches['B']->population);
        $this->assertSame(40000, (int) $branches['A']->total);
        $this->assertSame(60000, (int) $branches['B']->total);
        $this->assertSame(100000, (int) $branches->sum('total'));
        $this->assertSame(3, $summary['population']);
        $this->assertSame(100000, (int) $machines->sum('total'));
        $this->assertSame('B', $machines['T01']->branch_code);
        $this->assertSame(40000, (int) $machines['T01']->total);

        $filtered = $this->get('/laporan?branch=A')->assertOk();
        $this->assertSame(40000, (int) $filtered->viewData('branchSummary')->sum('total'));
        $this->assertSame('A', $filtered->viewData('machineSummary')->keyBy('terminal_code')['T01']->branch_code);
        $this->assertStringContainsString('A,"Cabang A",2,1,1,2,40000',
            $this->get('/laporan/ekspor/csv?type=cabang')->assertOk()->streamedContent());
    }

    public function test_empty_period_keeps_report_sections_and_zero_total(): void
    {
        $this->actingAs($this->account('Administrator'));
        $response = $this->get('/laporan?start=2026-12-17&end=2026-12-17')->assertOk();
        $response->assertSee('Rekap harian')->assertSee('Rekap per cabang')->assertSee('Rekap per mesin');
        $this->assertSame(0, $response->viewData('summary')['qty']);
        $this->assertSame(0, (int) $response->viewData('summary')['total']);
        $this->assertCount(0, $response->viewData('branchSummary'));
        $this->assertCount(0, $response->viewData('machineSummary'));
    }

    public function test_detects_zero_nominal_and_paired_mini_atm_rows(): void
    {
        $snapshotId = DB::table('machine_snapshots')
            ->join('machines', 'machine_snapshots.machine_id', '=', 'machines.id')
            ->where('machines.terminal_code', 'T03')
            ->value('machine_snapshots.id');
        $batchId = DB::table('import_batches')->where('reference', 'demo-transaksi-01')->value('id');
        $now = now();

        // Pola sintetis meniru data asli: PCODE 301000 (Rp0) + pasangan 311000 & 471000 pada detik yang sama
        DB::table('transactions')->insert([
            [
                'machine_snapshot_id' => $snapshotId,
                'import_batch_id' => $batchId,
                'source_row' => 10,
                'local_date' => '2026-12-19',
                'local_time' => '08:15:09',
                'channel' => 'MINI ATM',
                'nominal' => 0,
                'amount' => 0,
                'pcode' => '301000',
                'respcode' => '0',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'machine_snapshot_id' => $snapshotId,
                'import_batch_id' => $batchId,
                'source_row' => 11,
                'local_date' => '2026-12-19',
                'local_time' => '08:16:00',
                'channel' => 'MINI ATM',
                'nominal' => 50000,
                'amount' => 50000,
                'pcode' => '311000',
                'respcode' => '0',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'machine_snapshot_id' => $snapshotId,
                'import_batch_id' => $batchId,
                'source_row' => 12,
                'local_date' => '2026-12-19',
                'local_time' => '08:16:00',
                'channel' => 'MINI ATM',
                'nominal' => 50000,
                'amount' => 50000,
                'pcode' => '471000',
                'respcode' => '0',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->actingAs($this->account('Administrator'));
        $dashboard = $this->get('/dashboard')->assertOk();
        $summary = $dashboard->viewData('summary');

        $this->assertSame(1, $summary['zeroNominal']);
        $this->assertSame(2, $summary['pairedRows']);
        $dashboard->assertSee('1 baris')
            ->assertSee('2 baris MINI ATM');

        $this->get('/laporan')
            ->assertOk()
            ->assertSee('1 baris')
            ->assertSee('2 baris MINI ATM');

        $this->get('/transaksi')
            ->assertOk()
            ->assertSee('PCODE 301000')
            ->assertSee('08:15:09');
    }
}
