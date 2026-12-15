<?php

use App\Http\Controllers\LabController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('api/lab')->name('api.lab.')->controller(LabController::class)->group(function () {
    Route::post('/teks', 'teks')->name('teks');
    Route::post('/citra', 'citra')->name('citra');
});
