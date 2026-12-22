<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Settings\AuditController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureBranchAccess;
use App\Http\Middleware\EnsureGlobalAdministrator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'pages.auth.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth', EnsureActive::class])->group(function () {
    Route::get('/', fn (Request $request) => to_route($request->user()->landingRoute()))->name('home');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', EnsureActive::class, EnsureBranchAccess::class])->group(function () {
    foreach (config('menu') as $name => $menu) {
        $route = match ($name) {
            'pengaturan' => Route::get('/pengaturan', [UserController::class, 'index']),
            'qris' => Route::view('/qris', 'pages.qris.index'),
            default => Route::get('/'.$name, MonitoringController::class),
        };
        $route->can($menu['permission'])->name($name);
    }

    require __DIR__.'/settings.php';
    require __DIR__.'/imports.php';
    Route::get('/pengaturan/aktivitas', AuditController::class)
        ->middleware(EnsureGlobalAdministrator::class)->name('pengaturan.aktivitas');

    Route::middleware('can:reports.view')->group(function () {
        Route::get('/laporan/ekspor/{format}', [ReportController::class, 'download'])
            ->whereIn('format', ['csv', 'xlsx'])->can('reports.export')->name('laporan.ekspor');
        Route::get('/laporan/cetak', [ReportController::class, 'print'])
            ->can('reports.print')->name('laporan.cetak');
    });
});
