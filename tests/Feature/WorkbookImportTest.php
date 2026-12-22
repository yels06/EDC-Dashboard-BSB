<?php

namespace Tests\Feature;

use App\Services\Monitoring\MonitoringData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class WorkbookImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs($this->account('Administrator'));
    }

    private function upload(string $source, array $rows, string $expectedStatus = 'preview'): int
    {
        $book = new Spreadsheet();
        foreach (config("imports.sheets.$source") as $index => $name) {
            $sheet = $index === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle($name);
            $sheet->fromArray([array_keys(config("imports.headers.$source")), ...($rows[$name] ?? [])], null, 'A1', true);
        }
        $stream = fopen('php://memory', 'w+b');
        try {
            (new Xlsx($book))->save($stream);
            rewind($stream);
            $file = UploadedFile::fake()->createWithContent('uji.xlsx', stream_get_contents($stream));
        } finally {
            fclose($stream);
            $book->disconnectWorksheets();
        }

        $response = $this->post('/impor', compact('source', 'file'))->assertSessionHasNoErrors();
        $batch = DB::table('import_batches')->latest('id')->first();
        $response->assertRedirect('/impor/'.$batch->id);
        $this->assertSame($expectedStatus, $batch->status, $batch->issues ?? '');

        return $batch->id;
    }

    private function publish(int $id): void
    {
        $this->post("/impor/$id/publikasi")->assertSessionHasNoErrors()->assertRedirect('/impor/riwayat');
        $this->assertDatabaseHas('import_batches', ['id' => $id, 'status' => 'published']);
    }

    public function test_reimporting_the_three_demo_transactions_cannot_double_the_dashboard_total(): void
    {
        $id = $this->upload('transaksi', [
            'ON US' => [
                ['T01', 'A', '2026-12-18', '09:05:03', 'ON US', 15000],
                ['T01', 'A', '2026-12-18', '11:30:00', 'ON US', 25000],
            ],
            'MINI ATM' => [['T03', 'B', '2026-12-19', '14:20:00', 'MINI ATM', 60000]],
        ], 'rejected');

        $this->get("/impor/$id")->assertOk()->assertSee('tumpang tindih')
            ->assertSee('ON US')->assertSee('MINI ATM')->assertDontSee('Konfirmasi dan publikasikan');
        $this->assertDatabaseCount('transactions', 3);
        $summary = $this->get('/dashboard')->assertOk()->assertSee('Rp100.000')
            ->assertDontSee('Rp200.000')->viewData('summary');
        $this->assertSame([3, 2, 1, 3, 100000], [
            $summary['population'], $summary['active'], $summary['inactive'], $summary['qty'], (int) $summary['total'],
        ]);
        foreach (['A' => 40000, 'B' => 60000] as $branch => $expected) {
            $summary = $this->get('/laporan?branch='.$branch)->assertOk()->viewData('summary');
            $this->assertSame($expected, (int) $summary['total']);
        }
    }

    public function test_published_transactions_keep_the_snapshot_on_each_side_of_a_branch_move(): void
    {
        $admin = $this->account('Administrator');
        $monitoring = app(MonitoringData::class);
        $filter = ['start' => '2026-12-20', 'end' => '2026-12-23', 'q' => '0007'];
        $master = $this->upload('master', [
            'EDC' => [
                ['0007', 'A', 'Toko Lama', '2026-12-20', '2026-12-21'],
                ['0007', 'B', 'Toko Baru', '2026-12-22', '2026-12-23'],
            ],
        ]);
        $this->get("/impor/$master")->assertOk()->assertSee('0007')->assertSee('Toko Lama')->assertSee('Toko Baru');
        $this->assertSame(0, $monitoring->summary($admin, $filter)['population']);
        $this->publish($master);
        $this->assertDatabaseCount('machines', 4);
        $this->assertDatabaseCount('machine_snapshots', 5);

        $tx = $this->upload('transaksi', [
            'ON US' => [['0007', 'A', '2026-12-21', '23:59:59', 'ON US', 12000.25]],
            'OFF US' => [['0007', 'B', '2026-12-22', '00:00:00', 'OFF US', 7000.50]],
        ]);
        $this->assertSame(0, $monitoring->summary($admin, $filter)['qty']);
        $this->publish($tx);
        $summary = $monitoring->summary($admin, $filter);
        $this->assertSame(1, $summary['population']);
        $this->assertSame(2, $summary['qty']);
        $this->assertEquals(19000.75, $summary['total']);

        foreach (['A' => ['Toko Lama', 12000.25], 'B' => ['Toko Baru', 7000.50]] as $code => [$merchant, $total]) {
            $scoped = $filter + ['branch' => $code];
            $this->assertEquals($total, $monitoring->summary($admin, $scoped)['total']);
            $record = $monitoring->transactions($admin, $scoped)->sole();
            $this->assertSame('0007', $record->terminal_code);
            $this->assertSame($merchant, $record->merchant_name);
            $this->assertSame('Cabang '.$code, $record->branch);
        }
        $admin->forceFill(['all_branches' => false, 'branch_id' => DB::table('branches')->where('code', 'A')->value('id')])->save();
        $this->actingAs($admin);
        $this->assertEquals(12000.25, $monitoring->summary($admin, $filter)['total']);
        $this->get("/impor/$master")->assertForbidden();
        $this->get("/impor/$tx")->assertForbidden();
    }

    public function test_one_invalid_sheet_rejects_the_whole_workbook(): void
    {
        $id = $this->upload('transaksi', [
            'ON US' => [['T01', 'A', '2026-12-20', '10:11:12', 'ON US', 9000]],
            'OFF US' => [['T02', 'B', '2026-12-20', '12:13:14', 'OFF US', 7500]],
        ], 'rejected');

        $this->get("/impor/$id")->assertOk()->assertSee('OFF US')->assertSee('TERMINAL')
            ->assertDontSee('Konfirmasi dan publikasikan');
        $this->assertDatabaseMissing('transactions', ['import_batch_id' => $id]);
        $this->assertDatabaseCount('transactions', 3);
    }
}
