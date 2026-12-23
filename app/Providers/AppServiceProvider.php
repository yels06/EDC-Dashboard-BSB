<?php

namespace App\Providers;

use App\Services\AuditLog;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            // Pastikan php artisan serve di Windows tetap meneruskan direktori temp untuk unggah berkas.
            ServeCommand::$passthroughVariables = array_values(array_unique([
                ...ServeCommand::$passthroughVariables,
                'TEMP',
                'TMP',
                'USERPROFILE',
            ]));
        }

        RateLimiter::for('login', function (Request $request) {
            $email = is_string($request->email) ? strtolower(trim($request->email)) : '';
            $limited = function (Request $request, array $headers) {
                AuditLog::record('auth.login', null, result: 'failed');

                return response()->view('pages.auth.login', [
                    'wait' => $headers['Retry-After'],
                ], 429, $headers);
            };

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip())->response($limited),
                Limit::perMinute(6)->by('akun:'.$email.'|'.$request->ip())->response($limited),
            ];
        });
    }
}
