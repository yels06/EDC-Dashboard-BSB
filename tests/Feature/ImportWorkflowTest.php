<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportWorkflowTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = $this->account('Administrator');
        $this->actingAs($this->admin);
    }

    private function upload(string $rows, string $sheet = 'ON US', string $status = 'preview'): object
    {
        $source = $sheet === 'EDC' ? 'master' : 'transaksi';
        $csv = implode(',', array_keys(config("imports.headers.$source")))."\n".$rows."\n";
        $file = UploadedFile::fake()->createWithContent('nama-privat.csv', $csv);
        $response = $this->post('/impor', compact('file', 'source', 'sheet'))->assertSessionHasNoErrors();
        $batch = DB::table('import_batches')->latest('id')->first();
        $response->assertRedirect('/impor/'.$batch->id);
        $this->assertSame($status, $batch->status, $batch->issues);
        Storage::disk('local')->assertExists($batch->file_path);

        return $batch;
    }

    private function total(int $expected): void
    {
        $filter = '?start=2026-12-20&end=2026-12-22';
        foreach (['/dashboard', '/laporan'] as $page) {
            $this->assertEquals($expected, $this->get($page.$filter)->assertOk()->viewData('summary')['total']);
        }
    }

    private function assertNewPreviewRequired(int $id): void
    {
        $response = $this->from("/impor/$id")->post("/impor/$id/publikasi");
        $this->assertDatabaseHas('import_batches', ['id' => $id, 'status' => 'preview', 'imported_at' => null]);
        $this->assertDatabaseCount('machines', 3);
        $this->assertDatabaseMissing('machine_snapshots', ['import_batch_id' => $id]);
        $this->assertDatabaseMissing('transactions', ['import_batch_id' => $id]);
        $response->assertRedirect("/impor/$id")->assertSessionHasErrors('batch');
        $this->get("/impor/$id")->assertOk()->assertSee('Buat pratinjau baru');
        $event = ['action' => 'import.publish', 'actor_id' => $this->admin->id, 'subject_type' => 'batch', 'subject_id' => $id];
        $this->assertDatabaseHas('audit_logs', $event + ['result' => 'failed']);
        $this->assertDatabaseMissing('audit_logs', $event + ['result' => 'success']);
    }

    public function test_swapping_branch_codes_after_preview_blocks_publication_even_with_the_same_ids(): void
    {
        $branches = DB::table('branches')->pluck('id', 'code');
        $batch = $this->upload("X01,A,Toko Satu,2026-12-20,\nX02,B,Toko Dua,2026-12-20,", 'EDC');
        $sample = $this->get("/impor/$batch->id")->assertOk()->viewData('sample');
        $this->assertSame(['X01' => 'A', 'X02' => 'B'], collect($sample)->pluck('data.branch_code', 'data.terminal_code')->all());

        foreach ([['A', 'TEMP'], ['B', 'A'], ['A', 'B']] as [$original, $code]) {
            $this->put('/pengaturan/cabang/'.$branches[$original], ['code' => $code, 'name' => 'Cabang '.$original])
                ->assertSessionHasNoErrors()->assertRedirect('/pengaturan/cabang');
        }
        $this->assertSame($branches['A'], DB::table('branches')->where('code', 'B')->value('id'));
        $this->assertSame($branches['B'], DB::table('branches')->where('code', 'A')->value('id'));
        $this->assertNewPreviewRequired($batch->id);
    }

    public function test_scoped_preview_requires_the_original_code_even_after_a_numeric_rename(): void
    {
        $id = DB::table('branches')->where('code', 'A')->value('id');
        DB::table('branches')->where('id', $id)->update(['code' => '1']);
        $this->admin->forceFill(['all_branches' => false, 'branch_id' => $id])->save();
        $batch = $this->upload('X01,1,Toko Satu,2026-12-20,', 'EDC');
        DB::table('branches')->where('id', $id)->update(['code' => '001']);
        $this->assertNewPreviewRequired($batch->id);
    }

    public function test_numeric_branch_codes_are_preserved_in_reverse_file_order(): void
    {
        $ids = DB::table('branches')->pluck('id', 'code');
        DB::table('branches')->where('id', $ids['A'])->update(['code' => '1']);
        DB::table('branches')->where('id', $ids['B'])->update(['code' => '001']);
        $batch = $this->upload("X02,001,Toko Dua,2026-12-20,\nX01,1,Toko Satu,2026-12-20,", 'EDC');
        $codes = DB::table('import_batch_branches')->where('import_batch_id', $batch->id)->pluck('preview_code', 'branch_id');
        $this->assertSame('1', $codes[$ids['A']]);
        $this->assertSame('001', $codes[$ids['B']]);
        $this->post("/impor/$batch->id/publikasi")->assertSessionHasNoErrors()->assertRedirect('/impor/riwayat');
        $actual = DB::table('machine_snapshots as s')->join('machines as m', 'm.id', '=', 's.machine_id')
            ->where('s.import_batch_id', $batch->id)->pluck('s.branch_id', 'm.terminal_code');
        $this->assertSame($ids['A'], $actual['X01']);
        $this->assertSame($ids['B'], $actual['X02']);
    }

    public function test_legacy_preview_without_code_evidence_must_be_recreated(): void
    {
        $batch = $this->upload('X01,A,Toko Satu,2026-12-20,', 'EDC');
        $this->useLegacyLink($batch->id);
        $this->assertNewPreviewRequired($batch->id);
    }

    private function useLegacyLink(int $batchId): void
    {
        // Baris yang sudah ada sebelum migrasi tetap memiliki ID cabang dan kode NULL.
        DB::table('import_batch_branches')->where('import_batch_id', $batchId)->update(['preview_code' => null]);
    }

    public function test_published_legacy_batch_keeps_history_and_recovery_after_renumbering(): void
    {
        $batch = $this->upload('T01,a,2026-12-20,09:15:00,ON US,12500.00');
        $this->post("/impor/$batch->id/publikasi")->assertRedirect('/impor/riwayat');
        $this->useLegacyLink($batch->id);
        $id = DB::table('branches')->where('code', 'A')->value('id');
        DB::table('branches')->where('id', $id)->update(['code' => '001']);
        $this->admin->forceFill(['all_branches' => false, 'branch_id' => $id])->save();
        $this->get('/impor/riwayat')->assertOk()->assertSee($batch->reference);
        $this->get("/impor/$batch->id")->assertOk()->assertSee('Terbit');
        $this->post("/impor/$batch->id/tarik")->assertSessionHasNoErrors();
        $this->total(0);
        $this->post("/impor/$batch->id/pulihkan")->assertSessionHasNoErrors();
        $this->total(12500);
    }

    public function test_same_day_supplement_and_move_from_open_placement_remain_blocked(): void
    {
        $supplement = $this->upload('T02,A,2026-12-18,17:30:00,ON US,777', status: 'rejected');
        $this->get("/impor/$supplement->id")->assertSee('Periode cabang dan kanal ini tumpang tindih');
        $move = $this->upload('T01,B,Toko Tujuan,2026-12-20,', 'EDC', 'rejected');
        $this->get("/impor/$move->id")->assertSee('Periode mesin tumpang tindih');
        $this->assertDatabaseCount('machine_snapshots', 3);
        $this->assertDatabaseCount('transactions', 3);
    }

    public function test_revalidation_prevents_two_previews_from_publishing_the_same_data(): void
    {
        $row = 'T01,A,2026-12-20,10:17:30,ON US,34567';
        $first = $this->upload($row);
        $second = $this->upload($row);
        $this->total(0);
        $this->post("/impor/$first->id/publikasi")->assertRedirect('/impor/riwayat');
        $this->total(34567);
        $this->post("/impor/$second->id/publikasi")->assertRedirect('/impor/'.$second->id);
        $this->get('/impor/'.$second->id)->assertSee('tumpang tindih')->assertDontSee('Konfirmasi dan publikasikan');
        $this->post("/impor/$first->id/publikasi")->assertSessionHasErrors('batch');
        $this->upload($row, status: 'rejected');
        $this->total(34567);
        $this->assertDatabaseCount('transactions', 4);
        $this->get('/impor/riwayat')->assertSee($first->reference)->assertSee('Ditolak')->assertSee('Terbit')
            ->assertDontSee($first->file_path)->assertDontSee($first->file_hash)->assertDontSee('nama-privat');
        $logs = DB::table('audit_logs')->get()->toJson();
        foreach (['nama-privat', $first->file_path, $first->file_hash, 'T01', '34567', '10:17:30'] as $secret) {
            $this->assertStringNotContainsString($secret, $logs);
        }
    }

    public function test_row_failures_have_sheet_position_column_and_reason_and_block_publication(): void
    {
        $batch = $this->upload(implode("\n", [
            'T01,A,2026-12-20,10:17:30,ON US,12',
            'T01,A,2026-12-20,10:17:30,ON US,12.00',
            'T01,A,2026-02-29,24:00:00,OFF US,bukan-angka',
            'T01,Z,2026-12-21,10:17:30,ON US,1',
            'T01,A,2026-12-17,10:17:30,ON US,1',
            'HILANG,A,2026-12-21,10:17:30,ON US,1',
        ]), status: 'rejected');
        $issues = collect(json_decode($batch->issues, true));
        $this->assertSame(['ON US'], $issues->pluck('sheet')->unique()->values()->all());
        $this->assertStringContainsString('Duplikat', $issues->firstWhere('row', 3)['reason']);
        $this->assertEqualsCanonicalizing(['TANGGAL', 'JAM', 'KANAL', 'NOMINAL'], $issues->where('row', 4)->pluck('column')->all());
        $this->assertSame('CABANG', $issues->firstWhere('row', 5)['column']);
        $this->assertSame('TERMINAL', $issues->firstWhere('row', 6)['column']);
        $this->assertSame('TERMINAL', $issues->firstWhere('row', 7)['column']);
        $this->post("/impor/$batch->id/publikasi")->assertSessionHasErrors('batch');
        $this->assertDatabaseCount('transactions', 3);

        $this->upload("T01,A,Toko Baru,2026-12-21,\n", 'EDC', 'rejected');
        $this->upload("001,A,Toko Lama,2026-12-20,2026-12-21\n001,B,Toko Baru,2026-12-21,", 'EDC', 'rejected');
        $this->assertDatabaseCount('machine_snapshots', 3);
    }

    public function test_file_integrity_is_checked_before_confirmation(): void
    {
        $batch = $this->upload('T01,A,2026-12-20,10:17:30,ON US,100');
        Storage::disk('local')->put($batch->file_path, 'berkas diubah');
        $this->get('/impor/'.$batch->id)->assertDontSee('Konfirmasi dan publikasikan');
        $this->post("/impor/$batch->id/publikasi")->assertSessionHasErrors('file');
        $this->assertDatabaseCount('transactions', 3);
        $this->assertDatabaseHas('audit_logs', ['action' => 'import.publish', 'subject_id' => $batch->id, 'result' => 'failed']);
    }

    public function test_database_error_after_machine_insert_rolls_back_entire_publication(): void
    {
        $batch = $this->upload("0001,A,Toko Uji,2026-12-20,\n0002,B,Toko Uji,2026-12-20,", 'EDC');
        // Paksa kegagalan di SQLite pengujian setelah mesin ditulis, sebelum batch berstatus terbit.
        DB::unprepared("CREATE TRIGGER fail_snapshot BEFORE INSERT ON machine_snapshots
            BEGIN SELECT RAISE(ABORT, 'uji rollback'); END");
        $this->from('/impor/'.$batch->id)->post("/impor/$batch->id/publikasi")
            ->assertSessionHasErrors('batch')->assertRedirect('/impor/'.$batch->id);
        $this->assertDatabaseCount('machines', 3);
        $this->assertDatabaseCount('machine_snapshots', 3);
        $this->assertDatabaseHas('import_batches', ['id' => $batch->id, 'status' => 'preview', 'imported_at' => null]);
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $batch->id, 'action' => 'import.publish', 'result' => 'failed']);
        $this->assertDatabaseMissing('audit_logs', ['subject_id' => $batch->id, 'action' => 'import.publish', 'result' => 'success']);
    }

    public function test_recovery_preserves_dependencies_and_checks_replacement_periods(): void
    {
        $master = $this->upload('0009,A,Toko Uji,2026-12-20,2026-12-25', 'EDC');
        $this->post("/impor/$master->id/publikasi")->assertSessionHasNoErrors();
        $tx = $this->upload("0009,A,2026-12-20,08:00:00,ON US,100\n0009,A,2026-12-22,10:00:00,ON US,200");
        $this->post("/impor/$tx->id/publikasi")->assertSessionHasNoErrors();
        $this->total(300);
        $this->post("/impor/$master->id/tarik")->assertSessionHasErrors('batch');
        $this->post("/impor/$tx->id/tarik")->assertRedirect('/impor/'.$tx->id);
        $this->total(0);
        $this->post("/impor/$master->id/tarik")->assertSessionHasNoErrors();
        $this->post("/impor/$tx->id/pulihkan")->assertSessionHasErrors('batch');
        $this->post("/impor/$master->id/pulihkan")->assertSessionHasNoErrors();
        $this->post("/impor/$tx->id/pulihkan")->assertSessionHasNoErrors();
        $this->total(300);
        $replacement = '0009,A,2026-12-21,08:00:00,ON US,500';
        $this->upload($replacement, status: 'rejected');
        $this->post("/impor/$tx->id/tarik")->assertSessionHasNoErrors();
        $new = $this->upload($replacement);
        $this->post("/impor/$new->id/publikasi")->assertSessionHasNoErrors();
        $this->post("/impor/$tx->id/pulihkan")->assertSessionHasErrors('batch');
        $this->total(500);
        $this->assertDatabaseCount('transactions', 6);
        $this->assertDatabaseHas('import_batches', ['id' => $tx->id, 'status' => 'withdrawn']);
        foreach (['preview', 'publish', 'withdraw', 'restore'] as $event) {
            $this->assertDatabaseHas('audit_logs', ['action' => 'import.'.$event, 'subject_id' => $tx->id, 'result' => 'success']);
        }
        $demo = DB::table('import_batches')->where('reference', 'demo-master-01')->value('id');
        $this->post("/impor/$demo/tarik")->assertForbidden();
    }

    public function test_scoped_admin_cannot_access_other_branches_or_mixed_batches_even_by_direct_url(): void
    {
        $a = $this->upload('T01,A,2026-12-20,10:17:30,ON US,1234');
        $b = $this->upload('T03,B,2026-12-20,10:17:30,MINI ATM,4567', 'MINI ATM');
        $mixed = $this->upload("001,A,Satu,2026-12-20,\n002,B,Dua,2026-12-20,", 'EDC');
        $this->admin->forceFill(['all_branches' => false, 'branch_id' => DB::table('branches')->where('code', 'A')->value('id')])->save();
        $this->get('/impor/riwayat')->assertSee($a->reference)->assertDontSee($b->reference)
            ->assertDontSee($mixed->reference)->assertDontSee('demo-master');
        $this->get('/impor/'.$a->id)->assertOk();
        $this->post("/impor/$a->id/publikasi")->assertRedirect('/impor/riwayat');
        foreach ([$b, $mixed] as $hidden) {
            $this->get('/impor/'.$hidden->id)->assertForbidden();
            foreach (['publikasi', 'tarik', 'pulihkan'] as $action) {
                $this->post("/impor/$hidden->id/$action")->assertForbidden();
            }
        }
        $file = UploadedFile::fake()->createWithContent('uji.csv', "TERMINAL,CABANG,MERCHANT,MULAI,SELESAI\n003,B,Contoh,2026-12-20,\n");
        $this->post('/impor', ['source' => 'master', 'sheet' => 'EDC', 'file' => $file])->assertForbidden();
        $this->assertCount(3, Storage::disk('local')->allFiles('imports'));

        $this->admin->forceFill(['branch_id' => null])->save();
        foreach ([
            '/impor', '/impor/riwayat', '/impor/'.$a->id,
            '/dashboard', '/transaksi', '/status-edc', '/merchant', '/laporan', '/pengaturan', '/laporan/cetak',
        ] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->get('/qris')->assertNotFound();
        $this->post('/impor', [])->assertForbidden();
        $this->post("/impor/$a->id/tarik")->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_create_history_and_administrator_confirmation_are_separate_checks(): void
    {
        $operator = $this->account('Operasional');
        $operator->givePermissionTo('imports.create');
        $this->actingAs($operator);
        $tx = $this->upload('T01,A,2026-12-20,10:17:30,ON US,1234');
        $this->get('/impor/'.$tx->id)->assertOk()->assertDontSee('Konfirmasi dan publikasikan');
        $this->get('/impor/riwayat')->assertForbidden();
        $this->post("/impor/$tx->id/publikasi")->assertForbidden();
        $this->actingAs($this->admin)->post("/impor/$tx->id/publikasi")->assertRedirect('/impor/riwayat');
        $this->actingAs($operator)->get('/impor/'.$tx->id)->assertForbidden();
        $viewer = $this->account('Viewer');
        $this->actingAs($viewer)->get('/impor/'.$tx->id)->assertForbidden();
        $viewer->givePermissionTo('imports.history');
        $this->get('/impor/riwayat')->assertOk()->assertSee($tx->reference);
        $this->get('/impor/'.$tx->id)->assertOk()->assertDontSee('Tarik batch');
        $this->get('/impor')->assertForbidden();
        $this->post("/impor/$tx->id/tarik")->assertForbidden();
        $this->post("/impor/$tx->id/pulihkan")->assertForbidden();
    }

    public function test_rejected_rows_cannot_hide_a_second_branch_from_history_checks(): void
    {
        $rows = "001,A,Satu,2026-12-20,\n002,B,Dua,tanggal-salah,";
        $mixed = $this->upload($rows, 'EDC', 'rejected');
        $unknown = $this->upload("003,A,Tiga,2026-12-20,\n004,?,Empat,2026-12-20,", 'EDC', 'rejected');
        $this->admin->forceFill(['all_branches' => false, 'branch_id' => DB::table('branches')->where('code', 'A')->value('id')])->save();
        $this->get('/impor/riwayat')->assertOk()->assertDontSee($mixed->reference)->assertDontSee($unknown->reference);
        $this->get('/impor/'.$mixed->id)->assertForbidden();
        $this->get('/impor/'.$unknown->id)->assertForbidden();
        $file = UploadedFile::fake()->createWithContent('uji.csv', "TERMINAL,CABANG,MERCHANT,MULAI,SELESAI\n".$rows);
        $this->post('/impor', ['source' => 'master', 'sheet' => 'EDC', 'file' => $file])->assertForbidden();
    }

    public function test_numeric_branch_codes_remain_distinct_and_snapshot_dates_bound_the_summary(): void
    {
        DB::table('branches')->where('code', 'A')->update(['code' => '1']);
        DB::table('branches')->where('code', 'B')->update(['code' => '001']);
        $this->get('/dashboard?branch=1')->assertSee('Rp40.000')->assertDontSee('Rp60.000');
        $this->get('/dashboard?branch=001')->assertSee('Rp60.000')->assertDontSee('Rp40.000');
        $batch = $this->upload('T03,001,2026-12-20,18:30:00,MINI ATM,15.25', 'MINI ATM');
        $this->post("/impor/$batch->id/publikasi")->assertSessionHasNoErrors();
        $this->upload('T01,1,2026-12-20,10:00:00,ON US,999999999999999999.99', status: 'rejected');
        $this->admin->forceFill(['all_branches' => false, 'branch_id' => DB::table('branches')->where('code', '1')->value('id')])->save();
        $this->get('/dashboard?branch=001')->assertForbidden();
        $this->get('/impor/'.$batch->id)->assertForbidden();
        DB::table('machine_snapshots')->where('branch_id', $this->admin->branch_id)->update(['effective_from' => '2026-12-19']);
        $this->assertSame(0, $this->get('/dashboard')->viewData('summary')['qty']);
    }
}
