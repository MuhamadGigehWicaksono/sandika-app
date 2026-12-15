<?php

use App\Http\Controllers\AspirasiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [AspirasiController::class, 'beranda'])->name('beranda');
    Route::get('/tulis', [AspirasiController::class, 'tulis'])->name('tulis');
    Route::post('/tulis', [AspirasiController::class, 'simpan'])->name('aspirasi.simpan');
    Route::get('/aspirasi/{uuid}/foto', [AspirasiController::class, 'foto'])->name('aspirasi.foto');
    Route::post('/aspirasi/{uuid}/buka', [AspirasiController::class, 'buka'])->name('aspirasi.buka');
    Route::post('/aspirasi/{uuid}/laporkan', [AspirasiController::class, 'laporkan'])->name('aspirasi.laporkan');
    Route::post('/api/aspirations/{uuid}/report', [AspirasiController::class, 'laporkan'])->name('api.aspirasi.report');
});
