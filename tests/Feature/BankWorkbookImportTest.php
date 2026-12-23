<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class BankWorkbookImportTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = $this->account('Administrator');
        $this->actingAs($this->admin);
    }

    private function upload(string $source, array $rows, ?string $binaryPart = null, ?\Closure $configureArchive = null): object
    {
        $book = new Spreadsheet();
        $headers = array_keys(config("imports.workbooks.$source.headers"));
        $index = 0;
        foreach ($rows as $name => $data) {
            $sheet = $index++ === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle($name);
            if ($source === 'master') {
                $sheet->setCellValue('A1', 'Data mesin uji');
            }
            $sheet->fromArray([$headers, ...$data], null, $source === 'master' ? 'A2' : 'A1', true);
        }
        $path = Storage::disk('local')->path('workbook-uji.xlsx');
        try {
            (new Xlsx($book))->save($path);
            if ($binaryPart !== null || $configureArchive) {
                $archive = new ZipArchive();
                $this->assertTrue($archive->open($path));
                if ($binaryPart !== null) {
                    $archive->addFromString($binaryPart, 'pengaturan printer uji');
                }
                if ($configureArchive) {
                    $configureArchive($archive);
                }
                $archive->close();
            }
            $file = new UploadedFile($path, 'contoh.xlsx', null, null, true);
            $response = $this->post('/impor', compact('source', 'file'))->assertSessionHasNoErrors();
        } finally {
            $book->disconnectWorksheets();
        }
        $batch = DB::table('import_batches')->latest('id')->first();
        $response->assertRedirect('/impor/'.$batch->id);

        return $batch;
    }

    private function masterRows(): array
    {
        $edc = [1, 901, '18/12/2026', '000301', 'A', 'Merchant Uji', 'Alamat contoh', 'abaikan-app', 'abaikan-ac'];
        $mini = [2, 902, '18-12-2026', '000302', 'A', 'Koperasi Uji', '', '', ''];

        return ['DATA MESIN EDC DAN MINI ATM' => [$edc, $mini], 'EDC' => [$edc], 'MINI ATM' => [$mini]];
    }

    private function transactionRows(): array
    {
        $date = Date::formattedPHPToExcel(2026, 12, 20);
        $on = [$date, '90503', '000301', 'Merchant Uji', 901, 'abaikan-akun', 'Uji', 10.50, 10, '', '00', '', '000001'];
        $paired = $on;
        $paired[12] = '000002';
        $mini = [$date, '130102', '000302', 'Koperasi Uji', 902, '', '', 20, 20, '', '00', '', '000003'];

        return ['ON US' => [$on, $paired], 'OFF US' => [], 'MINI ATM' => [$mini]];
    }

    public function test_source_workbooks_publish_registered_offices_and_keep_transaction_codes(): void
    {
        $master = $this->upload('master', $this->masterRows(), 'xl/printerSettings/printerSettings1.bin');
        $this->assertSame('preview', $master->status, $master->issues ?? '');
        $this->assertSame(2, $master->row_count);
        $this->assertSame(['901', '902'], json_decode($master->pending_branch_codes, true));
        $this->get('/impor/'.$master->id)->assertOk()->assertSee('2 kode kantor baru')->assertSee('Cabang')
            ->assertSeeInOrder(['Master telah lolos pemeriksaan dan menunggu publikasi', 'Konfirmasi dan publikasikan', 'Pratinjau data']);
        $this->assertDatabaseCount('branches', 2);
        $this->assertDatabaseCount('machines', 3);
        $premature = $this->upload('transaksi', $this->transactionRows());
        $this->assertSame('rejected', $premature->status);
        $this->get('/impor/'.$premature->id)->assertOk()
            ->assertSee('Kode kantor belum tersedia untuk impor transaksi')
            ->assertSee('Buka riwayat impor master');
        $this->post('/impor/'.$master->id.'/publikasi')->assertSessionHasNoErrors()->assertRedirect('/impor/riwayat');
        $this->assertDatabaseHas('branches', ['code' => '901', 'name' => 'Cabang 901']);
        $this->assertDatabaseHas('branches', ['code' => '902', 'name' => 'Cabang 902']);
        $this->assertDatabaseHas('import_batches', ['id' => $master->id, 'status' => 'published', 'pending_branch_codes' => null]);
        $this->assertDatabaseHas('machines', ['terminal_code' => '000301', 'type' => 'EDC']);
        $this->assertDatabaseHas('machines', ['terminal_code' => '000302', 'type' => 'Mini ATM']);
        $this->assertDatabaseHas('machine_snapshots', [
            'import_batch_id' => $master->id, 'effective_from' => '2026-12-18', 'admin_status' => 'A',
        ]);
        $this->assertDatabaseCount('machine_snapshots', 5);
        $this->assertDatabaseCount('import_batch_branches', 2);
        $office = DB::table('branches')->where('code', '901')->value('id');
        $this->get("/pengaturan/cabang/$office/ubah")->assertOk()->assertSee('0 akun, 1 mesin, 1 batch impor');
        $this->delete("/pengaturan/cabang/$office", ['confirm_code' => '901'])->assertSessionHasErrors('branch');

        $duplicates = $this->transactionRows();
        $duplicates['ON US'][1] = $duplicates['ON US'][0];
        $duplicateBatch = $this->upload('transaksi', $duplicates);
        $this->assertSame('rejected', $duplicateBatch->status);
        $this->assertStringContainsString('Duplikat', $duplicateBatch->issues);

        $batch = $this->upload('transaksi', $this->transactionRows(), 'xl/printerSettings/printerSettings2.bin');
        $this->assertSame('preview', $batch->status, $batch->issues ?? '');
        $this->assertSame(3, $batch->row_count);
        $this->get('/impor/'.$batch->id)->assertOk()->assertSee('PCODE')->assertSee('RESPCODE')->assertSee('09:05:03')->assertDontSee('abaikan-akun');
        $this->post('/impor/'.$batch->id.'/publikasi')->assertSessionHasNoErrors()->assertRedirect('/impor/riwayat');
        foreach (['000001', '000002'] as $code) {
            $this->assertDatabaseHas('transactions', [
                'import_batch_id' => $batch->id, 'local_time' => '09:05:03', 'local_date' => '2026-12-20',
                'pcode' => $code, 'respcode' => '00', 'amount' => 10.50, 'nominal' => 10,
            ]);
        }
        $this->assertEquals(40, $this->get('/dashboard?start=2026-12-20&end=2026-12-20')->assertOk()->viewData('summary')['total']);
        $this->assertDatabaseCount('transactions', 6);
        $replay = $this->upload('transaksi', $this->transactionRows());
        $this->assertSame('rejected', $replay->status);
        $this->assertDatabaseCount('transactions', 6);
    }

    public function test_new_office_preview_is_global_only_and_rechecks_registration(): void
    {
        $branch = DB::table('branches')->where('code', 'A')->value('id');
        DB::table('branches')->where('id', $branch)->update(['code' => '901']);
        $batch = $this->upload('master', $this->masterRows());
        $this->assertSame('preview', $batch->status, $batch->issues ?? '');
        $this->assertSame(['902'], json_decode($batch->pending_branch_codes, true));
        $this->assertDatabaseHas('import_batch_branches', ['import_batch_id' => $batch->id, 'branch_id' => $branch]);
        $this->admin->forceFill(['all_branches' => false, 'branch_id' => $branch])->save();
        $this->get('/impor/'.$batch->id)->assertForbidden();
        $this->post('/impor/'.$batch->id.'/publikasi')->assertForbidden();
        $this->assertDatabaseCount('branches', 2);

        $this->admin->forceFill(['all_branches' => true, 'branch_id' => null])->save();
        DB::table('branches')->insert(['code' => '902', 'name' => 'Nama resmi']);
        $this->from('/impor/'.$batch->id)->post('/impor/'.$batch->id.'/publikasi')->assertSessionHasErrors('batch');
        $this->assertDatabaseHas('branches', ['code' => '902', 'name' => 'Nama resmi']);
        $this->assertDatabaseCount('branches', 3);
        $this->assertDatabaseCount('machines', 3);
    }

    public function test_new_offices_and_machines_roll_back_together_on_publication_failure(): void
    {
        $batch = $this->upload('master', $this->masterRows());
        $this->assertSame('preview', $batch->status);
        DB::unprepared("CREATE TRIGGER fail_bank_snapshot BEFORE INSERT ON machine_snapshots
            BEGIN SELECT RAISE(ABORT, 'uji rollback'); END");
        $this->from('/impor/'.$batch->id)->post('/impor/'.$batch->id.'/publikasi')->assertSessionHasErrors('batch');
        $this->assertDatabaseCount('branches', 2);
        $this->assertDatabaseCount('machines', 3);
        $this->assertDatabaseMissing('import_batch_branches', ['import_batch_id' => $batch->id]);
        $this->assertDatabaseHas('import_batches', ['id' => $batch->id, 'status' => 'preview']);
    }

    public function test_other_binary_parts_are_rejected_and_do_not_register_offices(): void
    {
        $batch = $this->upload('master', $this->masterRows(), 'xl/vbaProject.bin');
        $this->assertSame('rejected', $batch->status);
        $this->assertDatabaseCount('branches', 2);
        $this->get('/impor/'.$batch->id)->assertSee('makro VBA')->assertDontSee('ukuran terurai');
    }

    public function test_archive_diagnostics_distinguish_binary_parts_from_expanded_size_without_leaking_paths(): void
    {
        $unsupported = $this->upload('master', $this->masterRows(), 'xl/printerSettings/rahasia.bin');
        $this->assertSame('rejected', $unsupported->status);
        $this->get('/impor/'.$unsupported->id)->assertOk()
            ->assertSee('bagian biner yang tidak didukung')->assertDontSee('rahasia.bin');
        config(['imports.max_expanded_kb' => 1]);
        $oversized = $this->upload('master', $this->masterRows(), 'xl/printerSettings/printerSettings1.bin');
        $this->assertSame('rejected', $oversized->status);
        $this->get('/impor/'.$oversized->id)->assertOk()
            ->assertSee('melebihi batas 1 KiB')->assertDontSee('makro VBA');
        $this->assertDatabaseCount('machine_snapshots', 3);
    }

    public function test_invalid_source_dates_show_the_original_sheet_column_and_row(): void
    {
        $rows = $this->masterRows();
        $rows['EDC'][0][2] = '31/02/2026';
        $batch = $this->upload('master', $rows);
        $this->assertSame('rejected', $batch->status);
        $issue = json_decode($batch->issues, true, flags: JSON_THROW_ON_ERROR)[0];
        $this->assertSame(['EDC', 3, 'TGL_AKTIF'], [$issue['sheet'], $issue['row'], $issue['column']]);
        $this->assertStringContainsString('DD/MM/YYYY', $issue['reason']);
        $this->assertStringNotContainsString('31/02/2026', $batch->issues);
        $this->assertDatabaseCount('branches', 2);
    }

    public function test_macro_enabled_content_type_is_rejected_even_without_a_binary_part(): void
    {
        $batch = $this->upload('master', $this->masterRows(), configureArchive: function (ZipArchive $zip) {
            $xml = $zip->getFromName('[Content_Types].xml');
            $xml = str_replace('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml',
                'application/vnd.ms-excel.sheet.macroEnabled.main+xml', $xml, $count);
            $this->assertSame(1, $count);
            $zip->addFromString('[Content_Types].xml', $xml);
        });
        $this->assertSame('rejected', $batch->status);
        $this->assertStringContainsString('makro', $batch->issues);
        $this->assertDatabaseCount('branches', 2);
    }

    public function test_encrypted_sheet_is_reported_separately_from_macros(): void
    {
        $batch = $this->upload('master', $this->masterRows(), configureArchive: function (ZipArchive $zip) {
            $this->assertTrue($zip->setEncryptionName('xl/worksheets/sheet1.xml', ZipArchive::EM_AES_256, 'uji-sintetis'));
        });
        $this->assertSame('rejected', $batch->status);
        $this->get('/impor/'.$batch->id)->assertSee('terenkripsi')->assertDontSee('makro VBA');
    }
}
