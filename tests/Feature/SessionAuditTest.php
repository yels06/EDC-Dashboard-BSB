<?php

namespace Tests\Feature;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionAuditTest extends TestCase
{
    public function test_failed_logins_are_limited_even_when_case_changes_and_password_is_never_logged(): void
    {
        $password = Str::random(23);
        $this->from('/login')->post('/login', ['email' => ['uji'], 'password' => $password])
            ->assertSessionHasErrors('email')->assertSessionMissing('_old_input.password');
        $this->get('/login')->assertOk();
        for ($i = 0; $i < 6; ++$i) {
            $this->post('/login', ['email' => $i % 2 ? 'VIEWER@EDC.TEST' : 'viewer@edc.test', 'password' => $password])
                ->assertSessionHasErrors('email')->assertSessionMissing('_old_input.password');
        }
        $this->post('/login', ['email' => 'viewer@edc.test', 'password' => $password])
            ->assertStatus(429)->assertHeader('Retry-After')->assertSee('Terlalu banyak percobaan');
        $this->assertGuest();
        $logs = DB::table('audit_logs')->where('action', 'auth.login')->where('result', 'failed')->get();
        $this->assertCount(8, $logs);
        $this->assertStringNotContainsString($password, $logs->toJson());
        $this->assertStringNotContainsString('viewer@', $logs->toJson());
    }

    public function test_deactivation_then_reactivation_does_not_revive_an_existing_web_session(): void
    {
        $admin = $this->account('Administrator');
        $user = $this->account('Viewer');
        $user->update(['password' => $password = Str::random(21)]);
        $this->post('/login', ['email' => $user->email, 'password' => $password])
            ->assertRedirect('/laporan')->assertSessionHas('session_version', 1);
        $this->get('/laporan')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $settings = app(SettingsService::class);
        $settings->setActive($admin, $user, false);
        $settings->setActive($admin, $user, true);
        Auth::forgetGuards();
        $this->get('/laporan')->assertRedirect('/login')->assertSessionMissing('session_version');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.revoked', 'actor_id' => $user->id]);
    }

    public function test_log_is_global_admin_only_and_does_not_show_credentials(): void
    {
        $admin = $this->account('Administrator');
        $admin->update(['password' => $password = Str::random(22)]);
        $this->post('/login', ['email' => strtoupper($admin->email), 'password' => $password])->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login')->assertSessionMissing('session_version');
        $this->assertGuest();
        foreach (['auth.login', 'auth.logout'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'actor_id' => $admin->id, 'result' => 'success']);
        }
        $this->actingAs($admin)->get('/pengaturan/aktivitas')->assertOk()->assertSee('Administrator Demo')
            ->assertSee('Masuk')->assertSee('Keluar')->assertDontSee($password)->assertDontSee($admin->password);
        $this->actingAs($this->account('Viewer'))->get('/pengaturan/aktivitas')->assertForbidden()->assertSee('Akses terbatas');
    }
}
