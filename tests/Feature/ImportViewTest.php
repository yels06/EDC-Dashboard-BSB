<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportViewTest extends TestCase
{
    public function test_preview_escapes_uploaded_values_and_does_not_offer_unauthorized_actions(): void
    {
        $this->actingAs($this->account('Operasional'))->withViewErrors([]);
        $merchant = '<em>Nama toko</em>';
        $this->view('pages.impor.show', [
            'batch' => (object) [
                'id' => 77, 'reference' => 'uji-pratinjau', 'source' => 'master', 'status' => 'preview',
                'created_at' => '2026-12-20 09:15:00', 'imported_at' => null, 'row_count' => 1, 'error_count' => 0,
            ],
            'sample' => [['sheet' => 'EDC', 'row' => 2, 'data' => ['merchant_name' => $merchant]]],
            'issues' => [], 'canPublish' => false, 'canRecover' => false,
        ])->assertSee($merchant)->assertDontSee($merchant, false)
            ->assertDontSee(route('impor.publish', 77))->assertDontSee(route('impor.history'));
    }

    public function test_downloadable_examples_pass_preview_without_affecting_the_dashboard(): void
    {
        Storage::fake('local');
        $this->actingAs($this->account('Administrator'));
        $page = $this->get('/impor')->assertOk()->assertSee('Riwayat impor')
            ->assertSee('enctype="multipart/form-data"', false);
        preg_match_all('/download="contoh-(\w+)\.csv" href="data:text\/csv;charset=utf-8,([^"]+)"/', $page->getContent(), $examples);
        $this->assertSame(['master', 'transaksi'], $examples[1]);

        foreach ($examples[1] as $index => $source) {
            $file = UploadedFile::fake()->createWithContent('contoh.csv', rawurldecode($examples[2][$index]));
            $response = $this->post('/impor', [
                'source' => $source,
                'sheet' => $source === 'master' ? 'EDC' : 'ON US',
                'file' => $file,
            ])->assertSessionHasNoErrors()->assertRedirect();

            $this->get($response->headers->get('Location'))->assertOk()
                ->assertSee('Konfirmasi dan publikasikan')
                ->assertSee($source === 'master' ? '0007' : '12500.00')
                ->assertDontSee('contoh.csv');
        }
        $this->assertDatabaseCount('machine_snapshots', 3);
        $this->assertDatabaseCount('transactions', 3);
        $this->get('/dashboard')->assertOk()->assertSee('Rp100.000');
    }

    public function test_invalid_uploads_are_rejected_before_preview_and_audited_without_file_details(): void
    {
        $admin = $this->account('Administrator');
        $this->actingAs($admin)->from('/impor');
        $csv = UploadedFile::fake()->createWithContent('rahasia.csv', "BARIS,RAHASIA\n1,2\n");
        $cases = [
            ['master', null, $csv, 'sheet'],
            ['master', 'OFF US', $csv, 'sheet'],
            ['lain', 'EDC', $csv, 'source'],
            ['master', 'EDC', UploadedFile::fake()->create('rahasia.csv', config('imports.max_kb') + 1), 'file'],
            ['master', 'EDC', UploadedFile::fake()->createWithContent('rahasia.xls', 'A,B'), 'file'],
            ['master', 'EDC', UploadedFile::fake()->createWithContent('rahasia.csv', "\x00\x01\x02\x03"), 'file'],
            ['master', null, UploadedFile::fake()->createWithContent('rahasia.xlsx', 'A,B'), 'file'],
        ];
        foreach ($cases as [$source, $sheet, $file, $field]) {
            $this->post('/impor', compact('source', 'sheet', 'file'))
                ->assertRedirect('/impor')->assertSessionHasErrors($field);
        }
        $this->get('/impor')->assertSee('Isi berkas tidak sesuai')->assertDontSee('rahasia.xlsx');
        $this->assertDatabaseCount('import_batches', 2);
        $logs = DB::table('audit_logs')->where('action', 'import.upload')
            ->where('actor_id', $admin->id)->where('result', 'failed')->get();
        $this->assertCount(count($cases), $logs);
        $this->assertStringNotContainsString('rahasia', strtolower($logs->toJson()));
    }
}
