<?php

/*
 * RUTE SEMENTARA: supaya login punya tujuan. Hapus tiap rute di sini saat fitur aslinya
 * (aspirasi, admin) dibuat, dengan nama rute yang sama seperti di docs/FRONTEND.md.
 */

use App\Http\Controllers\PanelAdminController;
use Illuminate\Support\Facades\Route;

$kategori = collect([
    ['slug' => 'akademik', 'nama' => 'Akademik'],
    ['slug' => 'fasilitas', 'nama' => 'Fasilitas'],
    ['slug' => 'hubungan-dosen-mahasiswa', 'nama' => 'Hubungan dosen-mahasiswa'],
    ['slug' => 'kesejahteraan-diri', 'nama' => 'Kesejahteraan diri'],
]);

Route::middleware('auth')->group(function () use ($kategori) {
    Route::get('/', fn () => view('beranda.index', [
        'aspirasi' => collect(),
        'kategori' => $kategori,
        'tab' => request()->query('tab', 'semua'),
        'kategoriAktif' => request()->query('kategori'),
    ]))->name('beranda');

    Route::post('/aspirasi/{uuid}/buka', fn () => back()->with('galat', 'Fitur buka aspirasi belum tersedia.'))->name('aspirasi.buka');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->controller(PanelAdminController::class)->group(function () {
    Route::get('/', 'ringkasan')->name('ringkasan');
    Route::get('/aspirasi', 'aspirasi')->name('aspirasi');
    Route::get('/moderasi', 'moderasi')->name('moderasi');
    Route::get('/pengguna', 'pengguna')->name('pengguna');
    Route::get('/pengaturan', 'pengaturan')->name('pengaturan');
});
