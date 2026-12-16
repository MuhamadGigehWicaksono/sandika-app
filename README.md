# SANDIKA

**SANDIKA** (Saluran Aspirasi Nirnama Digital Kampus) adalah platform penyampaian aspirasi anonim untuk mahasiswa dan dosen dengan enkripsi isi serta foto bukti menggunakan algoritma **Camellia-256-CTR** dan autentikasi **HMAC-SHA256**.

## Teknologi

- **Backend:** Laravel 13 (PHP 8.3+), ekstensi OpenSSL & GD, MySQL / MariaDB
- **Frontend:** Laravel Blade, Tailwind CSS v4 (Vite), JavaScript vanilla
- **Pengujian & Gaya Kode:** PHPUnit, Laravel Pint

## Struktur Proyek

```text
app/
├── Http/Controllers/   # AuthController, AkunController, AspirasiController, PanelAdminController, LabController
├── Http/Middleware/    # HanyaAdmin, PastikanAktif
├── Mail/               # KodeSandi (reset kata sandi)
├── Models/             # User (alias & penanda pemilik via HKDF/HMAC)
├── Providers/          # Binding Kripto & Alias, View Composer
├── Services/           # Kripto, Alias, Moderasi, Citra, AspirasiService, SekaliLihatService, AdminKeamananService
└── Support/            # PesanValidasi
database/
├── migrations/         # Skema tabel aplikasi
├── seeders/            # CategorySeeder, ForbiddenWordSeeder, akun demo lokal
└── sandika.sql         # Acuan skema SQL (jangan diimpor jika memakai migrasi)
docs/
├── PLAN.md             # Rancangan perangkat lunak & desain kripto/PCD
├── DESIGN.md           # Acuan visual UI/UX
├── FRONTEND.md         # Kontrak data, nama rute, dan komponen frontend
├── PANDUAN_GITHUB.md   # Alur kerja Git & panduan menjalankan proyek tim
├── aset/               # Aset desain mentah
└── layar/              # Referensi tangkapan layar (*.webp)
routes/
├── web.php             # Pemilih mode pratinjau (config('app.pratinjau')) vs rute asli
└── modul/              # auth.php, aspirasi.php, lab.php, admin.php, tampilan.php
```

## Menjalankan Secara Lokal

1. Pasang dependensi:
   ```bash
   composer install
   npm install
   ```
2. Salin konfigurasi lingkungan dan buat kunci aplikasi serta kunci Camellia (32 byte base64):
   ```bash
   # Duplikat file .env.example sebagai .env atau gunakan perintah
   copy .env.example .env    # Untuk Windows
   cp .env.example .env      # Untuk Linux / MacOs
   
   php artisan key:generate
   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
   ```
   Masukkan hasil kunci tersebut ke `CAMELLIA_KEY=` pada `.env`.
3. Siapkan database kosong bernama `sandika` di MySQL, lalu jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```
4. Bangun aset frontend dan jalankan server:
   ```bash
   npm run build
   php artisan serve
   ```
   Untuk pengembangan frontend berkelanjutan, gunakan `npm run dev` di terminal terpisah.

### Akun Demo (Lingkungan `local` / `testing`)

| Peran | Identitas (NIM/NIDN atau Email) | Kata Sandi |
|---|---|---|
| Admin | `admin@sandika.test` | `admin12345` |
| Mahasiswa | `30602300127` / `rina@mhs.kampus.ac.id` | `password123` |
| Dosen | `0612038401` / `budi@kampus.ac.id` | `password123` |

### Mode Pratinjau UI

Set `SANDIKA_PRATINJAU=true` di `.env` untuk meninjau seluruh halaman dengan data contoh dari [routes/modul/tampilan.php](routes/modul/tampilan.php) tanpa koneksi database.

## Pengujian & Pemeriksaan Kode

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

> Catatan: Suite pengujian fitur memakai database SQLite `:memory:` sesuai `phpunit.xml` dan membutuhkan ekstensi PHP `pdo_sqlite`.
