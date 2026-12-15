# Panduan Agen & Proyek SANDIKA

## Acuan Utama
- Rancangan sistem, skema kripto, dan pengolahan citra: `docs/PLAN.md`
- Acuan visual antarmuka: `docs/DESIGN.md` dan layar referensi di `docs/layar/*.webp`
- Kontrak data view & daftar nama rute: `docs/FRONTEND.md`
- Alur kerja Git tim: `docs/PANDUAN_GITHUB.md`

## Teknologi & Konvensi
- **Stack:** Laravel 13 (PHP 8.3+), Blade, Tailwind CSS v4 (Vite), JavaScript vanilla. Jangan menambah paket Composer/npm baru tanpa kebutuhan mendesak.
- **Kriptografi:** `App\Services\Kripto` (Camellia-256-CTR + HMAC-SHA256) dan `App\Services\Alias` (HKDF/HMAC). Jangan menulis plaintext aspirasi atau kunci mentah ke database, berkas publik, maupun log.
- **Routing:** `routes/web.php` memuat `routes/modul/tampilan.php` saat `config('app.pratinjau')` bernilai `true`; selain itu memuat `auth.php`, `aspirasi.php`, dan `sementara.php`. Jangan memanggil `env()` langsung di luar folder `config/`.
- **Gaya kode:** Ikuti standar Laravel Pint (`./vendor/bin/pint --test`).

## Verifikasi Sebelum Selesai
- Jalankan `./vendor/bin/pint --test`
- Jalankan `php artisan test` (atau minimal `--testsuite=Unit` bila lingkungan tidak memiliki `pdo_sqlite`)
- Jalankan `npm run build` jika ada perubahan pada `resources/css`, `resources/js`, atau `resources/views`
