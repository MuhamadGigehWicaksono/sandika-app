<?php

use App\Http\Controllers\PanelAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->controller(PanelAdminController::class)->group(function () {
    Route::get('/', 'ringkasan')->name('ringkasan');
    Route::get('/aspirasi', 'aspirasi')->name('aspirasi');
    Route::patch('/aspirasi/{uuid}/status', 'ubahStatus')->name('aspirasi.status');
    Route::get('/moderasi', 'moderasi')->name('moderasi');
    Route::post('/moderasi/{id}/loloskan', 'loloskan')->name('moderasi.loloskan');
    Route::delete('/moderasi/{id}', 'hapusModerasi')->name('moderasi.hapus');
    Route::get('/pengguna', 'pengguna')->name('pengguna');
    Route::post('/pengguna/{id}/reset-sandi', 'resetSandi')->name('pengguna.reset');
    Route::patch('/pengguna/{id}/aktif', 'ubahAktif')->name('pengguna.aktif');
    Route::get('/pengaturan', 'pengaturan')->name('pengaturan');
    Route::post('/kata', 'simpanKata')->name('kata.simpan');
    Route::delete('/kata/{id}', 'hapusKata')->name('kata.hapus');
    Route::post('/integritas', 'periksaIntegritas')->name('integritas');
    Route::post('/data-contoh', 'kembalikanDataContoh')->name('data-contoh');
});
