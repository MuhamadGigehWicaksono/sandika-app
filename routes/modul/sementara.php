<?php

/*
 * RUTE SEMENTARA: supaya login punya tujuan. Hapus tiap rute di sini saat fitur aslinya
 * (aspirasi, admin) dibuat, dengan nama rute yang sama seperti di route.md.
 */

use Illuminate\Support\Facades\Route;

$kategori = collect([
    ['id' => 1, 'nama' => 'Fasilitas'],
    ['id' => 2, 'nama' => 'Akademik'],
    ['id' => 3, 'nama' => 'Hubungan dosen-mahasiswa'],
    ['id' => 4, 'nama' => 'Kesejahteraan diri'],
]);

Route::middleware('auth')->group(function () use ($kategori) {
    Route::get('/', fn () => view('beranda.index', [
        'aspirasi' => collect(),
        'kategori' => $kategori,
        'tab' => request()->query('tab', 'semua'),
        'kategoriAktif' => request()->query('kategori'),
    ]))->name('beranda');

    Route::get('/tulis', fn () => view('tulis.index', ['kategori' => $kategori]))->name('tulis');
    Route::post('/tulis', fn () => back()->with('galat', 'Fitur kirim aspirasi belum tersedia.'))->name('aspirasi.simpan');
    Route::post('/aspirasi/{uuid}/buka', fn () => back()->with('galat', 'Fitur buka aspirasi belum tersedia.'))->name('aspirasi.buka');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', fn () => view('admin.ringkasan', [
        'statistik' => ['masuk_hari_ini' => 0, 'belum_ditangani' => 0, 'diproses' => 0, 'selesai' => 0],
        'perKategori' => [],
        'perluDitinjau' => [],
        'tanggal' => now()->translatedFormat('l, j F Y'),
    ]))->name('admin.ringkasan');

    foreach (['aspirasi', 'moderasi', 'pengguna', 'pengaturan'] as $nama) {
        Route::redirect('/'.$nama, '/admin')->name('admin.'.$nama);
    }
});
