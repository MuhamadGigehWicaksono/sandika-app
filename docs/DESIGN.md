# DESIGN.md — SANDIKA

Acuan visual untuk mengubah wireframe SANDIKA menjadi kode frontend (Laravel Blade + Tailwind CSS v4).

**Untuk agen AI:** baca file ini sampai habis sebelum menulis kode. Kalau gambar WebP dan file ini berbeda, **ikuti file ini** untuk warna, ukuran, dan teks. Ikuti WebP untuk susunan dan kesan visual. Kalau ada yang tidak tertulis di keduanya, tanyakan dulu, jangan menebak.

---

## 1. Prinsip

1. **Ringkas dan siap pakai.** Tidak ada paragraf penjelasan fitur di layar. Teks hanya judul, label, dan isi.
2. **Ungu ke toska.** Tombol utama, panel gelap, dan latar memakai gradien ungu → toska. Warna lain hanya untuk status.
3. **Anonim.** Pengguna selalu tampil dengan nama samaran (`Bangau-50`) dan avatar huruf. Tidak ada foto profil atau nama asli.

---

## 2. Teknologi

| Bagian | Pilihan |
|---|---|
| Kerangka | Laravel (Blade), file di `resources/views` |
| CSS | Tailwind CSS v4 lewat Vite (`@tailwindcss/vite`), tema di `resources/css/app.css` |
| JavaScript | Vanilla JS, tanpa library tambahan |
| Ikon | SVG garis buatan sendiri (gaya Lucide), komponen `<x-ikon>` |
| Huruf | `fonts.bunny.net` (lihat bagian 5) |

Jangan menambah paket npm/composer tanpa persetujuan PM.

---

## 3. Daftar layar dan file WebP

Semua referensi gambar tersimpan sebagai WebP lossless di `docs/layar/`. Desktop: lebar 1440 px (admin 1280 px). Mobile: lebar 585 px, yaitu 1,5× dari layar 390 px.

| No | Layar | Desktop | Mobile | Role |
|---|---|---|---|---|
| 1 | Masuk | `01-masuk-desktop.webp` | `02-masuk-mobile.webp` | Semua |
| 2 | Daftar | `03-daftar-desktop.webp` | `04-daftar-mobile.webp` | Mahasiswa/Dosen |
| 3 | Atur ulang kata sandi | `05-lupa-sandi-desktop.webp` | — (ikuti pola Masuk mobile) | Semua |
| 4 | Kata sandi baru | `06-sandi-baru-desktop.webp` | — (ikuti pola Masuk mobile) | Semua |
| 5 | Beranda | `07-beranda-desktop.webp` | `08-beranda-mobile.webp` | Mahasiswa/Dosen |
| 6 | Tulis aspirasi | `09-tulis-desktop.webp` | `10-tulis-mobile.webp` | Mahasiswa/Dosen |
| 7 | Akun | `11-akun-desktop.webp` | `12-akun-mobile.webp` | Mahasiswa/Dosen |
| 8 | Admin: Ringkasan | `13-admin-ringkasan-desktop.webp` | — (lihat 7.3) | Admin |
| 9 | Admin: Aspirasi | `14-admin-aspirasi-desktop.webp` | — | Admin |
| 10 | Admin: Moderasi | `15-admin-moderasi-desktop.webp` | — | Admin |
| 11 | Admin: Pengguna | `16-admin-pengguna-desktop.webp` | — | Admin |
| 12 | Admin: Pengaturan | `17-admin-pengaturan-desktop.webp` | — | Admin |

WebP mobile hanya memperlihatkan layar pertama. Bagian bawah halaman mengikuti urutan versi desktop.

Format acuan: WebP lossless, nama file `NN-nama-desktop.webp` atau `NN-nama-mobile.webp`, sesuai tabel di atas. Jangan menambah atau merujuk file PNG baru untuk layar.

---

## 4. Warna

### 4.1 Token (nama dipakai sebagai class Tailwind, mis. `text-tinta`, `bg-ungu`)

| Token | Hex | Dipakai untuk |
|---|---|---|
| `tinta` | `#201735` | Teks utama, judul |
| `redup` | `#574B6A` | Teks kedua, label tabel, waktu |
| `ungu` | `#6439B1` | Warna utama, ikon mata, cincin fokus |
| `ungu-tua` | `#4A2F96` | Tautan, teks menu aktif |
| `ungu-muda` | `#EDE5F8` | Latar lembut, lencana netral |
| `lavender` | `#F6F1FD` | Hover tombol bergaris |
| `toska` | `#0B6A6A` | Ujung gradien |
| `mint` | `#C9F4ED` | Latar terang sisi kanan |
| `malam` | `#1C1839` | Dasar panel gelap |
| `garis` | `#E7DFF2` | Garis kartu dan pemisah |
| `garis-input` | `#A79CBB` | Garis kolom isian dan tombol bergaris |
| `merah` | `#A12251` | Hapus, Nonaktifkan, galat |
| `merah-muda` | `#FBE6EE` | Latar pesan galat |
| `ikon-terang` | `#A7F0E0` | Ikon di menu admin |

### 4.2 Status aspirasi

| Status | Latar | Teks |
|---|---|---|
| Diterima | `#EDE5F8` | `#463B5F` |
| Diproses | `#FFE7BF` | `#5C3A00` |
| Selesai | `#DCEEE4` | `#143F30` |

Warna Diproses juga dipakai untuk alasan moderasi ("Kata ditandai: sialan") dan tindakan "Tahan". Warna Selesai juga dipakai untuk "Aktif" dan "Semua utuh".

### 4.3 Gradien

```css
/* Tombol utama (Masuk, Kirim, Simpan, Buka, Tambah) */
linear-gradient(90deg, #6639B9 0%, #5137A5 45%, #076968 100%);

/* Tombol gelap & chip aktif (Loloskan, Periksa integritas, kategori terpilih) */
linear-gradient(90deg, #32205A 0%, #2B2A5E 50%, #174E59 100%);

/* Menu aktif, avatar sendiri, strip "Pesan sekali lihat" */
linear-gradient(90deg, #EEDFFE 0%, #D7F6F1 100%);

/* Batang per kategori (admin) */
linear-gradient(90deg, #974DE1 0%, #5B4FBD 45%, #168981 100%);

/* Garis aksen di atas judul kartu auth (36 × 3 px) */
linear-gradient(90deg, #9C68DF 0%, #54889B 100%);
```

**Latar halaman** (semua halaman terang): dasar `#F4F1FB` + tiga sorot radial. Lavender `#DCC8FF` di kiri atas, mint `#BFF3E9` di kanan tengah, abu-ungu `#E1E2F3` di kanan bawah. Tetap diam saat halaman digulir.

**Panel gelap** (panel kiri auth, menu admin): dasar `#1C1839` + sorot ungu `rgba(98,74,200,.85)` di kanan atas, ungu tua `rgba(92,40,120,.9)` di kiri tengah, toska `rgba(12,112,112,.95)` di kanan bawah.

**Kartu promo** (Beranda kanan): dasar `#24183F` + sorot ungu di kanan atas dan toska di bawah.

---

## 5. Huruf

| Peran | Huruf | Cadangan |
|---|---|---|
| Judul (`font-judul`) | Space Grotesk 500/600/700 | Manrope, sans-serif |
| Isi (`font-sans`) | Manrope 400/500/600/700/800 | system-ui |
| Kode/mono (`font-mono`) | JetBrains Mono 400/500 | ui-monospace |

```html
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=jetbrains-mono:400,500|manrope:400,500,600,700,800|space-grotesk:500,600,700&display=swap">
```

### Skala

| Nama | Desktop | Mobile | Huruf / tebal | Contoh |
|---|---|---|---|---|
| Hero | 52–58 px, tinggi baris 1,08 | 26 px | Space Grotesk 700 | "Suarakan, tanpa menyebut nama." |
| Judul halaman (H1) | 44 px | 32 px | Space Grotesk 700 | Beranda, Masuk, Ringkasan |
| Judul auth kecil | 34 px | 28 px | Space Grotesk 700 | Atur ulang kata sandi |
| Judul kartu (H2) | 22 px | 22 px | Space Grotesk 500 | Per kategori, Keamanan |
| Judul bagian | 18 px | 18 px | Manrope 700 | Ubah kata sandi |
| Angka statistik | 40 px | 36 px | Space Grotesk 500 | 6, 4, 3 |
| Isi | 16 px, tinggi baris 1,6 | 16 px | Manrope 400 | Isi aspirasi |
| Tombol | 15 px | 15 px | Manrope 700 | Masuk, Kirim |
| Label | 14 px | 14 px | Manrope 600 | NIM/NIDN atau email |
| Kecil | 13 px | 13 px | Manrope 400 | "Terhapus setelah dibuka", 74/1000 |
| Alis (eyebrow) | 12 px, huruf besar, jarak huruf 0,28em | — | JetBrains Mono | RUANG ASPIRASI KAMPUS |
| Mono tabel | 13 px | 13 px | JetBrains Mono | 30602300127, sialan |

---

## 6. Ukuran, jarak, sudut, bayangan

| Hal | Nilai |
|---|---|
| Satuan jarak | kelipatan 4 px (4, 8, 12, 16, 20, 24, 32, 40) |
| Tinggi kolom isian | 48 px |
| Tinggi tombol | 44 px (kecil: 36 px) |
| Tinggi chip | 40 px (mobile 36 px) |
| Sudut kartu | 16 px |
| Sudut tombol, isian, chip | 10 px |
| Sudut segmen | luar 12 px, dalam 8 px |
| Lencana | penuh (pill), padding 4 × 12 px |
| Padding kartu | 20–28 px desktop, 16–20 px mobile |
| Jarak antar kartu feed | 20 px |
| Garis kartu | 1 px `#ECE5F6` |
| Latar kartu | `linear-gradient(135deg, #FFFFFF 0%, #FDFBFF 55%, #EFFCF8 100%)` |
| Bayangan kartu | `0 1px 2px rgba(32,23,53,.04), 0 10px 28px -16px rgba(80,48,152,.28)` |
| Kartu statistik admin | latar `linear-gradient(120deg, #F3EAFF 0%, #ECE7FB 50%, #DCF7EF 100%)` |

---

## 7. Tata letak

Batas layar: **HP < 640 px**, **tablet 640–1023 px**, **desktop ≥ 1024 px**.

### 7.1 Auth (Masuk, Daftar, Lupa, Sandi baru)

- **Desktop:**
  - Dua kolom: panel gelap 43% di kiri (setinggi layar, diam), kartu form di kanan, rata tengah.
  - Isi panel kiri: logo putih di atas, lalu alis "RUANG ASPIRASI KAMPUS", hero (patah baris setelah "tanpa"), subjudul 18 px, dan "© 2026 SANDIKA" di bawah.
  - Logo besar transparan (opasitas 13%) di kanan bawah panel.
- **Kartu form:**
  - Lebar maksimal 544 px, padding 40 px.
  - Garis aksen 36 × 3 px di atas judul.
- **Mobile:**
  - Panel gelap jadi pita di atas: logo, hero 26 px, subjudul 13 px. Alis, © dan logo besar disembunyikan.
  - Kartu form di bawahnya, padding 20 px.

### 7.2 Aplikasi Mahasiswa/Dosen

- **Header** (menempel di atas):
  - Latar putih 85% + blur. Tinggi 72 px desktop, 64 px mobile.
  - Garis bawah `#EFEAF7`. Lebar isi maksimal 1152 px.
- **Desktop:**
  - Logo gradien di kiri. Menu "Beranda · Tulis · Akun" dan avatar diri (40 px) di kanan.
  - Menu aktif memakai gradien menu aktif dengan teks `ungu-tua`.
- **Mobile:**
  - Header hanya logo dan avatar (36 px).
  - **Menu bawah** menempel di bawah, berisi 3 kolom (ikon + label 12 px). Yang aktif memakai gradien menu aktif.
  - Beri ruang bawah konten 112 px supaya tidak tertutup menu bawah.
- **Beranda desktop:** dua kolom, feed `1fr` dan kartu promo 296 px (menempel saat digulir), jarak 48 px. Di mobile kartu promo disembunyikan.
- **Tulis dan Akun:** satu kolom, lebar maksimal 800 px, rata tengah.

### 7.3 Panel admin

- **Desktop:**
  - Menu samping 232 px, panel gelap, setinggi layar dan diam.
  - Atas: logo putih 20 px + "Panel admin" (12 px, putih 75%).
  - Menu: 5 item, tinggi 44 px, ikon 18 px warna `ikon-terang`, jarak antar item 4 px.
  - Bawah: garis putih 25%, email admin 14 px, tombol "Keluar" bergaris putih 35% selebar menu.
  - Item aktif: `linear-gradient(90deg, rgba(124,96,224,.38), rgba(14,120,112,.55))`.
  - Badge Moderasi: lingkaran 22 px `#5B3FB3`, angka putih 12 px.
- **Konten:**
  - Padding 40 px.
  - Baris judul: H1 44 px dan elemen kanan (mis. tanggal). Di bawahnya garis `#E2D8F0` dan jarak 24 px.
- **Mobile** (tidak ada di wireframe):
  - Menu samping jadi pita gelap di atas, berisi logo + tombol Keluar kecil.
  - Menu admin jadi baris yang bisa digeser ke samping (tanpa scrollbar).
  - Tabel bisa digeser ke samping. Kartu statistik 2 kolom.

---

## 8. Komponen

| Komponen | Tampilan | Keadaan |
|---|---|---|
| **Tombol utama** | gradien tombol utama, teks putih 15/700, bayangan `0 6px 16px -8px rgba(81,55,165,.6)` | hover: lebih terang 8%; nonaktif: opasitas 60% |
| **Tombol gelap** | gradien tombol gelap, teks putih | hover: lebih terang 15% |
| **Tombol bergaris** | putih, garis `garis-input`, teks `tinta` | hover: latar `lavender` |
| **Tombol bergaris merah** | putih, garis `#DCC3CF`, teks `merah` | hover: latar `merah-muda` |
| **Tombol "Keluar" (Akun)** | bergaris, selebar kartu, teks `ungu-tua` | — |
| **Tautan** | `ungu-tua` 700 | hover: garis bawah |
| **Label** | 14/600 `#2E2834`, jarak 8 px ke kolom | — |
| **Kolom isian** | putih, garis `garis-input`, tinggi 48, teks 16, placeholder `#7D7390` | fokus: garis `ungu` + cincin `rgba(100,57,177,.18)` 3 px; galat: garis `merah` + teks galat 13/600 `merah` di bawah |
| **Kolom kata sandi** | kolom isian + tombol ikon mata (`ungu`) di kanan | klik mata → teks terlihat, ikon jadi mata dicoret |
| **Chip kategori** | putih, garis `garis-input`, 15/600 | aktif: gradien tombol gelap, teks putih, tanpa garis |
| **Segmen** | wadah `#EDE6F8` padding 4; item 15/600 | aktif: latar putih + bayangan kecil |
| **Lencana status** | pill 13/700, warna sesuai 4.2 | — |
| **Saklar** | 48 × 28, mati `#B3A9C6`, bulatan putih 20 px | nyala: gradien tombol utama, bulatan bergeser ke kanan dengan cincin `#0B7A76` |
| **Avatar** | lingkaran 44 px, huruf pertama nama samaran 15/800 | 3 warna bergantian: ungu (`#EFE2FC`/`#4A2F96`), hijau (`#DCEFE5`/`#1E5A44`), kuning (`#FFE7BE`/`#6B4A12`); avatar diri pakai gradien menu aktif |
| **Kartu** | lihat bagian 6 | — |
| **Pesan berhasil** | latar `#DCEEE4`, garis `#CFE9DC`, ikon centang, teks 15/600 `#143F30` | hilang sendiri setelah 5 detik |
| **Pesan galat** | latar `merah-muda`, garis `#F0C9D7`, ikon info, teks `merah` | — |
| **Batang kategori** | jalur 8 px `#ECE4F8`, isi gradien batang | lebar = jumlah / jumlah terbanyak |
| **Pilihan status (tabel admin)** | select bentuk pill 36 px, warna sesuai status, panah bawah | berubah warna dan langsung tersimpan saat dipilih |

---

## 9. Ikon

Garis 2 px, ujung bulat, kotak 24 × 24, tampil 20 px (menu admin 18 px, kecil 16 px).

| Nama | Dipakai di |
|---|---|
| `beranda`, `tulis`, `akun` | menu bawah HP |
| `ringkasan`, `aspirasi`, `moderasi`, `pengguna`, `pengaturan` | menu admin |
| `mata`, `mata-tutup` | kolom kata sandi |
| `kunci` | Pesan sekali lihat, Terenkripsi |
| `foto`, `silang` | Tambah foto, hapus foto |
| `cari`, `panah-bawah`, `centang`, `info` | kolom cari, select, pesan |

Logo: `aset/logo-sandika.svg` (gradien, untuk latar terang) dan `aset/logo-sandika-putih.svg` (latar gelap). Selalu diikuti teks "SANDIKA" (Space Grotesk 700, jarak huruf 0,02em), tinggi logo 1,6× ukuran teks.

---

## 10. Spesifikasi per layar

Teks di bawah ini harus dipakai **persis**.

### 10.1 Masuk — `01`, `02`
- Judul **"Masuk"**.
- Kolom "NIM/NIDN atau email" (placeholder "Masukkan NIM atau email").
- Kolom "Kata sandi" (placeholder "Masukkan kata sandi", ada ikon mata).
- Tautan **"Lupa kata sandi?"**, lalu tombol utama selebar kartu **"Masuk"**.
- Baris bawah: "Belum punya akun? **Daftar**".
- Tidak tergambar: galat di bawah kolom ("NIM atau kata sandi salah.") dan pesan berhasil di atas form (mis. setelah ganti sandi).

### 10.2 Daftar — `03`, `04`
- Judul **"Daftar"**, lalu segmen **Mahasiswa | Dosen** selebar kartu.
- Kolom "NIM" (placeholder `30602300127`). Kalau memilih Dosen: label jadi "NIDN", placeholder `0612038401`.
- Kolom "Email kampus" (placeholder `nama@mhs.kampus.ac.id`; Dosen: `nama@kampus.ac.id`).
- Kolom "Kata sandi" (placeholder "Minimal 8 karakter").
- **Ukuran kekuatan:** 4 batang 4 px dan teks di kanan: Lemah `#C2416B`, Cukup `#D98A1A`, Kuat `#3F8F6B`, Sangat kuat `#0B6A6A`.
- Kolom "Ulangi kata sandi" (placeholder "Ketik ulang kata sandi").
- Kotak centang "Saya setuju dengan pedoman komunitas".
- Tombol **"Buat akun"**. Baris bawah: "Sudah punya akun? **Masuk**".

### 10.3 Atur ulang kata sandi — `05`
- Judul **"Atur ulang kata sandi"** (34 px), subjudul "Kode verifikasi dikirim ke email kampusmu."
- Kolom "NIM/NIDN atau email", tombol **"Kirim kode"**, tautan **"Kembali ke Masuk"**.

### 10.4 Kata sandi baru — `06`
- Judul **"Kata sandi baru"**, subjudul "Masukkan kode yang dikirim ke r\*\*\*@mhs.kampus.ac.id."
- Kolom "Kode verifikasi" (placeholder `000000`, huruf mono, jarak huruf lebar, maksimal 6 angka).
- Kolom "Kata sandi baru" dan "Ulangi kata sandi baru", lalu tombol **"Simpan"**.
- Baris bawah: **"Kirim ulang kode"** di kiri dan **"Batal"** di kanan.

### 10.5 Beranda — `07`, `08`
- Baris atas: H1 **"Beranda"** di kiri, segmen **Semua | Milik saya** di kanan.
- Chip: **Semua · Fasilitas · Akademik · Hubungan dosen-mahasiswa · Kesejahteraan diri** (turun baris di HP).
- **Kartu aspirasi:**
  - Atas: avatar, nama samaran 16/700, baris "Kategori · waktu" 14 `redup`, dan lencana status di kanan.
  - Lalu isi 16 px, dan foto (rasio 8:5, sudut 12 px) kalau ada.
- **Kartu sekali lihat:**
  - Belum dibuka: strip gradien menu aktif berisi ikon kunci, "Pesan sekali lihat" 16/700 `ungu-tua`, dan tombol utama kecil **"Buka"** di kanan.
  - Baru dibuka: isi tampil sekali, lalu teks kecil "Pesan ini sudah dihapus dan tidak bisa dibuka lagi."
  - Sudah dibuka orang lain: kotak `ungu-muda` "Pesan sudah dibuka".
  - Milik sendiri: "Pesan sekali lihatmu · belum dibuka / sudah dibuka".
- **Kartu promo** (desktop): alis "RUANG KAMPUS", judul "Tulis dengan nama samaran." (30 px), teks "Tempat mahasiswa dan dosen menyampaikan aspirasi atau keluhan."
- Feed kosong: kartu "Belum ada aspirasi" + tombol **"Tulis aspirasi"**.

### 10.6 Tulis aspirasi — `09`, `10`
Satu kartu berisi berurutan:
1. Label "Kategori" + chip pilihan (satu wajib; pertama terpilih).
2. Label "Aspirasi" + area teks (tinggi ±150 px, maks 1000 huruf). Di bawahnya: "Tampil sebagai Bangau-50" di kiri, "74/1000" di kanan.
3. **Foto:**
   - Belum ada foto: tombol bergaris "Tambah foto" (ikon foto).
   - Sudah ada foto: pratinjau dengan tombol bulat gelap ✕ di kanan atas. Di bawahnya baris **"Sensor wajah"** dan saklar nyala.
   - Kotak putus-putus putih menandai area sensor. Isinya dipikselasi, bisa digeser, dan diubah ukurannya dari sudut kanan bawah. Teks kecil di bawah judul: "Geser kotak ke wajah".
4. Garis pemisah, lalu baris **"Sekali lihat"** (sub: "Terhapus setelah dibuka") dengan saklar mati.
5. Baris akhir: ikon kunci + "Terenkripsi" (13 px) di kiri, tombol utama **"Kirim"** (lebar ±170 px) di kanan.
- Tidak tergambar: galat foto ("Foto harus JPG atau PNG.", "Ukuran foto maksimal 8 MB.") dan galat kolom.

### 10.7 Akun — `11`, `12`
1. H1 **"Akun"**.
2. Kartu nama samaran: avatar diri 64 px, "Nama samaran" (14 `redup`), lalu **"Bangau-50"** (26 px Space Grotesk 700). Tombol bergaris **"Ganti"** di kanan.
3. Kartu **"Ubah kata sandi"**: kolom "Kata sandi saat ini", "Kata sandi baru", "Ulangi kata sandi baru" (tanpa placeholder, dengan ikon mata), lalu tombol utama kecil **"Simpan"** rata kiri.
4. Kartu data: "Jenis akun → Mahasiswa", "NIM → 3060\*\*\*\*127" (Dosen: NIDN), "Email → r\*\*\*@mhs.kampus.ac.id". Label `redup` di kolom 144 px, nilai tebal.
5. Tombol bergaris selebar kartu **"Keluar"** (teks `ungu-tua`).

### 10.8 Admin: Ringkasan — `13`
- Kanan judul: tanggal "Rabu, 9 Desember 2026" (14 `redup`).
- 4 kartu statistik (4 kolom; HP 2 kolom). Label 14 `redup`, angka 40 px:
  - "Masuk hari ini" (angka `tinta`)
  - "Belum ditangani" (`ungu-tua`)
  - "Diproses" (`#5C3A00`)
  - "Selesai" (`#143F30`)
- 2 kartu sejajar:
  - **"Per kategori":** 4 baris, tiap baris label + batang + angka di kanan.
  - **"Perlu ditinjau":** tautan "Lihat semua" di kanan. Tiap butir: alasan 13/700 warna Diproses, lalu isi 15 px, dipisah garis.

### 10.9 Admin: Aspirasi — `14`
- Segmen **Semua 10 · Diterima 4 · Diproses 3 · Selesai 3** di kiri, kolom cari "Cari" (lebar 256 px, ikon cari) di kanan.
- **Tabel dalam kartu:**
  - Kolom Pengirim (700), Kategori, Isi (maks 2 baris), Masuk (`redup`), Status (pilihan status).
  - Kepala tabel 13/700 `redup`, baris dipisah garis `#ECE5F6`.
- Isi pesan sekali lihat tidak ditampilkan. Tulis "*Pesan sekali lihat*" miring `redup`.

### 10.10 Admin: Moderasi — `15`
- Kartu 2 kolom (HP 1 kolom). Tiap kartu berisi:
  - Lencana alasan (warna Diproses) di kiri dan waktu di kanan.
  - Isi 16 px, lalu "Nama-samaran · Kategori" 13 `redup`.
  - 2 tombol sama lebar: **"Loloskan"** (gelap) dan **"Hapus"** (bergaris merah).
- Kosong: "Antrean moderasi kosong".

### 10.11 Admin: Pengguna — `16`
- Segmen **Semua 6 · Mahasiswa 4 · Dosen 2**, kolom cari "Cari NIM / NIDN".
- **Tabel:** Nomor induk (mono 13), Peran, Aspirasi, Status, Aksi.
  - Status: lencana "Aktif" (warna Selesai) atau "Nonaktif" (`ungu-muda`/`redup`).
  - Baris nonaktif: nomor induk `redup`.
  - Aksi: tombol kecil bergaris **"Reset sandi"**, lalu **"Nonaktifkan"** (bergaris merah) atau **"Aktifkan"** (bergaris biasa).

### 10.12 Admin: Pengaturan — `17`
- **Kartu "Kata terlarang":**
  - Baris tambah: kolom "Kata baru" (melebar), select "Tahan/Sensor", dan tombol utama **"Tambah"**.
  - Daftar: kata (mono 13) di kiri, lalu lencana tindakan dan teks **"Hapus"** `merah` di kanan.
  - Lencana tindakan: "Tahan" warna Diproses, "Sensor" `ungu-muda`/`redup`.
- **Kartu "Keamanan":**
  - Lencana **"Semua utuh"** di kanan judul (kalau rusak: "Ada data rusak" warna merah).
  - Baris: Enkripsi → `Camellia-256-CTR` (mono), Integritas → `HMAC-SHA256` (mono), Kunci per pesan → **Dibungkus kunci induk**, Pemeriksaan terakhir → **Hari ini, 09.40**, Data tersimpan → **10 aspirasi · 2 foto**.
  - 2 tombol sama lebar: **"Periksa integritas"** (gelap) dan **"Kembalikan data contoh"** (bergaris).

---

## 11. Perilaku

| Perilaku | Di mana |
|---|---|
| Menu aktif mengikuti halaman yang dibuka (`aria-current="page"`) | header, menu bawah, menu admin |
| Saringan Semua / Milik saya / kategori lewat URL (`?tab=saya&kategori=fasilitas`) | Beranda |
| Saringan status/peran dan cari lewat URL | Admin Aspirasi, Pengguna |
| Lihat/sembunyikan kata sandi | semua kolom sandi |
| Label NIM ↔ NIDN dan contoh email berubah sesuai peran | Daftar |
| Penghitung huruf langsung berubah saat mengetik | Tulis |
| Pratinjau foto, kotak sensor bisa digeser/diubah, saklar sensor mematikan kotak | Tulis |
| Pilihan status langsung tersimpan | Admin Aspirasi |
| Pesan berhasil hilang setelah 5 detik | semua |

Nama rute, nama field form, dan variabel data ada di **FRONTEND.md**.

---

## 12. Aksesibilitas

- Setiap kolom punya `<label>`. Kolom yang galat diberi `aria-invalid="true"` dan `aria-describedby` ke teks galatnya.
- Chip, segmen, dan saklar memakai `<input type="radio/checkbox">` asli yang disembunyikan (`sr-only`), sehingga bisa dipakai dengan keyboard.
- Fokus keyboard tampil sebagai garis `ungu` 2 px dengan jarak 2 px.
- Tombol berisi ikon saja wajib punya `aria-label` (mis. "Hapus foto", "Tampilkan kata sandi").
- Kontras teks minimal 4,5:1. `redup` di atas putih sudah memenuhi; jangan memakai abu yang lebih terang untuk teks.

---

## 13. Jangan

- Jangan menambah teks penjelasan, tooltip, atau keterangan fitur yang tidak ada di daftar ini.
- Jangan memakai warna di luar bagian 4 (termasuk biru/hijau bawaan Tailwind).
- Jangan menampilkan nama asli, NIM lengkap, atau email lengkap pengguna. Selalu disamarkan dari backend.
- Jangan menampilkan isi pesan sekali lihat di admin.
- Jangan memakai `alert()`/`confirm()` bawaan browser.
- Jangan menambah library CSS/JS (Bootstrap, Alpine, jQuery) tanpa persetujuan PM.

---

## 14. Aset

| File | Isi |
|---|---|
| `aset/logo-sandika.svg` | Logo gradien ungu → toska |
| `aset/logo-sandika-putih.svg` | Logo putih (latar gelap, juga watermark) |
| `aset/logo-sandika-asli.png` | File asli dari tim UI |
| `aset/contoh-foto.svg` | Foto contoh untuk data dummy |
