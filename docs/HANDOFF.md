# Ringkasan Teknis & Handoff SANDIKA

## Tech Stack & Versi
- **Bahasa & Runtime:** PHP 8.5.4 (syarat `^8.3`, ekstensi OpenSSL, GD, `pdo_mysql`), Node.js v24.19.0, JavaScript vanilla
- **Framework & Library:** Laravel Framework 13.46.0, Blade, Tailwind CSS v4 (`@tailwindcss/vite` `^4.0.0`, `tailwindcss` `^4.0.0`), Vite 8.4.2 (`laravel-vite-plugin` `^3.1`), PHPUnit `^12.5.12`, Laravel Pint 1.32.3
- **Database:** MySQL (`DB_CONNECTION=mysql` di `.env.example`, `sandika`); suite pengujian `phpunit.xml` memakai `sqlite` `:memory:`

## Struktur File Saat Ini
- **Layanan Inti & Model:**
  - `app/Services/Kripto.php`: Enkripsi/dekripsi `camellia-256-ctr` + HMAC-SHA256 dan pembungkusan kunci per pesan (`bungkus`/`bukaBungkus`)
  - `app/Services/Alias.php`: Derivasi nama samaran & `owner_tag` 32 byte via HKDF/HMAC (32 hewan unik)
  - `app/Services/Moderasi.php` & `app/Services/HasilModerasi.php`: Deteksi identitas (email, telepon, NIM/NIDN, sapaan+nama) + filter kata terlarang (`tahan`/`sensor`)
  - `app/Services/Citra.php`: Muat JPEG/PNG, rotasi EXIF, resize maks 512px (hapus metadata), pikselasi blok `sensor()`, konversi bidang RGB (`keBidang`/`dariBidang`)
  - `app/Services/AspirasiService.php` & `app/Services/AspirasiGagal.php`: Orkestrasi kirim aspirasi (rate limit 5/jam, moderasi, sensor/enkripsi foto ke `storage/app/private/citra/*.bin`, transaksi DB)
  - `app/Models/User.php`: Model pengguna (`nomor_induk`, `peran`, `alias_versi`, `aktif`), helper penyamaran nomor induk & email
- **Controller, Middleware, Support, Provider:**
  - `app/Http/Controllers/AuthController.php`, `AkunController.php`, `AspirasiController.php`
  - `app/Http/Middleware/HanyaAdmin.php`, `PastikanAktif.php`
  - `app/Support/PesanValidasi.php`, `app/Mail/KodeSandi.php`, `app/Providers/AppServiceProvider.php`
- **Routing & Konfigurasi:**
  - `routes/web.php`, `routes/modul/auth.php`, `routes/modul/aspirasi.php`, `routes/modul/sementara.php`, `routes/modul/tampilan.php`
  - `config/app.php` (`pratinjau`), `config/camellia.php` (`key`)
- **Database & Test:**
  - `database/migrations/2026_12_14_000001..000007`, `database/seeders/`, `database/sandika.sql`
  - `tests/Unit/` (`AliasTest`, `KriptoTest`, `ModerasiTest`), `tests/Feature/` (`AuthTest` untracked, `ExampleTest`, `TulisAspirasiTest`)
- **Frontend & Dokumentasi:**
  - `resources/views/` (`layouts/`, `components/`, `auth/`, `beranda/`, `tulis/`, `akun/`, `admin/`, `emails/`), `resources/css/app.css`, `resources/js/app.js`, `resources/js/sandika.js`
  - `README.md`, `AGENTS.md`, `docs/PLAN.md`, `docs/DESIGN.md`, `docs/FRONTEND.md`, `docs/PANDUAN_GITHUB.md`, `docs/KEKURANGAN.md`

## Progres dan Keputusan Teknis
- **Sudah selesai:** Autentikasi lengkap (daftar mahasiswa/dosen, masuk NIM/NIDN/email + timing-safe + rate limit, lupa sandi kode 6 digit via email, keluar), manajemen akun (rotasi `alias_versi`, ubah sandi), middleware `HanyaAdmin` & `PastikanAktif`, kirim aspirasi terenkripsi + moderasi teks + sensor/enkripsi foto, seluruh tampilan Blade + Tailwind v4 + JS vanilla + mode pratinjau (`SANDIKA_PRATINJAU=true`).
- **Skema & Arsitektur:**
  - Tabel inti: `users`, `password_reset_tokens`, `categories`, `aspirations` (tanpa `user_id`; pakai `uuid` `BINARY(16)`, `alias`, `owner_tag` `BINARY(32)`, `ciphertext` `MEDIUMBLOB`, `iv`, `mac`, `status`, `moderation_status`, `is_view_once`, `is_opened`), `message_keys` (`wrapped_key`, `iv_wrap`, `mac_wrap`), `aspiration_images`, `forbidden_words`, `submission_log`, `integrity_checks`.
  - Aturan keras: plaintext aspirasi & kunci mentah dilarang ditulis ke DB/publik/log; tidak memakai `env()` di luar `config/` (`config('app.pratinjau')`, `config('camellia.key')`); tanpa paket Composer/npm baru; ikuti kontrak data `docs/FRONTEND.md`.
- **Belum dikerjakan (daftar di `docs/KEKURANGAN.md`):** Feed beranda asli & penyaji foto `.bin` -> PNG (`Cache-Control: no-store`), `aspirasi.buka` (sekali lihat), laporan (`/report`), seluruh handler admin asli (ganti status aspirasi, moderasi lolos/hapus, kelola pengguna, kata terlarang, cek integritas, data contoh, ringkasan), serta metrik PCD di `Citra.php` + endpoint Lab Camellia.
- **Status Git:** Branch `fitur/tulis-aspirasi`; perubahan penataan proyek & `tests/Feature/AuthTest.php` belum di-commit.

## Bug atau Masalah Terakhir
- **Sudah diperbaiki:** Ketidakcocokan kunci data pada `kartu-aspirasi.blade.php` vs `beranda/index.blade.php` (pesan sekali lihat yang dibuka via `session('sekali_lihat')` gagal menampilkan isi), duplikat `'Jalak'` di `Alias::HEWAN`, error Pint di `Alias.php`, pemanggilan `env()` di `routes/web.php` & `tampilan.php`, dan `slug` yang hilang di `$kategori` pada `sementara.php`.
- **Masalah lingkungan tersisa:**
  - `php artisan test` untuk `AuthTest` dan `TulisAspirasiTest` (34 test) gagal di lingkungan ini dengan `could not find driver (Connection: sqlite, Database: :memory:)` karena ekstensi `pdo_sqlite` tidak terpasang di PHP CLI (hanya `pdo_mysql`), dan daemon MySQL lokal tidak berjalan (`Connection refused`).
  - Lulus saat ini: `./vendor/bin/pint --test`, `php artisan test --testsuite=Unit` (24 test), `php artisan test tests/Feature/ExampleTest.php` (1 test), dan `npm run build`.

## Kode Final Terakhir
File kode terakhir yang diperbaiki (`resources/views/components/kartu-aspirasi.blade.php`):

```blade
@props(['a', 'terbuka' => false])

@php
    $nama = data_get($a, 'alias', data_get($a, 'nama', ''));
    $kategori = data_get($a, 'kategori.nama', data_get($a, 'kategori'));
    $waktu = data_get($a, 'waktu');
    $isi = data_get($a, 'isi');
    $foto = data_get($a, 'foto_url', data_get($a, 'foto'));
    $status = data_get($a, 'status');
    $sekali = (bool) data_get($a, 'sekali_lihat', false);
    $dibuka = (bool) data_get($a, 'sudah_dibuka', data_get($a, 'dibuka', false));
    $diri = (bool) data_get($a, 'milik_saya', data_get($a, 'diri', false));
    $uuid = data_get($a, 'uuid', data_get($a, 'id'));
@endphp

<article {{ $attributes->class(['kartu', 'space-y-4', 'p-4 sm:p-6']) }}>
    <header class="flex items-start gap-3">
        <x-avatar :nama="$nama" :diri="$diri" />

        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-bold text-tinta">{{ $nama }}</p>
            <p class="text-sm text-redup">{{ $kategori }} · {{ $waktu }}</p>
        </div>

        @if ($status && ! $sekali)
            <x-lencana :status="$status" />
        @endif
    </header>

    @if (! $sekali)
        <p class="text-base leading-relaxed text-tinta">{{ $isi }}</p>

        @if ($foto)
            <img src="{{ $foto }}" alt="Foto aspirasi" loading="lazy"
                 class="aspect-[8/5] w-full rounded-xl object-cover">
        @endif
    @elseif ($diri)
        <div class="rounded-[10px] bg-ungu-muda px-4 py-3">
            <p class="text-sm font-semibold text-ungu-tua">
                Pesan sekali lihatmu · {{ $dibuka ? 'sudah dibuka' : 'belum dibuka' }}
            </p>
        </div>
    @elseif ($terbuka)
        <p class="text-base leading-relaxed text-tinta">{{ $isi }}</p>
        <p class="text-[13px] text-redup">Pesan ini sudah dihapus dan tidak bisa dibuka lagi.</p>
    @elseif (! $dibuka)
        <div class="menu-aktif flex items-center gap-3 rounded-[10px] px-4 py-3">
            <x-ikon nama="kunci" class="h-5 w-5 text-ungu-tua" />
            <p class="flex-1 text-base font-bold text-ungu-tua">Pesan sekali lihat</p>
            @if ($uuid)
                <form action="{{ route('aspirasi.buka', $uuid) }}" method="post">
                    @csrf
                    <button type="submit" class="tombol-utama tombol-kecil min-h-11 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Buka</button>
                </form>
            @endif
        </div>
    @else
        <div class="rounded-[10px] bg-ungu-muda px-4 py-3">
            <p class="text-sm font-semibold text-ungu-tua">Pesan sudah dibuka</p>
        </div>
    @endif
</article>
```
