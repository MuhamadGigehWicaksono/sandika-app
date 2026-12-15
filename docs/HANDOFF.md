# Ringkasan Teknis & Handoff SANDIKA

## Tech Stack & Versi
- **Bahasa & Runtime:** PHP 8.5.4 (syarat `^8.3`, ekstensi OpenSSL, GD, EXIF, `pdo_mysql`, `pdo_sqlite`), Node.js v24.19.0, JavaScript vanilla
- **Framework & Library:** Laravel Framework 13.46.0, Blade, Tailwind CSS v4 (`@tailwindcss/vite` `^4.0.0`, `tailwindcss` `^4.0.0`), Vite 8.4.2 (`laravel-vite-plugin` `^3.1`), PHPUnit `^12.5.12`, Laravel Pint 1.32.3
- **Database:** MySQL (`DB_CONNECTION=mysql` di `.env.example`, `sandika`); suite pengujian `phpunit.xml` memakai `sqlite` `:memory:`

## Struktur File Saat Ini
- **Layanan Inti & Model:**
  - `app/Services/Kripto.php`: Enkripsi/dekripsi `camellia-256-ctr` + HMAC-SHA256 dan pembungkusan kunci per pesan (`bungkus`/`bukaBungkus`)
  - `app/Services/Alias.php`: Derivasi nama samaran & `owner_tag` 32 byte via HKDF/HMAC (32 hewan unik)
  - `app/Services/Moderasi.php` & `app/Services/HasilModerasi.php`: Deteksi identitas (email, telepon, NIM/NIDN, sapaan+nama) + filter kata terlarang (`tahan`/`sensor`)
  - `app/Services/Citra.php`: Muat JPEG/PNG, rotasi EXIF, resize maks 512px (hapus metadata), pikselasi blok `sensor()`, konversi bidang RGB (`keBidang`/`dariBidang`), serta metrik analisis citra (`histogram`, `histogramRgb`, `entropi`, `korelasi`, `mse`, `psnr`, `npcrUaci`)
  - `app/Services/AspirasiService.php` & `app/Services/AspirasiGagal.php`: Orkestrasi kirim aspirasi (rate limit 5/jam, moderasi, sensor/enkripsi foto ke `storage/app/private/citra/*.bin`, transaksi DB), feed beranda, penyaji foto terdekripsi PNG, dan pelaporan aspirasi (`laporkan`)
  - `app/Services/SekaliLihatService.php`: Pembukaan pesan sekali lihat dalam transaksi `lockForUpdate()`, dekripsi teks & foto, lalu hapus permanen kunci, ciphertext, dan berkas `.bin`
  - `app/Services/AdminKeamananService.php`: Verifikasi integritas MAC seluruh data (`periksaIntegritas`) dan pemulihan data contoh terenkripsi (`kembalikanDataContoh`)
  - `app/Models/User.php`: Model pengguna (`nomor_induk`, `peran`, `alias_versi`, `aktif`), helper penyamaran nomor induk & email
- **Controller, Middleware, Support, Provider:**
  - `app/Http/Controllers/AuthController.php`, `AkunController.php`, `AspirasiController.php`, `PanelAdminController.php`, `LabController.php`
  - `app/Http/Middleware/HanyaAdmin.php`, `PastikanAktif.php`
  - `app/Support/PesanValidasi.php`, `app/Mail/KodeSandi.php`, `app/Providers/AppServiceProvider.php`
- **Routing & Konfigurasi:**
  - `routes/web.php`, `routes/modul/auth.php`, `routes/modul/aspirasi.php`, `routes/modul/lab.php`, `routes/modul/admin.php`, `routes/modul/tampilan.php`
  - `config/app.php` (`pratinjau`), `config/camellia.php` (`key`)
- **Database & Test:**
  - `database/migrations/2026_12_14_000001..000008` (termasuk `reports`), `database/seeders/`, `database/sandika.sql`
  - `tests/Unit/` (`AliasTest`, `CitraTest`, `KriptoTest`, `ModerasiTest`)
  - `tests/Feature/` (`AksiAdminTest`, `AuthTest`, `BerandaDanSekaliLihatTest`, `ExampleTest`, `LabCamelliaTest`, `NavigasiAdminTest`, `TulisAspirasiTest`)
- **Frontend & Dokumentasi:**
  - `resources/views/` (`layouts/`, `components/`, `auth/`, `beranda/`, `tulis/`, `akun/`, `admin/`, `emails/`), `resources/css/app.css`, `resources/js/app.js`, `resources/js/sandika.js`
  - `README.md`, `AGENTS.md`, `docs/PLAN.md`, `docs/DESIGN.md`, `docs/FRONTEND.md`, `docs/PANDUAN_GITHUB.md`, `docs/HANDOFF.md`

## Progres dan Keputusan Teknis
- **Sudah selesai:**
  - Autentikasi lengkap (daftar mahasiswa/dosen, masuk NIM/NIDN/email + timing-safe + rate limit, lupa sandi kode 6 digit via `KodeSandi`, keluar), manajemen akun (rotasi `alias_versi`, ubah sandi), middleware `HanyaAdmin` & `PastikanAktif`.
  - Kirim aspirasi terenkripsi + moderasi teks + sensor/enkripsi foto, feed beranda (`semua` & `saya`, filter kategori, paginasi), penyaji foto PNG (`Cache-Control: no-store, private`, `404` untuk sekali lihat), pembukaan pesan sekali lihat (`aspirasi.buka`), serta pelaporan aspirasi (`aspirasi.laporkan` & `POST /api/aspirations/{uuid}/report` ke tabel `reports` + antrean moderasi).
  - Seluruh panel admin pada `routes/modul/admin.php` & `PanelAdminController`: ringkasan statistik & per kategori, daftar & cari aspirasi + ubah status berurutan (HTTP `409` bila melompat + opsi tak valid dinonaktifkan di UI), moderasi (loloskan & hapus beserta foto `.bin` + laporan, badge `$jumlahModerasi`), kelola pengguna (reset sandi via `KodeSandi` ke email/log demo + toggle aktif/nonaktif), kelola kata terlarang (tambah & hapus), periksa integritas MAC (`integrity_checks`), dan pemulihan data contoh terenkripsi.
  - Metrik analisis citra di `Citra.php` (`histogram`, `histogramRgb`, `entropi`, `korelasi`, `mse`, `psnr`, `npcrUaci`) dan endpoint Lab Camellia (`POST /api/lab/teks` & `POST /api/lab/citra` dengan pembanding CTR vs ECB serta uji sensitivitas kunci 1 bit).
  - Seluruh tampilan Blade + Tailwind v4 + JS vanilla + mode pratinjau (`SANDIKA_PRATINJAU=true`).
- **Skema & Arsitektur:**
  - Tabel inti: `users`, `password_reset_tokens`, `categories`, `aspirations` (tanpa `user_id`; pakai `uuid` `BINARY(16)`, `alias`, `owner_tag` `BINARY(32)`, `ciphertext` `MEDIUMBLOB`, `iv`, `mac`, `status`, `moderation_status`, `is_view_once`, `is_opened`), `message_keys` (`wrapped_key`, `iv_wrap`, `mac_wrap`), `aspiration_images`, `forbidden_words`, `submission_log`, `integrity_checks`, `reports` (`aspiration_id`, `reporter_tag`, `reason`).
  - Aturan keras: plaintext aspirasi & kunci mentah dilarang ditulis ke DB/publik/log; tidak memakai `env()` di luar `config/` (`config('app.pratinjau')`, `config('camellia.key')`); tanpa paket Composer/npm baru; ikuti kontrak data `docs/FRONTEND.md`.

## Status Verifikasi & Lingkungan
- **Lulus saat ini:**
  - `./vendor/bin/pint --test` (passed)
  - `php artisan test` menggunakan SQLite `:memory:` (82 test, 449 assertion, semua lulus — mencakup batas unggah 8 MB dan pengecekan log bebas plaintext aspirasi)
  - `npm run build` (berhasil membangun aset Vite ke `public/build/`)
- **Catatan lingkungan:**
  - Server MySQL lokal (`127.0.0.1:3306`) tidak berjalan pada lingkungan ini, sehingga pengujian koneksi & performa langsung terhadap MySQL sungguhan belum dijalankan di sini dan perlu dijalankan setelah layanan MySQL dinyalakan (`php artisan migrate --seed`).
  - `routes/modul/sementara.php` dan `docs/KEKURANGAN.md` sudah dihapus karena seluruh modul admin dan kekurangan fitur telah selesai.
