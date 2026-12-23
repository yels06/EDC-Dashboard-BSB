<?php

use App\Http\Controllers\Settings\BranchController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Middleware\EnsureGlobalAdministrator;
use Illuminate\Support\Facades\Route;

Route::prefix('pengaturan')->name('pengaturan.')->middleware(EnsureGlobalAdministrator::class)->group(function () {
    Route::prefix('pengguna')->name('pengguna.')->whereNumber('account')->controller(UserController::class)->group(function () {
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{account}/ubah', 'edit')->name('edit');
        Route::put('/{account}', 'update')->name('update');
        Route::patch('/{account}/status', 'status')->name('status');
        Route::patch('/{account}/kata-sandi', 'password')->name('password');
    });

    Route::prefix('cabang')->name('cabang.')->whereNumber('branch')->controller(BranchController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{branch}/ubah', 'edit')->name('edit');
        Route::put('/{branch}', 'update')->name('update');
        Route::delete('/{branch}', 'destroy')->name('destroy');
    });
});
