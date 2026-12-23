<?php

namespace Tests\Review;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Reproduksi untuk peninjauan lintas modul. Jalankan secara eksplisit di SQLite :memory:.
class DecimalRenderingTest extends TestCase
{
    public static function pages(): iterable
    {
        foreach (['dashboard', 'transaksi', 'laporan', 'laporan/cetak'] as $page) {
            yield $page.' A' => [
                $page, ['12000.25', '7000.50'], '19000.75',
                ['20 Des' => 'Rp12.000,25', '21 Des' => 'Rp7.000,50', 'Total' => 'Rp19.000,75'],
            ];
            yield $page.' B' => [
                $page, ['10000.25', '10000.25'], '20000.50',
                ['20 Des' => 'Rp10.000,25', '21 Des' => 'Rp10.000,25', 'Total' => 'Rp20.000,50'],
            ];
        }
    }

    #[DataProvider('pages')]
    public function test_rupiah_per_day_and_total_keep_cents(string $page, array $amounts, string $total, array $expected): void
    {
        $this->seedPublishedTransactions($amounts);
        $query = http_build_query([
            'start' => '2026-12-20', 'end' => '2026-12-21', 'branch' => 'A', 'channel' => 'ON US', 'q' => 'T01',
        ]);
        $response = $this->actingAs($this->account('Administrator'))->get("/$page?$query")->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['qty']);
        $this->assertEquals($amounts, $summary['daily']->pluck('total')->all());
        $this->assertEquals($total, $summary['total']);

        $html = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        if ($page === 'dashboard') {
            $series = json_decode($html->getElementById('daily')->getAttribute('data-series'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertEquals($amounts, array_column($series, 'total'));
        }

        // Urutan tanggal rincian transaksi berlawanan dengan urutan tanggal laporan.
        $rendered = [];
        $rows = $html->querySelectorAll('main tbody tr:not(.total)');
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $day = substr(trim($row->querySelector('td:first-child')->textContent), 0, 2);
            $rendered[$day.' Des'] = trim($row->querySelector('td:last-child')->textContent);
        }
        ksort($rendered);
        $selector = match ($page) {
            'dashboard' => '.stats .stat.lilac strong',
            'transaksi' => 'main .section-title strong',
            default => 'main tr.total td:last-child',
        };
        $rendered['Total'] = trim($html->querySelector($selector)->textContent);
        $this->assertSame($expected, $rendered, 'Nilai rupiah dalam HTML /'.$page);
    }

    private function seedPublishedTransactions(array $amounts): void
    {
        $snapshot = DB::table('machine_snapshots as s')
            ->join('machines as m', 'm.id', '=', 's.machine_id')
            ->join('branches as b', 'b.id', '=', 's.branch_id')
            ->where('m.terminal_code', 'T01')->where('b.code', 'A')->sole(['s.id', 's.branch_id']);
        $batch = DB::table('import_batches')->insertGetId([
            'source' => 'transaksi', 'reference' => 'review-pecahan', 'status' => 'published', 'imported_at' => now(),
        ]);
        DB::table('import_batch_branches')->insert(['import_batch_id' => $batch, 'branch_id' => $snapshot->branch_id]);
        foreach (['2026-12-20', '2026-12-21'] as $index => $date) {
            DB::table('transactions')->insert([
                'import_batch_id' => $batch, 'machine_snapshot_id' => $snapshot->id, 'source_row' => $index + 2,
                'local_date' => $date, 'local_time' => '09:15:00', 'channel' => 'ON US', 'nominal' => $amounts[$index],
            ]);
        }
    }
}
