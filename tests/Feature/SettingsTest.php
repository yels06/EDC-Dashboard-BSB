<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    private function accountData(): array
    {
        $password = Str::random(20);

        return [
            'name' => 'Pengguna Uji', 'email' => 'Pengguna@EDC.Test', 'role' => 'Monitoring',
            'branch_id' => Branch::where('code', 'A')->value('id'),
            'password' => $password, 'password_confirmation' => $password,
        ];
    }

    public function test_create_edit_and_reassign_account_with_scoped_access_and_audit(): void
    {
        $admin = $this->account('Administrator');
        $this->actingAs($admin)->get('/pengaturan/pengguna/tambah')->assertOk()->assertSee('Buat akun');
        $data = $this->accountData();
        $this->post('/pengaturan/pengguna', $data)->assertSessionHasNoErrors()->assertRedirect('/pengaturan');
        $user = User::where('email', 'pengguna@edc.test')->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->assertTrue($user->hasExactRoles(['Monitoring']));
        $this->assertFalse($user->all_branches);
        $this->assertEquals($data['branch_id'], $user->branch_id);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Rp40.000')->assertDontSee('Rp60.000');
        $this->get('/dashboard?branch=B')->assertForbidden();
        $this->get('/laporan')->assertForbidden();

        $path = '/pengaturan/pengguna/'.$user->id;
        $this->actingAs($admin)->get($path.'/ubah')->assertOk()->assertSee('Pengguna Uji');
        $this->put($path, [
            'email' => 'EDIT@edc.test', 'name' => 'Akun Diubah', 'role' => 'Viewer',
            'branch_id' => 'all', 'password' => 'tidak-berubah', 'is_active' => 0,
        ])->assertSessionHasNoErrors()->assertRedirect('/pengaturan');
        $user->refresh();
        $this->assertSame('edit@edc.test', $user->email);
        $this->assertTrue($user->hasExactRoles(['Viewer']));
        $this->assertTrue($user->all_branches);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->branch_id);
        $this->assertEquals(2, $user->session_version);
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->actingAs($user)->get('/laporan')->assertOk()->assertSee('Rp100.000');
        $this->get('/dashboard')->assertForbidden();
        foreach (['created', 'updated', 'role_changed', 'scope_changed'] as $event) {
            $this->assertDatabaseHas('audit_logs', [
                'actor_id' => $admin->id, 'action' => 'user.'.$event, 'subject_id' => $user->id,
            ]);
        }
    }

    public function test_user_validation_rejects_ambiguous_scope_duplicate_email_and_invalid_password(): void
    {
        $this->actingAs($this->account('Administrator'));
        $data = $this->accountData();
        $this->post('/pengaturan/pengguna', [
            ...$data, 'email' => 'VIEWER@EDC.TEST', 'role' => 'Tak dikenal',
            'all_branches' => true, 'password' => 'pendek',
        ])->assertSessionHasErrors(['email', 'role', 'branch_id', 'password'])
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->post('/pengaturan/pengguna', [
            ...$data, 'password_confirmation' => 'berbeda', 'branch_id' => 9999,
        ])->assertSessionHasErrors(['password', 'branch_id']);
        $long = str_repeat('é', 37);
        $this->post('/pengaturan/pengguna', [
            ...$data, 'password' => $long, 'password_confirmation' => $long,
        ])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 4);
    }

    public function test_reset_password_deactivate_and_reactivate_revoke_old_sessions(): void
    {
        $admin = $this->account('Administrator');
        $user = $this->account('Viewer');
        $path = '/pengaturan/pengguna/'.$user->id;
        $new = Str::random(20);
        $this->actingAs($admin)->patch($path.'/kata-sandi', ['password' => $new])->assertSessionHasErrors('password');
        $this->patch($path.'/kata-sandi', ['password' => $new, 'password_confirmation' => $new])
            ->assertSessionHasNoErrors()->assertRedirect('/pengaturan');
        $this->assertTrue(Hash::check($new, $user->refresh()->password));
        $this->assertEquals(2, $user->session_version);
        $this->patch($path.'/status', ['is_active' => 0])->assertRedirect('/pengaturan');
        $this->assertFalse($user->refresh()->is_active);
        $this->actingAs($user)->get('/laporan')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => $new])->assertSessionHasErrors('email');
        $this->actingAs($admin)->patch($path.'/status', ['is_active' => 1])->assertRedirect('/pengaturan');
        $this->assertTrue($user->refresh()->is_active);
        $this->assertEquals(4, $user->session_version);
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $new])->assertRedirect('/laporan');
        foreach (['password_reset', 'deactivated', 'activated'] as $event) {
            $this->assertDatabaseHas('audit_logs', ['action' => 'user.'.$event, 'subject_id' => $user->id]);
        }
        $this->assertStringNotContainsString($new, DB::table('audit_logs')->get()->toJson());
    }

    public function test_last_global_admin_cannot_be_deactivated_demoted_or_scoped_to_one_branch(): void
    {
        $admin = $this->account('Administrator');
        $path = '/pengaturan/pengguna/'.$admin->id;
        $other = $this->account('Viewer');
        $other->syncRoles(['Administrator']);
        $other->forceFill(['is_active' => false])->save();
        $this->actingAs($admin)->patch($path.'/status', ['is_active' => 0])->assertSessionHasErrors('role');
        $this->put($path, [...$this->accountData(), 'role' => 'Operasional', 'branch_id' => 'all'])
            ->assertSessionHasErrors('role');
        $other->forceFill(['is_active' => true, 'all_branches' => false, 'branch_id' => Branch::first()->id])->save();
        $this->put($path, [...$this->accountData(), 'role' => 'Administrator'])->assertSessionHasErrors('role');
        $this->assertTrue($admin->refresh()->is_active && $admin->all_branches && $admin->hasRole('Administrator'));
        $other->forceFill(['all_branches' => true, 'branch_id' => null])->save();
        $this->actingAs($other)->patch($path.'/status', ['is_active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($admin->refresh()->is_active);
    }

    public function test_changing_own_password_revokes_the_existing_web_session(): void
    {
        $admin = $this->account('Administrator');
        $old = Str::random(20);
        $admin->update(['password' => $old]);
        $this->post('/login', ['email' => $admin->email, 'password' => $old])->assertRedirect('/dashboard');
        $this->get('/pengaturan')->assertOk();

        // Bahkan masukan yang menyerupai hash harus diperlakukan sebagai teks baru.
        $new = Hash::make(Str::random(20));
        $this->patch('/pengaturan/pengguna/'.$admin->id.'/kata-sandi', [
            'password' => $new, 'password_confirmation' => $new,
        ])->assertSessionHasNoErrors()->assertRedirect('/pengaturan');
        Auth::forgetGuards();
        $this->get('/pengaturan')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $admin->email, 'password' => $old])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $admin->email, 'password' => $new])->assertRedirect('/dashboard');
    }

    public function test_settings_are_protected_even_with_direct_permission_or_scoped_admin_role(): void
    {
        $viewer = $this->account('Viewer');
        $this->actingAs($viewer)->get('/pengaturan')->assertForbidden();
        $viewer->givePermissionTo('settings.manage');
        $admin = $this->account('Administrator');
        $admin->forceFill(['all_branches' => false, 'branch_id' => Branch::first()->id])->save();
        foreach ([$viewer, $admin] as $actor) {
            $this->actingAs($actor)->get('/pengaturan')->assertOk()->assertSee('Hak akses per peran')
                ->assertDontSee('Tambah pengguna')->assertDontSee('monitoring@edc.test');
            $this->get('/pengaturan/pengguna/tambah')->assertForbidden();
            $this->get('/pengaturan/cabang')->assertForbidden();
            $this->get('/pengaturan/aktivitas')->assertForbidden();
            $this->post('/pengaturan/pengguna', $this->accountData())->assertForbidden();
            $this->put('/pengaturan/pengguna/'.$viewer->id, $this->accountData())->assertForbidden();
            $this->patch('/pengaturan/pengguna/'.$viewer->id.'/status', ['is_active' => 0])->assertForbidden();
            $this->patch('/pengaturan/pengguna/'.$viewer->id.'/kata-sandi', [])->assertForbidden();
            $this->post('/pengaturan/cabang', [])->assertForbidden();
            $this->delete('/pengaturan/cabang/'.Branch::first()->id)->assertForbidden();
        }
        $this->assertDatabaseCount('users', 4);
    }

    public function test_filter_search_and_pagination_keep_the_selected_filters(): void
    {
        $this->actingAs($this->account('Administrator'));
        for ($i = 0; $i < 11; $i++) {
            $user = User::create(['name' => 'Tes '.sprintf('%02d', $i), 'email' => "tes{$i}@edc.test", 'password' => Str::random(20)]);
            $user->assignRole('Viewer');
        }
        $this->get('/pengaturan?q=Tes&role=Viewer&status=aktif')->assertOk()
            ->assertSee('tes0@edc.test')->assertDontSee('tes10@edc.test')->assertSee('role=Viewer');
        $this->get('/pengaturan?q=Tes&role=Viewer&status=aktif&page=2')->assertOk()->assertSee('tes10@edc.test');
        $this->get('/pengaturan?q=tes10@')->assertSee('tes10@edc.test')->assertDontSee('tes0@edc.test');
        $this->get('/pengaturan?status=nonaktif')->assertSee('Tidak ada pengguna');
        $this->get('/pengaturan?role=Admin')->assertSessionHasErrors('role');
    }

    public function test_branch_delete_dialog_is_available_on_list_and_edit_and_requires_current_code(): void
    {
        $this->actingAs($this->account('Administrator'));
        $branch = Branch::create(['code' => '001', 'name' => 'Uji <Barat>']);
        $path = '/pengaturan/cabang/'.$branch->id;
        $this->get('/pengaturan/cabang/tambah')->assertOk()->assertDontSee('Hapus cabang');
        foreach (['/pengaturan/cabang', $path.'/ubah'] as $page) {
            $html = $this->get($page)->assertOk()->assertSee('Uji <Barat>')->assertDontSee('<Barat>', false);
            $doc = HTMLDocument::createFromString($html->getContent(), LIBXML_NOERROR);
            $id = 'hapus-cabang-'.$branch->id;
            $open = $doc->querySelector('button.branch-delete[aria-controls="'.$id.'"]');
            $this->assertNotNull($open);
            $this->assertSame('button', $open->getAttribute('type'));
            $this->assertFalse($open->hasAttribute('disabled'));
            $dialog = $doc->querySelector('dialog#'.$id);
            $this->assertNotNull($dialog);
            $this->assertStringContainsString($branch->name, $dialog->textContent);
            $this->assertNotNull($dialog->querySelector('button[autofocus]'));
            $form = $dialog->querySelector('form[method="post"]');
            $this->assertSame(url($path), $form->getAttribute('action'));
            $this->assertNotNull($form->querySelector('input[name="_token"]'));
            $this->assertNotNull($form->querySelector('input[name="_method"][value="DELETE"]'));
            $this->assertNotNull($form->querySelector('button[name="confirm_code"][value="001"]'));
        }

        foreach ([[], ['confirm_code' => '1']] as $data) {
            $this->delete($path, $data)->assertSessionHasErrors('branch');
            $this->assertDatabaseHas('branches', ['id' => $branch->id]);
        }
        $branch->update(['code' => '002']);
        $this->delete($path, ['confirm_code' => '001'])->assertSessionHasErrors('branch');
        $this->assertDatabaseMissing('audit_logs', ['action' => 'branch.deleted', 'subject_id' => $branch->id]);
    }

    public function test_branch_deletion_explains_all_links_and_rechecks_them_on_submit(): void
    {
        $this->actingAs($this->account('Administrator'));
        $branch = Branch::where('code', 'A')->firstOrFail();
        $path = '/pengaturan/cabang/'.$branch->id;
        $this->account('Viewer')->forceFill(['branch_id' => $branch->id, 'all_branches' => false, 'is_active' => false])->save();
        $snapshot = DB::table('machine_snapshots')->where('branch_id', $branch->id)->first();
        DB::table('machine_snapshots')->insert([
            'machine_id' => $snapshot->machine_id, 'branch_id' => $branch->id,
            'import_batch_id' => $snapshot->import_batch_id, 'effective_from' => '2025-01-01', 'effective_until' => '2025-12-31',
        ]);
        DB::table('import_batch_branches')->insert(['branch_id' => $branch->id, 'import_batch_id' => $snapshot->import_batch_id]);
        foreach (['/pengaturan/cabang', $path.'/ubah'] as $page) {
            $response = $this->get($page)->assertOk()->assertSee('1 akun, 2 mesin, 1 batch impor');
            $doc = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
            $this->assertNull($doc->querySelector('form[action="'.url($path).'"] input[value="DELETE"]'));
        }
        $this->from($path.'/ubah')->delete($path, ['confirm_code' => 'A'])->assertSessionHasErrors([
            'branch' => 'Cabang A tidak dapat dihapus. Masih terkait dengan 1 akun, 2 mesin, 1 batch impor.',
        ]);
        $this->assertDatabaseHas('branches', ['id' => $branch->id]);

        $free = Branch::create(['code' => 'NEW', 'name' => 'Baru']);
        $url = '/pengaturan/cabang/'.$free->id;
        $this->get($url.'/ubah')->assertOk()->assertSee('Konfirmasi penghapusan');
        DB::table('import_batch_branches')->insert(['branch_id' => $free->id, 'import_batch_id' => $snapshot->import_batch_id]);
        $this->delete($url, ['confirm_code' => 'NEW'])->assertSessionHasErrors([
            'branch' => 'Cabang NEW tidak dapat dihapus. Masih terkait dengan 0 akun, 0 mesin, 1 batch impor.',
        ]);
        $this->assertDatabaseHas('branches', ['id' => $free->id]);
    }

    public function test_branch_codes_are_unique_and_relations_block_deletion(): void
    {
        $this->actingAs($this->account('Administrator'))->get('/pengaturan/cabang')->assertOk()->assertSee('Cabang A');
        $this->get('/pengaturan/cabang/tambah')->assertOk();
        $this->post('/pengaturan/cabang', ['name' => 'Duplikat', 'code' => 'a'])->assertSessionHasErrors('code');
        $this->post('/pengaturan/cabang', ['name' => 'Uji', 'code' => '001'])->assertRedirect('/pengaturan/cabang');
        $branch = Branch::where('code', '001')->firstOrFail();
        $path = '/pengaturan/cabang/'.$branch->id;
        $this->get($path.'/ubah')->assertOk()->assertSee('001');
        $this->put($path, ['name' => 'Cabang Uji', 'code' => '001'])->assertSessionHasNoErrors();
        $this->assertSame('Cabang Uji', $branch->refresh()->name);
        $this->put($path, ['name' => 'Duplikat', 'code' => 'B'])->assertSessionHasErrors('code');
        $this->delete('/pengaturan/cabang/'.Branch::where('code', 'A')->value('id'), ['confirm_code' => 'A'])->assertSessionHasErrors('branch');
        $viewer = $this->account('Viewer');
        $viewer->forceFill(['all_branches' => false, 'branch_id' => $branch->id])->save();
        $this->delete($path, ['confirm_code' => '001'])->assertSessionHasErrors('branch');
        $this->assertEquals($branch->id, $viewer->refresh()->branch_id);
        $viewer->forceFill(['branch_id' => null])->save();
        $this->delete($path, ['confirm_code' => '001'])->assertRedirect('/pengaturan/cabang');
        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
        foreach (['created', 'updated', 'deleted'] as $event) {
            $this->assertDatabaseHas('audit_logs', ['action' => 'branch.'.$event, 'subject_id' => $branch->id]);
        }
        $reserved = Branch::create(['name' => 'Impor', 'code' => '007']);
        DB::table('import_batch_branches')->insert(['branch_id' => $reserved->id, 'import_batch_id' => DB::table('import_batches')->value('id')]);
        $this->delete('/pengaturan/cabang/'.$reserved->id, ['confirm_code' => '007'])->assertSessionHasErrors('branch');
    }
}
