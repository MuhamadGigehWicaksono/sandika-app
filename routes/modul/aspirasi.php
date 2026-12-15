<?php

use App\Http\Controllers\AspirasiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/tulis', [AspirasiController::class, 'tulis'])->name('tulis');
    Route::post('/tulis', [AspirasiController::class, 'simpan'])->name('aspirasi.simpan');
});
