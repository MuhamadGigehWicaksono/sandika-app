<?php

// Mode pratinjau (SANDIKA_PRATINJAU=true) memakai data contoh milik FE.
// Mode normal memakai rute asli: autentikasi + rute sementara sampai fitur lain selesai.
require __DIR__.'/modul/tampilan.php';

if (! filter_var(env('SANDIKA_PRATINJAU', false), FILTER_VALIDATE_BOOL)) {
    require __DIR__.'/modul/auth.php';
    require __DIR__.'/modul/aspirasi.php';
    require __DIR__.'/modul/sementara.php';
}
