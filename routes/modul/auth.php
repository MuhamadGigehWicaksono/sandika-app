<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('masuk.proses');

    Route::get('/daftar', [AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar'])->name('daftar.proses');

    Route::get('/lupa-sandi', [AuthController::class, 'formLupa'])->name('lupa');
    Route::post('/lupa-sandi', [AuthController::class, 'kirimKode'])->name('lupa.kirim');
    Route::get('/lupa-sandi/baru', [AuthController::class, 'formSandiBaru'])->name('sandi.baru');
    Route::post('/lupa-sandi/baru', [AuthController::class, 'simpanSandiBaru'])->name('sandi.simpan');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('logout');

    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::post('/akun/alias', [AkunController::class, 'gantiAlias'])->name('akun.alias');
    Route::put('/akun/sandi', [AkunController::class, 'gantiSandi'])->name('akun.sandi');
});
