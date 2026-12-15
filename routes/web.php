<?php

// Mode pratinjau (SANDIKA_PRATINJAU=true) memakai data contoh milik FE.
// Mode normal memakai rute asli: autentikasi, aspirasi, dan admin.
if (config('app.pratinjau')) {
    require __DIR__.'/modul/tampilan.php';

    return;
}

require __DIR__.'/modul/auth.php';
require __DIR__.'/modul/aspirasi.php';
require __DIR__.'/modul/lab.php';
require __DIR__.'/modul/admin.php';
