<?php

use Illuminate\Support\Facades\Route;

// Mode pratinjau memakai beranda sendiri; rute sambutan hanya cadangan.
if (! filter_var(env('SANDIKA_PRATINJAU', false), FILTER_VALIDATE_BOOL)) {
    Route::get('/', function () {
        return view('welcome');
    });
}

require __DIR__.'/modul/tampilan.php';
