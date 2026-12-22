<?php

namespace Tests\Feature;

use Dom\HTMLDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImportNominalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs($this->account('Administrator'));
    }

    private function upload(string $csv, string $status = 'preview'): int
    {
        $response = $this->post('/impor', [
            'source' => 'transaksi', 'sheet' => 'ON US',
            'file' => UploadedFile::fake()->createWithContent('uji.csv', $csv),
        ])->assertSessionHasNoErrors();
        $batch = DB::table('import_batches')->latest('id')->first();
        $response->assertRedirect("/impor/$batch->id");
        $this->assertSame($status, $batch->status, $batch->issues);

        return $batch->id;
    }

    public static function amounts(): array
    {
        return [
            'pecahan berbeda' => ['12000.25', '7000.50', 19000.75],
            'dua hari sama' => ['10000.25', '10000.25', 20000.50],
        ];
    }

    #[DataProvider('amounts')]
    public function test_fractional_nominal_survives_publication_and_both_exports(string $first, string $second, float $total): void
    {
        $id = $this->upload("TERMINAL,CABANG,TANGGAL,JAM,KANAL,NOMINAL\n"
            ."T01,A,2026-12-20,09:15:00,ON US,$first\nT01,A,2026-12-21,09:15:00,ON US,$second\n");
        $this->get("/impor/$id")->assertOk()->assertSeeInOrder([$first, $second]);
        $this->post("/impor/$id/publikasi")->assertSessionHasNoErrors()->assertRedirect('/impor/riwayat');

        $query = http_build_query([
            'start' => '2026-12-20', 'end' => '2026-12-21', 'branch' => 'A', 'channel' => 'ON US', 'q' => 'T01',
        ]);
        $expected = ['2026-12-20' => (float) $first, '2026-12-21' => (float) $second];
        foreach (['dashboard', 'transaksi', 'laporan', 'laporan/cetak'] as $page) {
            $response = $this->get("/$page?$query")->assertOk();
            $summary = $response->viewData('summary');
            $this->assertSame($total, $summary['total']);
            $this->assertSame($expected, $summary['daily']->pluck('total', 'day')->all());
            if (in_array($page, ['dashboard', 'transaksi'], true)) {
                $details = collect($response->viewData('records')->all())->pluck('nominal', 'local_date');
                $this->assertSame($expected, $details->sortKeys()->all());
            }
        }

        $csv = $this->get("/laporan/ekspor/csv?$query")->assertOk()->streamedContent();
        $lines = preg_split('/\R/', trim($csv));
        $this->assertCount(3, $lines);
        $csvValues = [];
        foreach (array_slice($lines, 1) as $line) {
            [$date, $count, $amount] = str_getcsv($line, ',', '"', '');
            $this->assertSame('1', $count);
            $this->assertIsNumeric($amount);
            $csvValues[$date] = (float) $amount;
        }
        $this->assertSame($expected, $csvValues);
        $this->assertSame($total, array_sum($csvValues));

        $disk = Storage::disk('local');
        $disk->put('rekap.xlsx', $this->get("/laporan/ekspor/xlsx?$query")->assertOk()->streamedContent());
        $book = IOFactory::load($disk->path('rekap.xlsx'));
        try {
            $sheet = $book->getActiveSheet();
            $this->assertSame(3, $sheet->getHighestDataRow());
            $xlsxValues = [];
            foreach ([2, 3] as $row) {
                $amount = $sheet->getCell("C$row");
                $this->assertSame(DataType::TYPE_NUMERIC, $amount->getDataType());
                $this->assertSame(1, $sheet->getCell("B$row")->getValue());
                $xlsxValues[$sheet->getCell("A$row")->getValue()] = $amount->getValue();
            }
            $this->assertSame($expected, $xlsxValues);
            $this->assertSame($total, array_sum($xlsxValues));
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_downloadable_csv_reconciles_after_publish_replay_withdraw_and_restore(): void
    {
        $page = HTMLDocument::createFromString($this->get('/impor')->assertOk()->getContent(), LIBXML_NOERROR);
        $href = $page->querySelector('a[download="contoh-transaksi.csv"]')->getAttribute('href');
        $csv = rawurldecode(explode(',', $href, 2)[1]);
        $this->assertStringContainsString('T01,A,2026-12-20,09:15:00,ON US,12500.00', $csv);
        $id = $this->upload($csv);
        $this->assertDemoTotal(100000, 'Rp100.000');
        $this->post("/impor/$id/publikasi")->assertSessionHasNoErrors()->assertRedirect('/impor/riwayat');
        $this->assertDemoTotal(112500, 'Rp112.500');
        $this->upload($csv, 'rejected');
        $this->assertDemoTotal(112500, 'Rp112.500');
        $this->post("/impor/$id/tarik")->assertSessionHasNoErrors()->assertRedirect("/impor/$id");
        $this->assertDemoTotal(100000, 'Rp100.000');
        $this->post("/impor/$id/pulihkan")->assertSessionHasNoErrors()->assertRedirect("/impor/$id");
        $this->assertDemoTotal(112500, 'Rp112.500');
        $this->assertDatabaseCount('transactions', 4);
    }

    private function assertDemoTotal(int $total, string $display): void
    {
        $this->get('/dashboard?start=2026-12-18&end=2026-12-19')->assertOk()->assertSee('>Rp100.000<', false);
        foreach (['dashboard', 'transaksi', 'laporan', 'laporan/cetak'] as $page) {
            $summary = $this->get("/$page?start=2026-12-18&end=2026-12-20")
                ->assertOk()->assertSee(">$display<", false)->viewData('summary');
            $this->assertEquals($total, $summary['total']);
        }
    }
}
