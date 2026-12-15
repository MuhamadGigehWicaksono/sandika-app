<?php

/*
 * Rute panel admin (aksi ubah status/moderasi/pengguna/kata masih menunggu modul aksi admin).
 */

use App\Http\Controllers\PanelAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->controller(PanelAdminController::class)->group(function () {
    Route::get('/', 'ringkasan')->name('ringkasan');
    Route::get('/aspirasi', 'aspirasi')->name('aspirasi');
    Route::get('/moderasi', 'moderasi')->name('moderasi');
    Route::get('/pengguna', 'pengguna')->name('pengguna');
    Route::get('/pengaturan', 'pengaturan')->name('pengaturan');
});
