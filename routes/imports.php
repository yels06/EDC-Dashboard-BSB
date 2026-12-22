<?php

use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

Route::prefix('impor')->controller(ImportController::class)->group(function () {
    Route::get('/', 'index')->can('imports.create')->name('impor');
    Route::post('/', 'store')->can('imports.create')->name('impor.store');
    Route::get('/riwayat', 'history')->can('imports.history')->name('impor.history');
    // Akses detail bergantung pada status batch dan cakupan cabang.
    Route::get('/{batch}', 'show')->whereNumber('batch')->name('impor.show');
    Route::post('/{batch}/publikasi', 'publish')->whereNumber('batch')->can('imports.create')->name('impor.publish');
    Route::middleware(['can:imports.create', 'can:imports.history'])->group(function () {
        Route::post('/{batch}/tarik', 'withdraw')->whereNumber('batch')->name('impor.withdraw');
        Route::post('/{batch}/pulihkan', 'restore')->whereNumber('batch')->name('impor.restore');
    });
});
