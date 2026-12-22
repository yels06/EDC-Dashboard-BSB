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
        $this->get('/qris')->assertSee('Sumber data QRIS belum tersedia');
        $this->from('/dashboard')->get('/dashboard?start=2026-12-20&end=2026-12-18')
            ->assertSessionHasErrors('end');
    }

    public function test_zero_and_leading_zero_are_preserved(): void
    {
        DB::table('machines')->where('terminal_code', 'T01')->update(['terminal_code' => '0007']);
        DB::table('transactions')->where('nominal', 15000)->update(['nominal' => 0]);
        $this->actingAs($this->account('Monitoring'))->get('/transaksi?q=0007')
            ->assertOk()->assertSee('0007')->assertSee('Rp0')->assertSee('Rp25.000')->assertSee('2 baris transaksi');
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
}
