# Frontend SANDIKA

Tampilan Blade + Tailwind CSS (lewat Vite) dari wireframe final tim UI. Semua halaman Mahasiswa/Dosen dan Admin sudah ada dan menyesuaikan HP maupun desktop.

---

## 1. Isi folder

```
public/
├── favicon.svg
└── images/
    ├── logo-sandika.svg          # logo gradien (latar terang)
    ├── logo-sandika-putih.svg    # logo putih (latar gelap)
    ├── logo-sandika-asli.png     # file asli dari tim UI
    └── contoh-foto.svg           # foto contoh untuk mode pratinjau
resources/
├── css/app.css                   # tema warna, huruf, dan class siap pakai
├── js/app.js                     # memuat sandika.js
├── js/sandika.js                 # interaksi kecil (lihat bagian 5)
└── views/
    ├── layouts/                  # kepala, auth, app (Mahasiswa/Dosen), admin
    ├── components/               # logo, ikon, isian, sandi, lencana, avatar, pesan, kartu-aspirasi
    ├── auth/                     # masuk, daftar, lupa, sandi-baru
    ├── beranda/index.blade.php
    ├── tulis/index.blade.php
    ├── akun/index.blade.php
    └── admin/                    # ringkasan, aspirasi, moderasi, pengguna, pengaturan
routes/modul/tampilan.php         # rute PRATINJAU dengan data contoh
```

---

## 2. Cara pasang

1. Salin folder `public/`, `resources/`, dan `routes/` ke proyek Laravel (timpa `resources/css/app.css` dan `resources/js/app.js`).
2. Pastikan Tailwind v4 terpasang. Laravel 12 sudah membawanya; cek `package.json` berisi `tailwindcss` dan `@tailwindcss/vite`. Kalau belum, minta PM menjalankan:
   ```bash
   npm install -D tailwindcss @tailwindcss/vite
   ```
   dan memastikan `vite.config.js` seperti ini:
   ```js
   import { defineConfig } from 'vite';
   import laravel from 'laravel-vite-plugin';
   import tailwindcss from '@tailwindcss/vite';

   export default defineConfig({
       plugins: [
           laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true }),
           tailwindcss(),
       ],
   });
   ```
3. Kalau `resources/js/bootstrap.js` tidak ada di proyek, hapus baris `import './bootstrap';` di `app.js`.
4. Nyalakan mode pratinjau:
   - `.env` → tambahkan `SANDIKA_PRATINJAU=true`
   - `routes/web.php` → tambahkan di **baris paling bawah** (minta PM):
     ```php
     require __DIR__.'/modul/tampilan.php';
     ```
5. Jalankan:
   ```bash
   npm install
   npm run dev
   php artisan serve
   ```

Huruf (Space Grotesk, Manrope, JetBrains Mono) diambil dari `fonts.bunny.net`. Tanpa internet, tampilan tetap jalan dengan huruf cadangan.

---

## 3. Halaman (mode pratinjau)

| Halaman | URL | Nama rute |
|---|---|---|
| Masuk | `/masuk` | `login` |
| Daftar | `/daftar` | `daftar` |
| Lupa kata sandi | `/lupa-sandi` | `lupa` |
| Kata sandi baru | `/lupa-sandi/baru` | `sandi.baru` |
| Beranda | `/` (`?tab=saya`, `?kategori=fasilitas`) | `beranda` |
| Tulis aspirasi | `/tulis` | `tulis` |
| Akun | `/akun` | `akun` |
| Admin: Ringkasan | `/admin` | `admin.ringkasan` |
| Admin: Aspirasi | `/admin/aspirasi` | `admin.aspirasi` |
| Admin: Moderasi | `/admin/moderasi` | `admin.moderasi` |
| Admin: Pengguna | `/admin/pengguna` | `admin.pengguna` |
| Admin: Pengaturan | `/admin/pengaturan` | `admin.pengaturan` |

Di mode pratinjau, isi apa saja di form Masuk. Kalau isinya mengandung kata `admin`, kamu masuk ke panel admin. Form lain tidak menyimpan apa pun.

---

## 4. Kontrak untuk backend

Backend cukup membuat rute dengan **nama yang sama** dan mengirim **variabel yang sama** ke view. Setelah itu set `SANDIKA_PRATINJAU=false`.

### 4.1 Rute form (POST/PUT/PATCH/DELETE)

| Nama rute | Metode dan URL | Field yang dikirim |
|---|---|---|
| `masuk.proses` | POST `/masuk` | `identitas`, `password` |
| `daftar.proses` | POST `/daftar` | `peran` (mahasiswa/dosen), `nomor_induk`, `email`, `password`, `password_confirmation`, `setuju` |
| `lupa.kirim` | POST `/lupa-sandi` | `identitas` |
| `sandi.simpan` | POST `/lupa-sandi/baru` | `identitas`, `kode`, `password`, `password_confirmation` |
| `logout` | POST `/keluar` | — |
| `aspirasi.simpan` | POST `/tulis` (multipart) | `kategori` (slug), `isi`, `foto` (opsional), `sensor` (1/kosong), `sensor_x`, `sensor_y`, `sensor_w`, `sensor_h`, `sekali_lihat` (1/kosong) |
| `aspirasi.buka` | POST `/aspirasi/{uuid}/buka` | — |
| `akun.alias` | POST `/akun/alias` | — |
| `akun.sandi` | PUT `/akun/sandi` | `sandi_lama`, `password`, `password_confirmation` |
| `admin.aspirasi.status` | PATCH `/admin/aspirasi/{uuid}/status` | `status` (diterima/diproses/selesai) |
| `admin.moderasi.loloskan` | POST `/admin/moderasi/{id}/loloskan` | — |
| `admin.moderasi.hapus` | DELETE `/admin/moderasi/{id}` | — |
| `admin.pengguna.reset` | POST `/admin/pengguna/{id}/reset-sandi` | — |
| `admin.pengguna.aktif` | PATCH `/admin/pengguna/{id}/aktif` | — (balik aktif/nonaktif) |
| `admin.kata.simpan` | POST `/admin/kata` | `kata`, `tindakan` (tahan/sensor) |
| `admin.kata.hapus` | DELETE `/admin/kata/{id}` | — |
| `admin.integritas` | POST `/admin/integritas` | — |
| `admin.data-contoh` | POST `/admin/data-contoh` | — |

**Area sensor foto:** `sensor_x`, `sensor_y`, `sensor_w`, `sensor_h` bernilai **0–1, relatif terhadap lebar dan tinggi foto**. Contoh di backend:
`$x = (int) round($request->sensor_x * $lebarFoto);`. Kosong berarti tanpa sensor.

### 4.2 Variabel bersama

| Variabel | Dipakai di | Isi |
|---|---|---|
| `$saya` | layout `app`, Tulis, Akun | objek: `alias`, `peran` (mahasiswa/dosen), `nomor_induk` (sudah disamarkan, mis. `3060****127`), `email` (disamarkan) |
| `$admin` | layout `admin` | email admin (string) |
| `$jumlahModerasi` | layout `admin` | angka antrean moderasi (badge menu) |

Cara paling mudah: `View::composer('layouts.app', ...)` dan `View::composer('layouts.admin', ...)` di `AppServiceProvider`.

### 4.3 Variabel per halaman

**beranda.index**
- `$aspirasi`: daftar objek: `uuid`, `alias`, `kategori` (nama), `waktu` (teks, mis. `40 mnt`), `status`, `isi` (null untuk sekali lihat), `foto_url` (null jika tanpa foto), `sekali_lihat`, `sudah_dibuka`, `milik_saya`. Boleh Paginator (tombol "Muat lebih banyak" muncul sendiri).
- `$kategori`: daftar objek `slug`, `nama`
- `$tab`: `semua` / `saya`; `$kategoriAktif`: slug atau null
- Setelah `aspirasi.buka`, redirect ke beranda dengan `->with('sekali_lihat', ['uuid' => ..., 'isi' => ...])`

**tulis.index**: `$kategori` · **akun.index**: cukup `$saya`

**auth.sandi-baru**: `$emailSamar` (mis. `r***@mhs.kampus.ac.id`), `$identitas`

**admin.ringkasan**
- `$statistik`: `masuk_hari_ini`, `belum_ditangani`, `diproses`, `selesai`
- `$perKategori`: daftar `nama`, `jumlah`
- `$perluDitinjau`: daftar `alasan`, `isi`
- `$tanggal` (opsional, kalau kosong dibuat otomatis)

**admin.aspirasi**: `$aspirasi` (`uuid`, `alias`, `kategori`, `isi`, `sekali_lihat`, `waktu`, `status`), `$hitung` (`semua`, `diterima`, `diproses`, `selesai`), `$status`, `$cari`

**admin.moderasi**: `$antrean` (`id`, `alasan`, `waktu`, `isi`, `alias`, `kategori`)

**admin.pengguna**: `$daftarPengguna` (`id`, `nomor_induk`, `peran`, `jumlah_aspirasi`, `aktif`), `$hitung` (`semua`, `mahasiswa`, `dosen`), `$peran`, `$cari`

**admin.pengaturan**: `$kataTerlarang` (`id`, `kata`, `tindakan`), `$keamanan` (`enkripsi`, `integritas`, `kunci`, `pemeriksaan_terakhir`, `data_tersimpan`, `utuh`)

### 4.4 Pesan dan galat

- Berhasil: `return back()->with('status', 'Aspirasi terkirim.');`
- Gagal umum: `->with('galat', 'Kode salah.')`
- Galat per kolom: validasi Laravel biasa (`$request->validate([...])`). Nama kolom sama dengan tabel 4.1, jadi pesannya muncul sendiri di bawah kolom.

---

## 5. Interaksi (resources/js/sandika.js)

| Fitur | Halaman |
|---|---|
| Lihat/sembunyikan kata sandi | semua form sandi |
| Label NIM/NIDN dan contoh email ikut pilihan peran | Daftar |
| Ukuran kekuatan kata sandi | Daftar |
| Penghitung huruf 0/1000 | Tulis |
| Pratinjau foto + kotak sensor wajah yang bisa digeser dan diubah ukurannya (tarik sudut kanan bawah) | Tulis |
| Status langsung tersimpan saat dipilih | Admin: Aspirasi |
| Pesan berhasil hilang sendiri setelah 5 detik | semua |

Pratinjau sensor di browser hanya tampilan. Sensor yang tersimpan tetap dikerjakan server dengan modul Citra.

---

## 6. Class siap pakai (resources/css/app.css)

| Class | Untuk |
|---|---|
| `tombol tombol-utama` | tombol ungu–toska |
| `tombol tombol-gelap` | tombol gelap (Loloskan, Periksa integritas) |
| `tombol tombol-garis` / `tombol-garis-merah` | tombol bergaris |
| `isian`, `label`, `galat` | kolom isian |
| `kartu`, `kartu-stat` | kartu putih / kartu statistik |
| `chip`, `chip-aktif` | pilihan kategori |
| `segmen`, `segmen-item`, `segmen-aktif` | Semua / Milik saya |
| `lencana lencana-diterima` (`-diproses`, `-selesai`, `-netral`) | status |
| `saklar-input` + `saklar` | tombol on/off |
| `latar-halaman`, `latar-gelap` | latar gradien |

Warna tema bisa dipakai langsung: `text-tinta`, `text-redup`, `bg-ungu`, `text-ungu-tua`, `bg-mint`, `text-merah`, dan seterusnya.
