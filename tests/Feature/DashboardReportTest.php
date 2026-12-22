<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    public static function filters(): array
    {
        return [
            'semua cabang' => [[], 3, 100000],
            'cabang A' => [['branch' => 'A'], 2, 40000],
            'cabang B' => [['branch' => 'B'], 1, 60000],
            'mini ATM' => [['channel' => 'MINI ATM'], 1, 60000],
            'tanpa transaksi' => [['channel' => 'OFF US'], 0, 0],
            'filter gabungan' => [['start' => '2026-12-19', 'branch' => 'A', 'channel' => 'ON US'], 0, 0],
        ];
    }

    #[DataProvider('filters')]
    public function test_dashboard_matches_details_and_report(array $filters, int $qty, int $total): void
    {
        $this->actingAs($this->account('Administrator'));
        $filters += ['start' => '2026-12-18', 'end' => '2026-12-19'];
        $dashboard = $this->get(route('dashboard', $filters))->assertOk();
        $dashboard->assertSee('id="page-status"', false)
            ->assertSee('class="page-progress"', false)
            ->assertSee('Rp'.number_format($total, 0, ',', '.'));
        $summary = $dashboard->viewData('summary');
        $this->assertSame($qty, $summary['qty']);
        $this->assertSame($total, (int) $summary['total']);

        // Seluruh data sintetis muat dalam satu halaman rincian.
        $details = $this->get(route('transaksi', $filters))->assertOk()->viewData('records');
        $this->assertSame($qty, $details->total());
        $this->assertSame($total, (int) $details->getCollection()->sum('nominal'));

        $report = $this->get(route('laporan', $filters))->assertOk()->viewData('summary');
        foreach ([$summary['daily'], $summary['byChannel'], $report['daily']] as $rows) {
            $this->assertSame($qty, (int) $rows->sum('qty'));
            $this->assertSame($total, (int) $rows->sum('total'));
        }

        if ($qty === 0) {
            $dashboard->assertSee('Belum ada transaksi')->assertDontSee('id="daily"', false);
            $this->assertNull($summary['lastImport']);
        } else {
            $dashboard->assertSee('id="daily"', false);
            $this->assertNotNull($summary['lastImport']);
        }
    }
}
