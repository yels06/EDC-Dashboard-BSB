<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleTest extends TestCase
{
    public static function roles(): array
    {
        $monitor = ['dashboard', 'transaksi', 'qris', 'status-edc'];
        $ops = [...$monitor, 'merchant', 'laporan'];
        return [
            'Administrator' => ['Administrator', [...$ops, 'pengaturan'], 'dashboard'],
            'Operasional' => ['Operasional', $ops, 'dashboard'],
            'Monitoring' => ['Monitoring', $monitor, 'dashboard'],
            'Viewer' => ['Viewer', ['laporan'], 'laporan'],
        ];
    }

    #[DataProvider('roles')]
    public function test_login_menu_and_direct_urls(string $role, array $visible, string $landing): void
    {
        $account = $this->account($role);
        $password = Str::random(22);
        $account->update(['password' => $password]);

        $this->post('/login', ['email' => $account->email, 'password' => $password])
            ->assertRedirect(route($landing));
        $home = $this->get('/'.$landing)->assertOk();
        $this->assertCount(7, config('menu'));
        foreach (array_keys(config('menu')) as $page) {
            $allowed = in_array($page, $visible, true);
            $this->get('/'.$page)->assertStatus($allowed ? 200 : 403);
            $link = 'href="'.route($page).'"';
            $allowed ? $home->assertSee($link, false) : $home->assertDontSee($link, false);
        }
        foreach (['/impor', '/laporan/ekspor/csv', '/laporan/ekspor/xlsx', '/laporan/cetak'] as $action) {
            $this->get($action)->assertStatus($role === 'Administrator' ? 200 : 403);
        }
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/laporan')->assertRedirect(route('login'));
    }

    public function test_inactive_user_is_denied_before_and_after_login(): void
    {
        $user = $this->account('Viewer');
        $pw = Str::random(22);
        $user->forceFill(['password' => $pw, 'is_active' => false])->save();
        $this->post('/login', ['email' => $user->email, 'password' => $pw])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/laporan')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_import_permission_does_not_open_export_or_print(): void
    {
        $operator = $this->account('Operasional');
        $operator->givePermissionTo('imports.create');
        $this->actingAs($operator)->get('/impor')->assertOk();
        $this->get('/laporan/ekspor/csv')->assertForbidden();
        $this->get('/laporan/cetak')->assertForbidden();
    }

    public function test_user_scope_limits_queries_and_exports(): void
    {
        $user = $this->account('Administrator');
        $user->forceFill(['all_branches' => false, 'branch_id' => DB::table('branches')->where('code', 'A')->value('id')])->save();
        $this->actingAs($user)->get('/transaksi')->assertOk()->assertSee('T01')->assertDontSee('T03');
        $this->get('/dashboard')->assertOk()->assertSee('Rp40.000')->assertDontSee('Rp100.000');
        foreach (['dashboard', 'laporan', 'transaksi', 'status-edc', 'merchant', 'laporan/ekspor/csv', 'laporan/ekspor/xlsx', 'laporan/cetak'] as $page) {
            $this->get('/'.$page.'?branch=B')->assertForbidden();
        }
        $user->branch_id = null;
        $user->save();
        $this->get('/laporan')->assertForbidden();
    }
}
