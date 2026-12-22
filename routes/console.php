<?php

use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

Artisan::command('demo:password {role}', function () {
    if (! app()->environment('local')) {
        $this->error('Perintah ini hanya tersedia di komputer pengembangan.');
        return 1;
    }
    $role = ucfirst(strtolower($this->argument('role')));
    if (! array_key_exists($role, config('access'))) {
        $this->error('Pilih Administrator, Operasional, Monitoring atau Viewer.');
        return 1;
    }
    $user = User::where('email', strtolower($role).'@edc.test')->firstOrFail();
    $password = Str::password(18, symbols: false);
    DB::transaction(function () use ($user, $password) {
        $user->forceFill(['password' => $password, 'session_version' => DB::raw('session_version + 1')])->save();
        AuditLog::record('user.password_reset', null, 'user', $user->id);
    });
    $this->info($user->email.'  '.$password);
    $this->line('Simpan kata sandi baru ini hanya di komputer lokal.');
})->purpose('Buat kata sandi baru untuk satu akun demo lokal');
