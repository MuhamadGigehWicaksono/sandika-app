# Rancangan Perangkat Lunak: SANDIKA (Ruang Aman Digital Kampus)

**SANDIKA** = Saluran Aspirasi Nirnama Digital Kampus. Platform aspirasi anonim bagi mahasiswa dan dosen, dengan teks dan foto bukti yang dienkripsi memakai algoritma Camellia.

| Keterangan | Isi |
|---|---|
| Versi | 2.0 (prototipe demo) |
| Target | Prototipe fungsional yang berjalan mulus, bukan produk lengkap |
| Kripto | Camellia-256-CTR + HMAC-SHA256 (encrypt-then-MAC), kunci berbeda tiap pesan |
| Pengolahan citra | Perkecil, hapus metadata, sensor wajah, enkripsi piksel RGB, analisis histogram |
| Teknologi | Laravel (PHP 8.3+), MySQL, Blade, ekstensi OpenSSL dan GD |
| Prototipe UI/UX | <https://claude.ai/artifact/SEeSRbBseAWfy8SJkQWXRJ> (harus dibagikan pemiliknya dulu) |
| Demo | Rabu, 9 Desember 2026, pukul 10.00 |

**Daftar isi:** [1 Pendahuluan](#1-pendahuluan) · [2 Kebutuhan](#2-kebutuhan) · [3 Fitur Kripto × PCD](#3-fitur-gabungan-kriptografi-dan-pengolahan-citra) · [4 Rancang bangun](#4-rancang-bangun-aplikasi) · [5 Data](#5-desain-data) · [6 Kripto](#6-desain-kripto) · [7 Citra](#7-desain-pengolahan-citra) · [8 Alur](#8-alur-perangkat-lunak) · [9 UI/UX](#9-desain-uiux) · [10 API](#10-desain-api) · [11 Moderasi](#11-moderasi) · [12 Keamanan](#12-keamanan-dan-ancaman) · [13 Pengujian](#13-pengujian) · [14 Pengerjaan](#14-rencana-pengerjaan) · [15 Demo](#15-skenario-demo-6-menit) · [16 Lanjutan](#16-pengembangan-lanjutan) · [Lampiran](#lampiran-a-kode-modul-kripto)

### Yang diperbaiki dari versi 1.0

Lima hal di versi 1.0 akan menimbulkan masalah saat dikoding, jadi rancangannya diubah.

| Masalah di v1.0 | Akibat | Perbaikan di v2.0 |
|---|---|---|
| `users.alias` sama dengan `aspirations.alias` | Siapa pun yang membuka database tinggal mencocokkan keduanya, lalu tahu penulisnya | Alias tidak disimpan di `users`, tetapi dihitung dari HMAC (bagian 5.3) |
| MAC memakai `id`, padahal `id` baru ada setelah data disimpan | Enkripsi tidak bisa selesai sebelum `INSERT` | Memakai `uuid` yang dibuat lebih dulu (bagian 6.3) |
| `mac_wrap` tidak terikat ke pesan | Kunci antarpesan bisa ditukar tanpa langsung ketahuan | `uuid` ikut dihitung di `mac_wrap` |
| Angka diganti huruf sebelum mencari NIM dan nomor telepon | Pola NIM dan telepon tidak pernah cocok | Pola identitas dicek dulu pada teks asli (bagian 11) |
| Belum ada citra | Kelas PCD tidak punya bagian | Tambah foto bukti dan 13 fitur gabungan (bagian 3) |

### Keputusan yang perlu disetujui tim

Dokumen ini sudah memakai usulan di kolom kanan. Ubah kalau tim tidak setuju.

| No | Pertanyaan | Usulan |
|---|---|---|
| K1 | Bolehkah admin membuka pesan sekali lihat? | Tidak. Admin hanya melihat kategori dan status |
| K2 | Bagaimana kalau pesan sekali lihat terkena aksi `tandai`? | Ditolak dan penulis diminta mengubahnya, karena admin tidak boleh membacanya |
| K3 | Siapa yang boleh membuka pesan sekali lihat di feed? | Pengguna login pertama yang menekan "Buka pesan" |
| K4 | Nama aplikasi | SANDIKA |

---

## 1. Pendahuluan

### 1.1 Tujuan
Menyediakan saluran keluh kesah kampus yang **anonim, aman, termoderasi, dan ditindaklanjuti**, sebagai pengganti akun menfess yang tidak punya moderasi dan tindak lanjut.

### 1.2 Ruang lingkup
- **Termasuk (wajib demo):** akun dengan nama samaran, tulis aspirasi, foto bukti, kategori, feed, moderasi kata terlarang, pesan sekali lihat, enkripsi teks dan foto, histogram, dashboard admin.
- **Sebaiknya:** Lab Camellia, foto sekali lihat, kedaluwarsa pesan, lapor konten.
- **Setelah demo:** deteksi kata krisis, balasan resmi kampus, survei SUS, steganografi, paper.

### 1.3 Definisi
| Istilah | Arti |
|---|---|
| Aspirasi | Pesan keluhan/saran yang ditulis pengguna |
| Alias | Nama samaran yang tampil di publik, misalnya `Merpati-27` |
| Sekali lihat | Aspirasi yang isinya dihapus permanen setelah dibuka satu kali |
| Message key (MK) | Kunci acak per pesan untuk mengenkripsi isi dan foto |
| Master key (MEK) | Kunci utama untuk membungkus MK, disimpan di luar database |
| Plaintext / ciphertext | Data asli / data hasil enkripsi. Camellia adalah algoritmanya, bukan ciphertext-nya |
| Cipher-image | Ciphertext foto yang ditampilkan sebagai gambar, tampak seperti piksel acak |
| Bidang (plane) | Satu lapisan warna citra: merah (R), hijau (G), atau biru (B) |
| ROI | *Region of interest*, area foto yang dipilih untuk disensor |

---

## 2. Kebutuhan

### 2.1 Kebutuhan fungsional
| ID | Kebutuhan | Prioritas |
|---|---|---|
| F-01 | Pengguna dapat mendaftar dan masuk; sistem memberi alias | Wajib |
| F-02 | Pengguna dapat menulis aspirasi dan memilih kategori | Wajib |
| F-03 | Sistem menampilkan feed aspirasi yang lolos moderasi | Wajib |
| F-04 | Sistem menolak/menandai teks yang memuat kata terlarang | Wajib |
| F-05 | Pengguna dapat menandai aspirasi sebagai sekali lihat; akses kedua gagal | Wajib |
| F-06 | Isi aspirasi disimpan terenkripsi | Wajib |
| F-07 | Admin dapat melihat daftar, mengubah status, dan melihat yang ditandai | Wajib |
| F-08 | Pengguna dapat melampirkan satu foto bukti dan menyensor sebagian areanya | Wajib |
| F-09 | Foto disimpan terenkripsi dan bisa dikembalikan sama persis | Wajib |
| F-10 | Sistem menampilkan histogram foto sebelum dan sesudah enkripsi | Wajib |
| F-11 | Pengguna dapat memantau status aspirasinya sendiri (Aspirasiku) | Wajib |
| F-12 | Admin dapat meloloskan atau menghapus konten yang ditandai | Wajib |
| F-13 | Aspirasi kedaluwarsa otomatis (F-08 di v1.0) | Sebaiknya |
| F-14 | Pengguna dapat melaporkan aspirasi (F-09 di v1.0) | Sebaiknya |
| F-15 | Pengguna dapat mengacak ulang aliasnya | Sebaiknya |
| F-16 | Halaman Lab Camellia menguji enkripsi teks dan citra secara langsung | Sebaiknya |

### 2.2 Kebutuhan non-fungsional
| ID | Kebutuhan |
|---|---|
| N-01 | Anonimitas: tampilan publik dan data aspirasi tidak memuat identitas asli |
| N-02 | Kata sandi disimpan sebagai hash (Argon2id atau bcrypt) |
| N-03 | Isi pesan dan foto tidak terbaca walau database dan folder foto bocor |
| N-04 | Data yang diubah harus terdeteksi (MAC) |
| N-05 | Berjalan di laptop (localhost) tanpa koneksi eksternal |
| N-06 | Respons halaman utama kurang dari 2 detik pada data contoh |
| N-07 | Foto yang didekripsi identik dengan foto yang dienkripsi (MSE = 0) |
| N-08 | Tampilan bisa dipakai di HP (lebar 360 px) dan laptop |

### 2.3 Diagram use case

```mermaid
flowchart LR
    U(["Mahasiswa / Dosen"])
    A(["Admin kampus"])
    subgraph SANDIKA
        UC1["Daftar dan masuk"]
        UC2["Tulis aspirasi"]
        UC3["Lampirkan dan sensor foto"]
        UC4["Baca feed"]
        UC5["Buka pesan sekali lihat"]
        UC6["Pantau Aspirasiku"]
        UC7["Laporkan konten"]
        UC8["Uji di Lab Camellia"]
        UC9["Ubah status"]
        UC10["Tinjau konten ditandai"]
        UC11["Kelola kata terlarang"]
        UC12["Lihat isi database tersandi"]
    end
    U --- UC1 & UC2 & UC4 & UC5 & UC6 & UC7 & UC8
    UC2 -. opsional .-> UC3
    A --- UC1 & UC4 & UC8 & UC9 & UC10 & UC11 & UC12
```

---

## 3. Fitur gabungan Kriptografi dan Pengolahan Citra

Camellia menjadi penghubung kedua mata kuliah: **PCD menyiapkan dan menganalisis piksel, Kriptografi mengacak dan mengembalikannya.**

```mermaid
flowchart LR
    F["Foto bukti"] --> P1["PCD: perkecil,<br/>hapus metadata, sensor"]
    P1 --> P2["PCD: pisahkan<br/>bidang R, G, B"]
    P2 --> K1["Kripto:<br/>Camellia-256-CTR"]
    K1 --> K2["Kripto:<br/>HMAC-SHA256"]
    K2 --> S[("Tersimpan<br/>terenkripsi")]
    S --> K3["Kripto: cek MAC,<br/>dekripsi"]
    K3 --> P3["PCD: gabungkan<br/>R, G, B"]
    P3 --> T["Foto tampil"]
    P2 -.-> H["PCD: histogram, entropi,<br/>korelasi, NPCR"]
    K1 -.-> H
```

### 3.1 Daftar fitur

| ID | Fitur | Bagian PCD | Bagian Kriptografi (Camellia) | Prioritas |
|---|---|---|---|---|
| KP-01 | **Foto bukti aman** | Perbaiki orientasi, perkecil ke maksimum 512 px, hapus metadata EXIF/GPS | Piksel hasilnya dienkripsi sebelum disimpan | Wajib |
| KP-02 | **Sensor identitas** | Pikselasi: tiap blok 16×16 di area pilihan diganti rata-rata warnanya | Sensor dilakukan **sebelum** enkripsi, jadi wajah asli tidak ikut tersimpan | Wajib |
| KP-03 | **Enkripsi citra RGB** | Pisahkan citra menjadi bidang R, G, B | Camellia-256-CTR atas R, G, B dengan IV acak | Wajib |
| KP-04 | **Cipher-image dan dekripsi** | Susun ulang byte menjadi gambar | Kunci yang benar mengembalikan foto sama persis | Wajib |
| KP-05 | **Histogram pembanding** | Hitung sebaran intensitas 0–255 tiap bidang | Ciphertext yang baik punya histogram hampir rata | Wajib |
| KP-06 | **Deteksi foto diubah** | Ubah satu piksel cipher-image | HMAC menolak dekripsi | Wajib |
| KP-07 | **Foto sekali lihat** | Foto ditampilkan dari memori, tidak disimpan ulang | Kunci dan berkas ciphertext dihapus setelah dibuka | Sebaiknya |
| KP-08 | **Lab Camellia** | Entropi, korelasi piksel, MSE, PSNR, NPCR, UACI | Uji kunci salah dan kunci beda 1 bit | Sebaiknya |
| KP-09 | **Banding ECB dan CTR** | Amati pola gambar yang masih terlihat | Membuktikan pemilihan mode itu penting | Sebaiknya |
| KP-10 | **Tanda air pembaca** | Teks alias pembaca ditumpuk transparan di foto sekali lihat | Melengkapi enkripsi: membuat orang enggan menyebarkan tangkapan layar | Sebaiknya |
| KP-11 | **Tiket aspirasi tersembunyi** | Steganografi LSB pada gambar PNG | Nomor tiket dienkripsi Camellia sebelum disisipkan | Setelah demo |
| KP-12 | **Sensor yang bisa dibuka pemilik** | Hanya area wajah (ROI) yang diacak | Piksel ROI dienkripsi Camellia dengan kunci milik penulis | Setelah demo |
| KP-13 | **Banding Camellia dan AES** | Metrik citra yang sama untuk keduanya | Kecepatan dan kualitas acakan, bahan paper | Setelah demo |

### 3.2 Pembagian kontribusi kelas

| Kelas | Yang dikerjakan | Yang ditunjukkan saat demo |
|---|---|---|
| Kriptografi A dan B | Camellia-256-CTR, HMAC, kunci per pesan, sekali lihat, vektor uji | Isi database tidak terbaca, data yang diubah ditolak, pesan sekali lihat hilang |
| PCD A dan B | Perkecil, sensor, pemisahan RGB, cipher-image, histogram, metrik | Foto asli → disensor → teracak → kembali utuh, dengan histogramnya |

### 3.3 Hubungan dengan paper acuan

Acuan: B. S. W. Poetro, *Implementation of 128 bits Camellia Algorithm for Cryptography in Digital Image*, IOP Conf. Ser.: Mater. Sci. Eng. 190 (2017) 012038.

| Aspek | Paper 2017 | SANDIKA |
|---|---|---|
| Panjang kunci | 128 bit | 256 bit |
| Kunci | Satu kunci tetap 16 karakter | Acak untuk setiap pesan |
| Pemrosesan | Bidang R, G, B, per blok 16 piksel | Bidang R, G, B, mode CTR |
| IV | Tidak disebutkan | Acak 16 byte tiap enkripsi |
| Keaslian data | Tidak dibahas | HMAC-SHA256 |
| Ukuran citra | Persegi, maksimum 512×512 | Bebas, sisi terpanjang maksimum 512 px |
| Evaluasi | Jarak Euclidean | Jarak Euclidean, MSE, PSNR, entropi, korelasi, NPCR, UACI |
| Penerapan | Pengujian citra | Aplikasi aspirasi yang dipakai pengguna |

Baris-baris yang berbeda ini bisa menjadi kebaruan di paper kelompok.

---

## 4. Rancang bangun aplikasi

### 4.1 Arsitektur

Aplikasi web monolit tiga lapis: tampilan, logika, dan data.

```mermaid
flowchart TB
    subgraph L1["Lapis tampilan (Blade + JavaScript)"]
        V1["Halaman pengguna"]
        V2["Halaman admin"]
        V3["Lab Camellia"]
    end
    subgraph L2["Lapis logika (Laravel)"]
        C["Controller + middleware"]
        S0["AspirasiService"]
        S1["Moderasi"]
        S2["Citra (PCD)"]
        S3["Kripto (Camellia)"]
        S4["Alias"]
    end
    subgraph L3["Lapis data"]
        DB[("MySQL")]
        FS[["Folder privat<br/>citra/*.bin"]]
        ENV[["MEK di .env"]]
    end
    V1 & V2 & V3 --> C
    C --> S0
    C -->|Lab| S2
    S0 --> S1 & S2 & S3 & S4
    S2 -->|piksel RGB| S3
    S0 --> DB & FS
    S3 -. baca .-> ENV
    S4 -. baca .-> ENV
```

### 4.2 Teknologi

| Komponen | Pilihan | Alasan |
|---|---|---|
| Backend | Laravel, PHP 8.3+ | Sudah dipakai di alur awal kelompok; login, CSRF, dan validasi tersedia |
| Database | MySQL (XAMPP/Laragon). Cadangan: SQLite | Mudah di laptop; mendukung penguncian baris |
| Tampilan | Blade + Tailwind atau Bootstrap | Cepat dibuat. Berkas CSS disimpan lokal agar bisa tanpa internet (N-05) |
| Kripto | `openssl_encrypt()` dengan `camellia-256-ctr` | `Crypt` bawaan Laravel hanya mendukung AES |
| Citra | Ekstensi GD dan EXIF | Biasanya sudah ada di XAMPP/Laragon, tinggal diaktifkan |

### 4.3 Modul

| Modul | Tanggung jawab | Orang ke- (14.2) |
|---|---|---|
| Auth | Registrasi, login, sesi, peran | 2 |
| Alias | Hitung alias dan penanda pemilik | 2 |
| Aspirasi | Buat, daftar, buka, ubah status | 3 |
| Kripto | Enkripsi/dekripsi, bungkus/buka kunci, verifikasi MAC | 4, 5 |
| Moderasi | Cocokkan teks dengan daftar kata terlarang | 6 |
| Citra | Perkecil, sensor, bidang RGB, histogram, metrik | 7, 8 |
| Admin | Dashboard, tinjau, status, audit log | 10 |
| Penjadwal | Hapus aspirasi kedaluwarsa (opsional) | 5 |

### 4.4 Diagram kelas

```mermaid
classDiagram
    class AspirasiController {
        +store(Request)
        +index(Request)
        +open(uuid)
        +foto(uuid)
    }
    class AspirasiService {
        +kirim(User, isi, kategori, foto, area, sekaliLihat)
        +bacaFeed(kategori, halaman)
        +bukaSekali(uuid)
        +hapus(uuid)
    }
    class Moderasi {
        +periksa(teks) Hasil
    }
    class Kripto {
        -wEnc
        -wMac
        +enkripsi(mk, uuid, jenis, data, meta)
        +dekripsi(mk, uuid, jenis, paket, meta)
        +bungkus(mk, uuid)
        +bukaBungkus(kunci, uuid)
    }
    class Citra {
        +muat(berkas, maks)$
        +sensor(gambar, x, y, w, h, n)$
        +keBidang(gambar)$
        +dariBidang(data, w, h)$
        +histogram(bidang)$
        +entropi(bidang)$
        +korelasi(bidang, w, h, dx, dy)$
        +npcrUaci(a, b)$
    }
    class Alias {
        +namaSamaran(user)
        +penandaPemilik(user)
    }
    class Aspiration
    class MessageKey
    class AspirationImage
    AspirasiController --> AspirasiService
    AspirasiService --> Moderasi
    AspirasiService --> Kripto
    AspirasiService --> Citra
    AspirasiService --> Alias
    AspirasiService --> Aspiration
    Aspiration "1" --> "0..1" MessageKey
    Aspiration "1" --> "0..1" AspirationImage
```

### 4.5 Diagram penempatan (demo)

```mermaid
flowchart LR
    subgraph LP["Laptop presentasi"]
        B["Browser<br/>localhost:8000"]
        subgraph SRV["php artisan serve"]
            APP["Aplikasi Laravel"]
        end
        MY[("MySQL :3306")]
        ST[["storage/app/private/citra"]]
        E[[".env"]]
    end
    B <--> APP
    APP <--> MY
    APP <--> ST
    E -.-> APP
```

Folder foto berada di luar `public/`, jadi tidak bisa dibuka langsung lewat URL.

### 4.6 Struktur proyek

```
sandika/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php
│   │   ├── AspirasiController.php       # kirim, feed, buka sekali lihat, foto
│   │   ├── AspirasikuController.php
│   │   ├── LaporanController.php
│   │   ├── LabController.php            # uji Camellia teks dan citra
│   │   └── Admin/                       # Aspirasi, Tinjau, KataTerlarang, Database
│   ├── Http/Middleware/HanyaAdmin.php
│   ├── Models/                          # User, Aspiration, MessageKey, AspirationImage, ...
│   └── Services/
│       ├── AspirasiService.php
│       ├── Kripto.php                   # Lampiran A
│       ├── Citra.php                    # Lampiran B
│       ├── Moderasi.php
│       └── Alias.php
├── config/camellia.php                  # membaca CAMELLIA_KEY dari .env
├── database/migrations/ dan seeders/    # kategori, kata terlarang, akun contoh
├── resources/views/                     # auth, beranda, tulis, aspirasiku, lab, admin
├── routes/web.php                       # termasuk /api/*, agar sesi dan CSRF aktif
├── storage/app/private/citra/           # ciphertext foto (*.bin)
├── tests/
├── .env.example                         # CAMELLIA_KEY= (kosong)
└── .gitignore                           # .env, storage/app/private
```

### 4.7 Langkah pemasangan

1. Aktifkan ekstensi di `php.ini`: hapus tanda `;` di depan `extension=gd`, `extension=exif`, dan `extension=openssl`. Atur `upload_max_filesize=8M`, `post_max_size=10M`, dan `memory_limit=256M`. Mulai ulang servernya.
2. Pastikan Camellia ada di laptop itu. Hasilnya harus `bool(true)`:
   ```bash
   php -r "var_dump(in_array('camellia-256-ctr', openssl_get_cipher_methods()));"
   ```
3. Buat kunci utama, lalu tempel ke `.env` sebagai `CAMELLIA_KEY=...`:
   ```bash
   php -r "echo base64_encode(random_bytes(32));"
   ```
4. Baca kunci lewat `config/camellia.php`, bukan `env()` langsung, supaya tetap jalan saat konfigurasi di-*cache*:
   ```php
   return ['key' => base64_decode(env('CAMELLIA_KEY', ''))];
   ```
5. Jalankan `php artisan migrate --seed`, lalu `php artisan serve`.

Semua anggota memakai `CAMELLIA_KEY` **masing-masing** saat mengoding. Laptop presentasi punya kunci sendiri. Data dari laptop lain tidak akan bisa dibaca di sana, jadi isi data contohnya lewat seeder.

### 4.8 Peran dan hak akses

| Aksi | Mahasiswa/Dosen | Admin |
|---|---|---|
| Daftar | Ya | Tidak, dibuat lewat seeder |
| Masuk | Ya | Ya |
| Tulis aspirasi dan foto | Ya | Tidak |
| Lihat feed | Ya | Ya |
| Buka pesan sekali lihat | Ya | Tidak (K1) |
| Lihat Aspirasiku | Ya | Tidak |
| Laporkan konten | Ya | Tidak |
| Ubah status, tinjau konten | Tidak | Ya |
| Kelola kata terlarang | Tidak | Ya |
| Lihat isi database tersandi | Tidak | Ya |
| Lab Camellia | Ya | Ya |

---

## 5. Desain data

### 5.1 ERD

```mermaid
erDiagram
    USERS ||--o{ SUBMISSION_LOG : "jumlah kirim per jam"
    USERS ||--o{ AUDIT_LOGS : "admin melakukan"
    CATEGORIES ||--o{ ASPIRATIONS : "mengelompokkan"
    ASPIRATIONS ||--o| MESSAGE_KEYS : "punya kunci"
    ASPIRATIONS ||--o| ASPIRATION_IMAGES : "punya foto"
    ASPIRATIONS ||--o{ REPORTS : "dilaporkan"
    ASPIRATIONS ||--o{ AUDIT_LOGS : "objek"

    USERS {
        bigint id PK
        string identifier "email/NIM"
        string password "hash"
        string role "user|admin"
        string jenis "mahasiswa|dosen"
        int alias_versi "naik saat alias diacak"
        datetime created_at
    }
    CATEGORIES {
        bigint id PK
        string nama
    }
    ASPIRATIONS {
        bigint id PK
        binary uuid UK "16 byte"
        string alias
        binary owner_tag "HMAC, bukan user_id"
        bigint category_id FK
        blob ciphertext
        binary iv
        binary mac
        string status "diterima|diproses|selesai"
        string moderation_status "lolos|ditandai"
        string moderation_reason
        bool is_view_once
        bool is_opened
        datetime expires_at
        datetime created_at
    }
    MESSAGE_KEYS {
        bigint aspiration_id PK
        binary wrapped_key
        binary iv_wrap
        binary mac_wrap
    }
    ASPIRATION_IMAGES {
        bigint aspiration_id PK
        string path "berkas .bin"
        int width
        int height
        binary iv
        binary mac
    }
    BANNED_WORDS {
        bigint id PK
        string kata
        string aksi "tolak|tandai"
    }
    REPORTS {
        bigint id PK
        bigint aspiration_id FK
        binary reporter_tag "HMAC"
        string alasan
        datetime created_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint admin_id FK
        string aksi
        bigint aspiration_id FK
        datetime waktu
    }
    SUBMISSION_LOG {
        bigint user_id PK
        datetime jam PK "dibulatkan ke jam"
        int jumlah
    }
```

### 5.2 Skema tabel inti (MySQL)

```sql
CREATE TABLE aspirations (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid              BINARY(16)   NOT NULL UNIQUE,
  alias             VARCHAR(40)  NOT NULL,
  owner_tag         BINARY(32)   NOT NULL,
  category_id       BIGINT UNSIGNED NOT NULL,
  ciphertext        BLOB         NULL,
  iv                BINARY(16)   NULL,
  mac               BINARY(32)   NULL,
  status            ENUM('diterima','diproses','selesai') NOT NULL DEFAULT 'diterima',
  moderation_status ENUM('lolos','ditandai') NOT NULL DEFAULT 'lolos',
  moderation_reason VARCHAR(100) NULL,
  is_view_once      BOOLEAN      NOT NULL DEFAULT FALSE,
  is_opened         BOOLEAN      NOT NULL DEFAULT FALSE,
  expires_at        DATETIME     NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (owner_tag),
  INDEX (moderation_status, created_at),
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE message_keys (
  aspiration_id BIGINT UNSIGNED PRIMARY KEY,
  wrapped_key   BINARY(32) NOT NULL,
  iv_wrap       BINARY(16) NOT NULL,
  mac_wrap      BINARY(32) NOT NULL,
  FOREIGN KEY (aspiration_id) REFERENCES aspirations(id) ON DELETE CASCADE
);

CREATE TABLE aspiration_images (
  aspiration_id BIGINT UNSIGNED PRIMARY KEY,
  path          VARCHAR(120) NOT NULL,
  width         SMALLINT UNSIGNED NOT NULL,
  height        SMALLINT UNSIGNED NOT NULL,
  iv            BINARY(16) NOT NULL,
  mac           BINARY(32) NOT NULL,
  FOREIGN KEY (aspiration_id) REFERENCES aspirations(id) ON DELETE CASCADE
);
```

Ciphertext foto disimpan sebagai berkas, bukan di kolom `BLOB`, karena foto 512×512 berukuran 786.432 byte sedangkan `BLOB` MySQL hanya memuat 65.535 byte.

### 5.3 Aturan data

1. `aspirations` **tidak memiliki `user_id`**, dan `users` **tidak menyimpan alias**.
2. Alias dihitung saat dibutuhkan: `HMAC-SHA256(K_alias, user_id | alias_versi)`, lalu hasilnya dipetakan ke daftar nama hewan dan angka. Mengacak ulang alias cukup menaikkan `alias_versi`.
3. Halaman Aspirasiku mencari `owner_tag = HMAC-SHA256(K_pemilik, user_id)`. Tanpa MEK, nilai ini tidak bisa dihubungkan ke pengguna.
4. `K_alias` dan `K_pemilik` diturunkan dari MEK dengan HKDF.
5. Dua pengguna bisa mendapat alias yang sama. Ini hanya soal tampilan, karena kepemilikan dicek lewat `owner_tag`.
6. `submission_log` hanya menyimpan jumlah kiriman per jam untuk anti-spam, tanpa waktu persis dan tanpa `aspiration_id`.
7. Setelah pesan sekali lihat dibuka: `ciphertext`, `iv`, dan `mac` dikosongkan, baris `message_keys` dan `aspiration_images` dihapus, `is_opened = true`, lalu berkas fotonya dihapus.
8. Kategori awal: akademik, fasilitas, hubungan dosen-mahasiswa, kesejahteraan diri.

---

## 6. Desain kripto

### 6.1 Algoritma

| Fungsi | Algoritma |
|---|---|
| Enkripsi isi dan foto | Camellia-256 mode CTR (blok 128 bit, 24 putaran) |
| Keaslian data | HMAC-SHA256 (encrypt-then-MAC) |
| Turunan kunci | HKDF-SHA256 |
| Hash kata sandi | Argon2id (alternatif bcrypt) |
| Acak | CSPRNG sistem operasi, `random_bytes()` |

Camellia-CTR tidak memeriksa keaslian data seperti GCM, dan PHP tidak menyediakan Camellia-GCM, jadi MAC **wajib** ditambahkan. Tanpa MAC, ciphertext yang dimodifikasi tidak terdeteksi.

**Mengapa CTR untuk citra?** Ukuran ciphertext sama dengan plaintext, jadi cipher-image punya dimensi yang sama dengan fotonya. Pola gambar juga tidak bocor seperti pada ECB (bagian 7.5).

### 6.2 Hierarki kunci

```
MEK (32 byte, dari .env)
 ├─ HKDF → W_enc, W_mac        : membungkus MK
 ├─ HKDF → K_alias, K_pemilik  : alias dan penanda pemilik (5.3)
 └─ membungkus → MK (32 byte acak, satu per aspirasi)
                  ├─ HKDF "aspirasi-v1" → K_enc + K_mac : untuk teks
                  └─ HKDF "citra-v1"    → K_enc + K_mac : untuk foto
```

Teks dan foto memakai kunci turunan yang berbeda. Menghapus satu MK membuat keduanya tidak bisa dibuka lagi.

### 6.3 Prosedur enkripsi (saat aspirasi dikirim)

1. Lolos moderasi, lalu buat `uuid = random(16)` dan `MK = random(32)`.
2. `K_enc, K_mac = HKDF(MK, info="aspirasi-v1")`.
3. `iv = random(16)`.
4. `ciphertext = Camellia-256-CTR(K_enc, iv, plaintext)`.
5. `mac = HMAC-SHA256(K_mac, versi | jenis | uuid | panjang_meta | meta | iv | ciphertext)`.
6. Kalau ada foto, ulangi langkah 2–5 dengan `info="citra-v1"`, data piksel R|G|B, dan `meta = lebar | tinggi`.
7. Bungkus MK: `iv_wrap = random(16)`, `wrapped_key = Camellia-256-CTR(W_enc, iv_wrap, MK)`, `mac_wrap = HMAC(W_mac, versi | uuid | iv_wrap | wrapped_key)`.
8. Simpan berkas foto, lalu simpan ketiga tabel dalam satu transaksi. Kalau transaksinya gagal, hapus berkasnya.

`jenis` mencegah ciphertext teks dan foto saling ditukar. `meta` mencegah lebar dan tinggi foto diubah.

### 6.4 Prosedur dekripsi

1. Ambil `message_keys`; verifikasi `mac_wrap` (perbandingan *constant-time*), lalu buka MK.
2. Turunkan `K_enc, K_mac`; verifikasi `mac`. **Gagal berarti tolak, jangan dekripsi.**
3. Dekripsi ciphertext dan kirim ke pengguna.
4. Bila `is_view_once`, hapus kunci dan isi (bagian 8.5).

### 6.5 Aturan wajib

- IV acak per enkripsi; jangan pernah memakai ulang pasangan (kunci, IV).
- Verifikasi MAC sebelum dekripsi; bandingkan dengan `hash_equals()`.
- MEK tidak boleh masuk repositori; simpan di `.env` dan masukkan `.env` ke `.gitignore`.
- Jangan menulis plaintext ke log.
- Kehilangan MEK berarti semua aspirasi tidak bisa dibaca lagi. Simpan salinannya di tempat aman, terpisah dari database.

---

## 7. Desain pengolahan citra

### 7.1 Alur pemrosesan

```mermaid
flowchart TD
    A["Unggah JPG/PNG, maksimum 8 MB"] --> B{"Jenis dan<br/>resolusi sah?"}
    B -- tidak --> X["Tolak: 413 atau 415"]
    B -- ya --> C["Putar sesuai orientasi EXIF"]
    C --> D["Perkecil: sisi terpanjang 512 px"]
    D --> E["Gambar ulang di kanvas baru<br/>(EXIF dan GPS hilang)"]
    E --> F{"Ada area sensor?"}
    F -- ya --> G["Pikselasi blok 16×16"]
    F -- tidak --> H
    G --> H["Pisahkan menjadi R, G, B"]
    H --> I["Camellia-256-CTR + HMAC"]
    I --> J[("citra/uuid.bin")]
    H -.-> K["Histogram sebelum"]
    I -.-> L["Histogram sesudah"]
```

### 7.2 Operasi citra

| Operasi | Cara | Alasan |
|---|---|---|
| Orientasi | Baca tag EXIF `Orientation`, putar 90°/180°/270° | Foto HP sering tampil miring setelah EXIF dihapus |
| Perkecil | Resampling ke sisi terpanjang 512 px | Mempercepat proses; sesuai ukuran maksimum di paper acuan |
| Hapus metadata | Gambar ulang di kanvas baru | Lokasi GPS dan jenis HP tidak ikut tersimpan |
| Sensor | Rata-rata warna tiap blok *n×n* | Tidak bisa dikembalikan persis karena rincian pikselnya hilang |
| Pisah bidang | Seluruh R, lalu G, lalu B | Sesuai langkah di paper acuan |

Rumus pikselasi untuk blok *B* berukuran *n×n* pada tiap bidang warna:

```
I'(x, y) = (1 / n²) × Σ I(i, j)     untuk semua (i, j) di dalam blok B
```

Area sensor dikirim sebagai pecahan 0–1 dari lebar dan tinggi foto, sehingga tetap tepat setelah foto diperkecil. Pratinjau dibuat di browser, tetapi penyensoran yang sah dilakukan di server.

### 7.3 Penyimpanan

- Berkas `.bin` berisi ciphertext R|G|B mentah dengan ukuran `3 × lebar × tinggi` byte.
- Saat ditampilkan, hasil dekripsi dikirim sebagai PNG dari memori dengan `Cache-Control: no-store`.
- **Cipher-image harus PNG, jangan JPG.** Pada pengujian, menyimpan cipher-image sebagai JPG kualitas 95 mengubah 89,3% byte, sehingga MAC menolaknya.
- Foto asli hanya ada di berkas sementara PHP selama permintaan diproses, lalu dihapus otomatis.

### 7.4 Metrik analisis

| Metrik | Arti | Nilai yang diharapkan |
|---|---|---|
| Histogram | Sebaran intensitas 0–255 | Asli: naik-turun. Tersandi: hampir rata |
| Entropi | Tingkat keacakan, maksimum 8 bit | Tersandi mendekati 8 |
| Korelasi piksel tetangga | Kemiripan piksel bersebelahan, −1 sampai 1 | Asli mendekati 1. Tersandi mendekati 0 |
| MSE, jarak Euclidean | Selisih dua citra | Asli dan hasil dekripsi: tepat 0 |
| PSNR | Kemiripan dua citra (dB) | Asli dan tersandi: rendah, kira-kira di bawah 10 dB |
| NPCR | Persentase byte yang berubah | Kunci beda 1 bit: sekitar 99,61% |
| UACI | Rata-rata besar perubahan | Kunci beda 1 bit: sekitar 33,46% |

```
Entropi = − Σ p(i) × log2 p(i)          i = 0..255
MSE     = (1 / N) × Σ (A − B)²
PSNR    = 10 × log10(255² / MSE)
NPCR    = (jumlah byte yang berbeda / N) × 100%
UACI    = (1 / N) × Σ |A − B| / 255 × 100%
```

### 7.5 Hasil uji modul

Modul di Lampiran A dan B sudah dijalankan di PHP 8.3 dengan dua foto contoh dan satu gambar polos. Angka berikut adalah hasil pengukuran. Bidang R dipakai untuk korelasi, dan rata-rata R, G, B untuk entropi.

| Citra | Ukuran | Entropi asli → CTR | Korelasi mendatar asli → CTR | PSNR asli-tersandi | NPCR / UACI (kunci beda 1 bit) | MSE setelah dekripsi | Waktu enkripsi + MAC |
|---|---|---|---|---|---|---|---|
| Foto kopi | 512×341 | 7,364 → 7,999 | 0,986 → −0,001 | 7,45 dB | 99,62% / 33,41% | 0 | 7,5 ms |
| Foto kucing | 451×300 | 7,057 → 7,999 | 0,961 → 0,003 | 9,44 dB | 99,60% / 33,42% | 0 | 5,6 ms |
| Gambar polos | 512×512 | 1,190 → 7,999 | 0,996 → −0,002 | 5,37 dB | 99,60% / 33,49% | 0 | 11,1 ms |

![Foto asli, tersandi, dan hasil dekripsi dengan histogramnya](gambar/uji-histogram.png)

**ECB dibandingkan CTR.** Pada gambar polos, entropi ECB hanya 5,33 dan 99,80% bloknya kembar, sehingga bentuk gambarnya masih terlihat. Pada CTR, entropinya 7,999 dan tidak ada blok kembar.

![Perbandingan ECB dan CTR pada gambar polos](gambar/uji-ecb-ctr.png)

**Siapkan jawaban untuk pertanyaan NPCR.** Dosen bisa bertanya: "Kalau satu piksel foto diubah, apakah seluruh cipher-image berubah?" Pada mode CTR dengan kunci dan IV yang **sama**, jawabannya tidak: hanya satu byte yang berubah (NPCR sekitar 0,0002%). Ini sifat CTR, bukan kesalahan. SANDIKA tidak pernah memakai ulang kunci dan IV, sehingga mengirim ulang foto yang beda satu piksel tetap menghasilkan NPCR sekitar 99,6%. Perubahan ciphertext sendiri dideteksi oleh HMAC.

---

## 8. Alur perangkat lunak

### 8.1 Alur keseluruhan

```mermaid
flowchart TD
    M(["Mulai"]) --> L["Masuk"]
    L --> R{"Peran?"}
    R -- "mahasiswa/dosen" --> B["Beranda"]
    B --> T["Tulis aspirasi"]
    B --> O["Buka pesan sekali lihat"]
    B --> P["Laporkan"]
    B --> AK["Aspirasiku"]
    T --> MO{"Moderasi"}
    MO -- tolak --> T
    MO -- tandai --> Q["Antrean tinjau"]
    MO -- lolos --> FT{"Ada foto?"}
    FT -- ya --> PC["Olah citra dan sensor"]
    FT -- tidak --> EN
    PC --> EN["Enkripsi Camellia + HMAC"]
    Q -. "juga dienkripsi" .-> EN
    EN --> DB[("Simpan")]
    DB --> B
    O --> OD{"Sudah dibuka?"}
    OD -- ya --> G["410: tidak tersedia"]
    OD -- belum --> DK["Dekripsi, tampilkan,<br/>hapus kunci dan isi"]
    R -- admin --> D["Dashboard admin"]
    D --> ST["Ubah status"]
    D --> TJ["Tinjau konten ditandai"]
    D --> ID["Isi database tersandi"]
    P --> TJ
    Q --> TJ
    TJ -- loloskan --> B
    TJ -- hapus --> HP["Hapus aspirasi, kunci, foto"]
    ST --> AK
```

### 8.2 Daftar dan masuk

```mermaid
sequenceDiagram
    actor P as Pengguna
    participant W as Laravel
    participant AL as Alias
    participant DB as Database
    P->>W: POST /api/auth/register (NIM/email, kata sandi, jenis)
    W->>W: validasi, hash kata sandi
    W->>DB: simpan users (tanpa alias)
    W->>AL: hitung alias dari HMAC
    AL-->>W: Merpati-27
    W-->>P: 201, tampilkan alias
    P->>W: POST /api/auth/login
    alt kata sandi salah
        W-->>P: 401 (429 setelah 5 kali gagal)
    else benar
        W->>W: buat sesi baru
        W-->>P: ke Beranda atau Dashboard sesuai peran
    end
```

### 8.3 Kirim aspirasi dengan foto

```mermaid
sequenceDiagram
    actor P as Pengguna
    participant API as Backend
    participant M as Moderasi
    participant C as Citra (PCD)
    participant K as Kripto (Camellia)
    participant FS as Folder citra
    participant DB as Database
    P->>API: POST /api/aspirations (isi, kategori, foto, area sensor, sekali_lihat)
    API->>API: cek sesi, CSRF, batas kirim
    API->>M: periksa isi
    alt kata "tolak", atau "tandai" pada pesan sekali lihat
        M-->>API: ditolak
        API-->>P: 422 + alasan
    else lolos / "tandai"
        M-->>API: ok (flag?)
        opt ada foto
            API->>C: muat, putar, perkecil, sensor
            C-->>API: piksel R, G, B
        end
        API->>K: buat uuid dan MK, enkripsi teks dan piksel
        K-->>API: ciphertext, iv, mac, kunci terbungkus
        API->>FS: simpan uuid.bin
        API->>DB: transaksi: aspirations, message_keys, aspiration_images
        API-->>P: 201 Created
    end
```

### 8.4 Baca feed

```mermaid
sequenceDiagram
    actor P as Pengguna
    participant API as Backend
    participant K as Kripto
    participant DB as Database
    P->>API: GET /api/aspirations?kategori=&page=
    API->>DB: ambil yang lolos moderasi, 10 per halaman
    loop tiap aspirasi biasa
        API->>K: cek mac_wrap, buka MK, cek mac
        alt MAC cocok
            K-->>API: isi asli
        else MAC tidak cocok
            K-->>API: tolak
            API->>API: tandai "data rusak"
        end
    end
    API-->>P: JSON (isi pesan sekali lihat TIDAK disertakan)
    P->>API: GET /api/aspirations/{uuid}/foto
    API-->>P: PNG dari memori, no-store
```

### 8.5 Buka pesan sekali lihat

Seluruh langkah database berada dalam **satu transaksi**, dengan penguncian baris agar dua permintaan bersamaan tidak sama-sama berhasil.

```mermaid
sequenceDiagram
    actor P as Pengguna
    participant API as Backend
    participant DB as Database
    participant FS as Folder citra
    P->>API: POST /api/aspirations/{uuid}/open
    API->>DB: BEGIN, SELECT ... FOR UPDATE
    alt is_opened = true
        API->>DB: ROLLBACK
        API-->>P: 410 "pesan sudah tidak tersedia"
    else belum dibuka
        API->>FS: baca uuid.bin (bila ada foto)
        API->>API: verifikasi MAC, dekripsi ke memori
        API->>DB: hapus message_keys dan aspiration_images, kosongkan ciphertext, is_opened=true
        API->>DB: COMMIT
        API->>FS: hapus uuid.bin
        API-->>P: 200 isi pesan dan foto
    end
```

Kunci dihapus lebih dulu. Jadi kalau penghapusan berkas gagal, sisanya tetap tidak bisa dibuka.

Di Laravel: `DB::transaction()` dan `lockForUpdate()`. Catatan SQLite: tidak ada `FOR UPDATE`; gunakan `BEGIN IMMEDIATE` agar penulisan diserialisasi.

### 8.6 Tinjau konten

```mermaid
sequenceDiagram
    actor A as Admin
    participant API as Backend
    participant DB as Database
    A->>API: GET /api/admin/review
    API->>DB: ambil yang ditandai atau dilaporkan
    API-->>A: daftar, isi didekripsi (kecuali sekali lihat)
    alt loloskan
        A->>API: PATCH /api/admin/aspirations/{uuid}/review (loloskan)
        API->>DB: moderation_status = lolos, hapus laporan
    else hapus
        A->>API: DELETE /api/admin/aspirations/{uuid}
        API->>DB: hapus aspirasi (kunci dan data foto ikut terhapus)
        API->>API: hapus berkas foto
    end
    API->>DB: catat audit_logs
    API-->>A: 200
```

### 8.7 Lab Camellia

```mermaid
sequenceDiagram
    actor P as Pengguna
    participant API as Backend
    participant C as Citra
    participant K as Kripto
    P->>API: POST /api/lab/citra (foto)
    API->>C: muat, perkecil, pisah R G B
    API->>K: enkripsi CTR, enkripsi ECB (pembanding)
    API->>K: dekripsi kunci benar, dekripsi kunci beda 1 bit
    API->>C: hitung histogram dan metrik
    API-->>P: gambar, histogram, angka (tidak ada yang disimpan)
```

### 8.8 Diagram status

Status tindak lanjut:

```mermaid
stateDiagram-v2
    [*] --> diterima
    diterima --> diproses: admin
    diproses --> selesai: admin
    diproses --> diterima: admin (koreksi)
    selesai --> diproses: admin (koreksi)
```

Siklus hidup isi pesan:

```mermaid
stateDiagram-v2
    [*] --> Diperiksa
    Diperiksa --> Ditolak: kata tolak
    Diperiksa --> Tersandi_ditinjau: kata tandai
    Diperiksa --> Tersandi_tayang: lolos
    Tersandi_ditinjau --> Tersandi_tayang: admin meloloskan
    Tersandi_ditinjau --> Terhapus: admin menghapus
    Tersandi_tayang --> Terhapus: sekali lihat dibuka, kedaluwarsa, atau dihapus admin
    Ditolak --> [*]
    Terhapus --> [*]
```

---

## 9. Desain UI/UX

Prototipe yang bisa diklik: <https://claude.ai/artifact/SEeSRbBseAWfy8SJkQWXRJ>

### 9.1 Prinsip

1. **Sandi harus terlihat.** Pengguna melihat tulisannya berubah menjadi ciphertext saat mengetik, jadi enkripsi tidak hanya dijelaskan di slide.
2. **Nama asli tidak pernah muncul** setelah login.
3. **Satu tindakan utama per layar**, selalu berwarna merah kamelia.
4. **Nyaman di HP**: menu pindah ke bawah, tombol minimal 44 px.

### 9.2 Peta layar

```mermaid
flowchart LR
    M["Masuk / Daftar"] --> B["Beranda"]
    M --> D["Aspirasi (admin)"]
    subgraph Pengguna
        B <--> T["Tulis"]
        B <--> A["Aspirasiku"]
        B <--> LB["Lab Camellia"]
    end
    subgraph Admin
        D <--> TJ["Tinjau"]
        D <--> IDB["Database"]
        D <--> KT["Kata terlarang"]
    end
```

### 9.3 Layar pengguna

**Masuk / Daftar** (F-01)

![Layar masuk](layar/01-masuk-desktop.webp)

Alias tampil sebelum masuk, dengan tombol "Acak lagi". Panel kiri memperlihatkan contoh kalimat dan ciphertext-nya.

**Beranda** (F-03, F-05, F-14)

![Layar beranda](layar/07-beranda-desktop.webp)

Filter kategori, lencana status, dan foto yang sudah disensor. Tombol "Lihat sandinya" membalik kartu menjadi ciphertext. Pesan sekali lihat diberi peringatan sebelum dibuka.

**Tulis aspirasi** (F-02, F-08, KP-01 sampai KP-05)

![Layar tulis aspirasi](layar/09-tulis-desktop.webp)

Kiri untuk menulis. Kanan menampilkan ciphertext yang berubah saat mengetik, serta tahap foto **Asli → Disensor → Tersandi** dengan histogramnya. Di aplikasi asli, ciphertext di panel ini dihitung server lewat `POST /api/lab/teks` setelah pengguna berhenti mengetik sekitar 0,4 detik.

![Tahap foto tersandi](gambar/03b-tulis-tersandi.png)

**Aspirasiku** (F-11)

![Layar aspirasiku](gambar/04-aspirasiku.png)

Tiga langkah status, dan label "Menunggu tinjauan admin" bila ditandai.

### 9.4 Layar admin

**Aspirasi** (F-07)

![Layar admin aspirasi](layar/14-admin-aspirasi-desktop.webp)

Empat angka ringkasan sekaligus menjadi filter. Status diubah langsung di baris. Pesan sekali lihat tidak menampilkan isinya.

**Tinjau** (F-12)

![Layar tinjau](layar/15-admin-moderasi-desktop.webp)

Alasan penandaan tampil di atas, dengan pilihan "Loloskan" atau "Hapus".

**Database** (F-06)

![Layar isi database](gambar/07-admin-database.png)

Layar bukti untuk demo: hanya alias dan ciphertext yang terlihat.

### 9.5 Tampilan HP

![Tampilan HP: masuk, beranda, tulis, admin](gambar/hp.png)

### 9.6 Layar yang belum ada di prototipe

**Lab Camellia** (F-16, KP-08, KP-09):

```
┌───────────────────────────────────────────────────────────────┐
│ Lab Camellia                            [ Pilih foto ]  [ Uji ]│
├────────────────┬────────────────┬────────────────┬────────────┤
│  Foto asli     │ Tersandi (CTR) │ Tersandi (ECB) │ Didekripsi │
│  [ gambar ]    │  [ gambar ]    │  [ gambar ]    │ [ gambar ] │
│  ▁▃▅▇▅▃▁       │  ▅▅▅▅▅▅▅       │  ▅▅▅▅▅▅▅       │ ▁▃▅▇▅▃▁    │
├────────────────┴────────────────┴────────────────┴────────────┤
│ Entropi 7,36 → 7,999   Korelasi 0,986 → −0,001   MSE 0        │
│ NPCR 99,62%            UACI 33,41%               Waktu 7,5 ms │
├───────────────────────────────────────────────────────────────┤
│ [ Coba kunci salah ]   [ Ubah 1 byte ]  → "MAC tidak cocok"   │
└───────────────────────────────────────────────────────────────┘
```

**Kata terlarang** (F-04): daftar kata, pilihan aksi (tolak/tandai), tombol tambah dan hapus.

### 9.7 Panduan visual

| Elemen | Nilai |
|---|---|
| Merah kamelia (tindakan utama) | `#B0153F` |
| Hijau daun (menu, panel sandi) | `#12382E` |
| Merah muda (sekali lihat, pilihan aktif) | `#F8E1E7` |
| Merah muda sandi (teks ciphertext) | `#F9BCCB` di atas hijau daun |
| Latar / kartu / garis | `#FBF6F7` / `#FFFFFF` / `#E6DCDF` |
| Teks utama / pendukung | `#1B2420` / `#56625C` |
| Status diterima / diproses / selesai | `#E9E4E6` / `#FFE7BF` / `#12382E` |
| Huruf | Plus Jakarta Sans; JetBrains Mono untuk ciphertext |
| Ukuran huruf | Judul 32 px, isi 16–17 px, keterangan 14 px |
| Sudut | Tombol 12–14 px, kartu 18 px |
| Titik ubah tata letak | 760 px: menu samping menjadi menu bawah |

Simpan berkas huruf di proyek. Kalau tidak, tampilannya berubah saat demo tanpa internet.

### 9.8 Pesan antarmuka

| Kondisi | Pesan |
|---|---|
| Isi kosong | Isi aspirasi dulu. |
| Kata kasar | Kata "…" tidak diizinkan. Ubah kalimatnya. |
| Menyebut nama orang | Aspirasi menyebut nama orang, jadi ditinjau admin dulu. |
| Sekali lihat menyebut nama orang | Pesan sekali lihat tidak boleh menyebut nama orang. Ubah kalimatnya. |
| Berhasil | Aspirasi terkirim dan tersandi. |
| Sekali lihat sudah dibuka | Pesan sudah tidak tersedia. |
| MAC tidak cocok | Pesan ini rusak atau diubah, jadi tidak bisa dibuka. |
| Foto terlalu besar | Ukuran foto maksimum 8 MB. |
| Bukan JPG/PNG | Pilih foto JPG atau PNG. |
| Terlalu sering mengirim | Kamu sudah mengirim 5 aspirasi jam ini. Coba lagi nanti. |

Isi pesan di antarmuka harus di-*escape* (cegah XSS). Di Blade pakai `{{ }}`, jangan `{!! !!}`.

### 9.9 Beda prototipe dan aplikasi

| Prototipe | Aplikasi yang dibangun |
|---|---|
| Sandi dan cipher-image simulasi | Camellia-256-CTR sungguhan |
| Foto contoh, area sensor tetap | Unggah foto, area sensor dipilih pengguna |
| Histogram ilustrasi | Dihitung dari piksel |
| Peran dipilih di layar masuk | Peran mengikuti akun |
| Status bisa melompat bebas | Mengikuti diagram 8.8 |
| Data hilang saat dimuat ulang | Tersimpan di MySQL |

---

## 10. Desain API

Semua endpoint (kecuali register/login) membutuhkan sesi. Endpoint admin membutuhkan `role = admin`. Rute ditaruh di `routes/web.php` supaya sesi dan CSRF aktif.

| Metode | Endpoint | Fungsi | Peran |
|---|---|---|---|
| POST | `/api/auth/register` | Daftar, alias dibuat otomatis | Publik |
| POST | `/api/auth/login` | Masuk | Publik |
| POST | `/api/auth/logout` | Keluar | Login |
| POST | `/api/me/alias` | Acak ulang alias | User |
| GET | `/api/me/aspirations` | Aspirasiku | User |
| GET | `/api/categories` | Daftar kategori | Login |
| POST | `/api/aspirations` | Kirim aspirasi dan foto | User |
| GET | `/api/aspirations?kategori=&page=` | Feed (lolos moderasi) | Login |
| GET | `/api/aspirations/{uuid}/foto` | Foto terdekripsi; 404 untuk sekali lihat | Login |
| POST | `/api/aspirations/{uuid}/open` | Buka pesan sekali lihat | User |
| POST | `/api/aspirations/{uuid}/report` | Laporkan | User |
| POST | `/api/lab/teks` | Uji Camellia pada teks | Login |
| POST | `/api/lab/citra` | Uji Camellia pada citra | Login |
| GET | `/api/admin/aspirations?status=` | Daftar untuk admin | Admin |
| PATCH | `/api/admin/aspirations/{uuid}/status` | Ubah status | Admin |
| GET | `/api/admin/review` | Daftar yang perlu ditinjau | Admin |
| PATCH | `/api/admin/aspirations/{uuid}/review` | Loloskan | Admin |
| DELETE | `/api/admin/aspirations/{uuid}` | Hapus | Admin |
| GET | `/api/admin/database` | Isi tabel tersandi (hanya baca) | Admin |
| GET | `/api/admin/aspirations/{uuid}/cipher-foto` | Cipher-image PNG | Admin |
| GET/POST/DELETE | `/api/admin/banned-words` | Kelola kata terlarang | Admin |

Contoh kirim aspirasi (`multipart/form-data`):

```
kategori_id   = 2
isi           = AC di ruang B203 sudah tiga minggu rusak.
sekali_lihat  = 0
foto          = (berkas) ac.jpg
area_sensor   = [{"x":0.61,"y":0.27,"w":0.23,"h":0.37}]
```

Contoh satu item feed:

```json
{
  "uuid": "7f3c2a90-5b1e-4c77-9d02-1e8a4b6c3d55",
  "alias": "Merpati-27",
  "kategori": "fasilitas",
  "isi": "AC di ruang B203 sudah tiga minggu rusak.",
  "ada_foto": true,
  "status": "diterima",
  "sekali_lihat": false,
  "dibuat": "2026-12-09T08:40:00+07:00"
}
```

Kode galat:

| Kode | Arti |
|---|---|
| 401 | Belum login atau kata sandi salah |
| 403 | Bukan admin |
| 404 | Tidak ditemukan |
| 409 | Perubahan status tidak sesuai urutan |
| 410 | Pesan sekali lihat sudah dibuka |
| 413 / 415 | Foto terlalu besar / bukan JPG atau PNG |
| 422 | Ditolak moderasi atau isian tidak lengkap |
| 429 | Terlalu sering mengirim atau mencoba login |
| 500 | Verifikasi MAC gagal (data rusak atau diubah) |

---

## 11. Moderasi

1. **Cek identitas pada teks asli:** pola NIM, nomor telepon, email, dan sapaan diikuti nama (`Pak/Bu/Bapak/Ibu` + huruf besar) menjadi `tandai`.
2. **Normalisasi salinan teks:** huruf kecil, ganti angka (`4`→`a`, `0`→`o`), ringkas huruf berulang. Terapkan juga pada daftar kata, karena "maaf" dan "maf" harus diperlakukan sama.
3. **Cocokkan** dengan `banned_words` sebagai kata utuh, agar "Bangkok" tidak terblokir.
4. **Aksi per kata:** `tolak` (pesan tidak disimpan) atau `tandai` (disimpan terenkripsi, tidak tampil di feed, muncul di Tinjau).
5. Pesan sekali lihat yang terkena `tandai` diperlakukan sebagai `tolak` (K2).

Yang disimpan selalu teks asli, bukan hasil normalisasi. Moderasi berjalan **sebelum** enkripsi, karena ciphertext tidak bisa diperiksa.

Foto tidak dimoderasi otomatis. Penulis menyensor sendiri, dan pengguna lain bisa melaporkannya.

---

## 12. Keamanan dan ancaman

| Ancaman | Mitigasi |
|---|---|
| Database bocor | Isi terenkripsi; MEK di luar database |
| Folder foto bocor | Hanya berisi ciphertext; kuncinya di database, terbungkus MEK |
| Data diubah di database | Verifikasi MAC sebelum dekripsi |
| Kunci atau ciphertext ditukar antarpesan | `uuid` dan jenis data ikut di-MAC |
| Admin menelusuri penulis | Tidak ada `user_id` di `aspirations` dan tidak ada alias di `users` |
| Lokasi bocor dari foto | EXIF/GPS dihapus |
| Wajah terlihat di foto | Sensor sebelum enkripsi |
| Berkas berbahaya menyamar sebagai foto | Jenis dicek dari isi, gambar dibuat ulang, disimpan di luar `public/` |
| Foto beresolusi raksasa menghabiskan memori | Batas 8 MB dan 24 megapiksel |
| Kata sandi bocor | Argon2id/bcrypt, tanpa kata sandi polos |
| Brute force login | Pembatasan percobaan per akun/IP |
| SQL injection | Query berparameter / ORM |
| XSS | Escape keluaran, Content-Security-Policy dasar |
| CSRF | Token CSRF Laravel |
| Pembukaan ganda serentak | Transaksi + penguncian baris |
| Spam | Batas 5 kiriman per pengguna per jam |

**Keterbatasan yang dinyatakan jujur:**
- **Ini bukan enkripsi ujung-ke-ujung.** Server memegang MEK, jadi pengelola server secara teknis bisa membaca isi dan menghitung ulang pemilik aspirasi. Yang dilindungi adalah kebocoran database dan folder foto.
- Tangkapan layar dan foto layar tidak bisa dicegah.
- Backup, log server, dan log biner MySQL dapat menyimpan data sebelum dihapus; atur agar log tidak memuat isi.
- Ukuran, waktu kirim, gaya bahasa, dan alias dapat menjadi petunjuk bagi pihak yang sangat berkepentingan.
- Fitur ini mengurangi risiko, bukan menjamin.

---

## 13. Pengujian

### 13.1 Pengujian aplikasi

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| T-01 | Daftar dan masuk | Alias tampil, identitas asli tidak |
| T-02 | Kirim aspirasi normal | Muncul di feed |
| T-03 | Kirim teks berisi kata `tolak` | Ditolak, tidak tersimpan |
| T-04 | Kirim teks berisi kata `tandai` | Tidak di feed, muncul di Tinjau |
| T-05 | Buka sekali lihat pertama | Isi tampil |
| T-06 | Buka sekali lihat kedua | Galat 410 |
| T-07 | Dua permintaan buka serentak | Hanya satu berhasil |
| T-08 | Lihat kolom `ciphertext` di database | Tidak terbaca |
| T-09 | Ubah satu byte `ciphertext` lalu buka | Verifikasi MAC gagal, tidak didekripsi |
| T-10 | Admin ubah status ke "diproses" | Status berubah, tercatat di audit log |
| T-11 | User biasa akses endpoint admin | 403 |
| T-12 | Uji vektor Camellia | Cocok dengan RFC 3713 |
| T-13 | Kirim aspirasi dengan foto dan area sensor | Foto tampil tersensor di feed |
| T-14 | Buka berkas `.bin` sebagai gambar | Hanya piksel acak |
| T-15 | Bandingkan foto sebelum enkripsi dan sesudah dekripsi | MSE = 0 |
| T-16 | Ubah satu byte berkas `.bin` | MAC gagal, foto tidak tampil |
| T-17 | Unggah foto HP ber-GPS | Metadata hilang, orientasi benar |
| T-18 | Unggah PDF yang diganti nama `.jpg` | Galat 415 |
| T-19 | Buka foto sekali lihat, lalu cek folder | Berkas `.bin` terhapus |
| T-20 | Buka di HP 360 px | Tidak ada geser ke samping |

### 13.2 Uji modul yang sudah dijalankan

Dijalankan 8 Desember 2026 di PHP 8.3 terhadap kode Lampiran A dan B. **Yang diuji baru modulnya, belum aplikasi Laravel-nya.**

| Uji | Hasil |
|---|---|
| Vektor uji RFC 3713 untuk kunci 128, 192, dan 256 bit | Lulus |
| Teks dienkripsi lalu didekripsi kembali sama | Lulus |
| Kunci dibungkus lalu dibuka kembali sama | Lulus |
| Satu bit ciphertext diubah | Ditolak |
| IV diubah | Ditolak |
| Kunci ditukar ke pesan lain | Ditolak |
| Ciphertext dipindah ke pesan lain | Ditolak |
| MEK salah | Ditolak |
| Lebar dan tinggi foto diubah | Ditolak |
| Tiga citra dienkripsi lalu didekripsi, MSE = 0 | Lulus |
| Cipher-image disimpan sebagai PNG tetap utuh | Lulus |

---

## 14. Rencana pengerjaan

### 14.1 Jadwal awal

| Tanggal | Fokus | Keluaran |
|---|---|---|
| Kamis, 3 Des | Kesepakatan | Teknologi dipilih, repo dibuat, tugas dibagi |
| Jumat, 4 Des | Kerangka inti | F-01, F-02, kategori, tampilan awal |
| Sabtu, 5 Des | Fitur inti | Feed, moderasi, dashboard admin dasar |
| Minggu, 6 Des | Fitur pembeda | Enkripsi, sekali lihat, status |
| Senin, 7 Des | Integrasi | Gabung, perbaiki bug, data contoh, kode dibekukan malam hari |
| Selasa, 8 Des | Latihan demo | Rekaman cadangan, uji di laptop presentasi |
| Rabu, 9 Des 10.00 | **Presentasi** | Demo |

### 14.2 Pembagian tugas 12 orang

| No | Peran | Tugas | Selesai kalau |
|---|---|---|---|
| 1 | Project manager & penggabung kode | Kunci fitur, atur GitHub, gabungkan kode | Cabang utama bisa dijalankan |
| 2 | Backend akun & database | Migrasi, seeder, daftar/masuk, alias | T-01, T-11 |
| 3 | Backend aspirasi | Kirim, feed, Aspirasiku, status | T-02, T-10 |
| 4 | Kripto: pesan | Pasang `Kripto.php`, sambungkan ke kirim dan feed | T-08, T-09, T-12 |
| 5 | Kripto: kunci & sekali lihat | Bungkus kunci, transaksi, hapus | T-05, T-06, T-07 |
| 6 | Keamanan & moderasi | Filter kata, tinjau, batas kirim | T-03, T-04 |
| 7 | PCD: pengolahan foto | Pasang `Citra.php`, unggah, sensor | T-13, T-17, T-18 |
| 8 | PCD: enkripsi & analisis citra | Cipher-image, histogram, Lab Camellia | T-14, T-15, T-16 |
| 9 | Frontend pengguna | Masuk, beranda, tulis, Aspirasiku | Sesuai 9.3 dan T-20 |
| 10 | Frontend admin | Aspirasi, tinjau, database | Sesuai 9.4 |
| 11 | QA & operator demo | Jalankan T-01 sampai T-20, rekaman cadangan | Semua uji wajib tercatat |
| 12 | Dokumentasi & presenter | Slide, skenario, lalu paper | Gladi di bawah 6 menit |

### 14.3 Rencana malam terakhir (8–9 Desember)

| Waktu | Kegiatan |
|---|---|
| 22.15 | Setujui K1–K4, kunci tugas |
| 22.30–00.30 | Semua mengoding. Kripto dan PCD mulai dari Lampiran A dan B |
| 00.30–01.30 | Gabungkan kode, jalankan uji wajib |
| 01.30 | **Kode dibekukan.** Rekam video cadangan |
| 08.30 | Gladi di laptop presentasi, tanpa internet |
| 10.00 | Presentasi |

### 14.4 Rencana cadangan

| Kalau pukul 00.30… | Yang didemokan |
|---|---|
| Semua fitur wajib jalan | Skenario lengkap di bagian 15 |
| Foto belum tersambung ke aspirasi | Aspirasi teks di Laravel, dan foto lewat Lab Camellia |
| Laravel belum jalan | Alur lewat prototipe UI, dan Camellia sungguhan lewat `php kode/uji.php foto.jpg` di terminal. Katakan terus terang bahwa integrasinya belum selesai |

Urutan fitur yang dibuang lebih dulu: KP-10, F-13, F-15, F-14, KP-09, KP-08, KP-07.

---

## 15. Skenario demo (±6 menit)

| No | Aksi | Pesan untuk penonton | Kelas |
|---|---|---|---|
| 1 | Masuk sebagai mahasiswa, tulis aspirasi | Hanya alias yang tampil | Kripto |
| 2 | Lampirkan foto, sensor wajah, tunjukkan Asli → Disensor → Tersandi dan histogramnya | Foto diamankan, polanya tidak terbaca | **PCD** |
| 3 | Kirim kalimat berisi kata kasar | Ditolak moderasi | Kripto |
| 4 | Kirim pesan sekali lihat, buka, lalu buka lagi | Akses kedua gagal | Kripto |
| 5 | Masuk sebagai admin, ubah status menjadi "diproses" | Keluhan ditindaklanjuti | Semua |
| 6 | Tunjukkan tabel `aspirations` dan berkas `.bin` | Isi dan foto tidak terbaca | Kripto + PCD |
| 7 | Ubah satu byte di database, muat ulang halaman | MAC menolak data yang diubah | Kripto |
| 8 | (bila ada) Lab Camellia: ECB dan CTR | Alasan memilih CTR | Kripto + PCD |

**Pertanyaan yang mungkin muncul:**

| Pertanyaan | Jawaban singkat |
|---|---|
| Mengapa Camellia, bukan AES? | Ukuran blok dan pilihan panjang kuncinya sama dengan AES, dan Camellia dipakai di paper acuan. Perbandingan langsung direncanakan di KP-13 |
| Mengapa CTR, bukan ECB? | ECB membocorkan pola gambar; lihat bagian 7.5 |
| Apakah admin bisa tahu penulisnya? | Tidak dari aplikasi maupun database. Pengelola server yang memegang MEK secara teknis bisa |
| Satu piksel diubah, apakah semua berubah? | Lihat penjelasan NPCR di bagian 7.5 |
| Bagaimana kalau di-screenshot? | Tidak bisa dicegah; ini keterbatasan yang kami akui |

---

## 16. Pengembangan lanjutan

- **Aplikasi:** deteksi kata krisis dengan rujukan layanan konseling, balasan resmi kampus, hosting dengan HTTPS, enkripsi ujung-ke-ujung.
- **Kripto × PCD:** tiket steganografi (KP-11), sensor yang bisa dibuka pemilik (KP-12), deteksi wajah otomatis untuk sensor.
- **Penelitian:** banding Camellia dan AES (KP-13), survei SUS, penulisan paper.
- **Kripto:** pertimbangan beralih ke mode AEAD (AES-GCM atau XChaCha20-Poly1305) bila pustaka dan kebijakan memungkinkan.

---

## Lampiran A: kode modul Kripto

Simpan sebagai `app/Services/Kripto.php`. Di Laravel, tambahkan `namespace App\Services;` setelah `<?php`, dan beri `\` di depan nama kelas bawaan (`\RuntimeException`, `\InvalidArgumentException`).

```php
<?php
/** Kripto aspirasi: Camellia-256-CTR + HMAC-SHA256 (encrypt-then-MAC), kunci per pesan. */
final class Kripto
{
    private string $wEnc; private string $wMac;
    const VERSI = "\x01"; const TEKS = "\x01"; const CITRA = "\x02";

    public function __construct(string $mek)
    {
        if (strlen($mek) !== 32) throw new InvalidArgumentException('MEK harus 32 byte');
        $this->wEnc = hash_hkdf('sha256', $mek, 32, 'bungkus-enc-v1');
        $this->wMac = hash_hkdf('sha256', $mek, 32, 'bungkus-mac-v1');
    }

    /** $uuid = 16 byte, dibuat sebelum INSERT. $jenis = TEKS atau CITRA. */
    public function enkripsi(string $mk, string $uuid, string $jenis, string $data, string $meta = ''): array
    {
        [$kEnc, $kMac] = $this->turunan($mk, $jenis);
        $iv = random_bytes(16);
        $ct = $this->ctr($data, $kEnc, $iv);
        return ['iv' => $iv, 'ciphertext' => $ct, 'mac' => $this->mac($kMac, $uuid, $jenis, $meta, $iv, $ct)];
    }

    public function dekripsi(string $mk, string $uuid, string $jenis, array $p, string $meta = ''): string
    {
        [$kEnc, $kMac] = $this->turunan($mk, $jenis);
        $harap = $this->mac($kMac, $uuid, $jenis, $meta, $p['iv'], $p['ciphertext']);
        if (!hash_equals($harap, $p['mac'])) throw new RuntimeException('MAC tidak cocok');
        return $this->ctr($p['ciphertext'], $kEnc, $p['iv']);
    }

    public function bungkus(string $mk, string $uuid): array
    {
        $iv = random_bytes(16);
        $w = $this->ctr($mk, $this->wEnc, $iv);
        return ['iv_wrap' => $iv, 'wrapped_key' => $w, 'mac_wrap' => hash_hmac('sha256', self::VERSI.$uuid.$iv.$w, $this->wMac, true)];
    }

    public function bukaBungkus(array $k, string $uuid): string
    {
        $harap = hash_hmac('sha256', self::VERSI.$uuid.$k['iv_wrap'].$k['wrapped_key'], $this->wMac, true);
        if (!hash_equals($harap, $k['mac_wrap'])) throw new RuntimeException('Kunci rusak atau tertukar');
        return $this->ctr($k['wrapped_key'], $this->wEnc, $k['iv_wrap']);
    }

    private function turunan(string $mk, string $jenis): array
    {
        $o = hash_hkdf('sha256', $mk, 64, $jenis === self::CITRA ? 'citra-v1' : 'aspirasi-v1');
        return [substr($o, 0, 32), substr($o, 32)];
    }

    private function mac(string $k, string $uuid, string $jenis, string $meta, string $iv, string $ct): string
    {
        return hash_hmac('sha256', self::VERSI.$jenis.$uuid.pack('N', strlen($meta)).$meta.$iv.$ct, $k, true);
    }

    /** CTR simetris: fungsi yang sama untuk enkripsi dan dekripsi. */
    private function ctr(string $data, string $kunci, string $iv): string
    {
        $h = openssl_encrypt($data, 'camellia-256-ctr', $kunci, OPENSSL_RAW_DATA, $iv);
        if ($h === false) throw new RuntimeException('Camellia tidak tersedia di OpenSSL');
        return $h;
    }
}
```

Contoh pemakaian:

```php
$kripto = new Kripto(config('camellia.key'));
$uuid = random_bytes(16);
$mk   = random_bytes(32);

$teks  = $kripto->enkripsi($mk, $uuid, Kripto::TEKS, $isi);   // iv, ciphertext, mac
$kunci = $kripto->bungkus($mk, $uuid);                        // wrapped_key, iv_wrap, mac_wrap

$mk  = $kripto->bukaBungkus($kunci, $uuid);
$isi = $kripto->dekripsi($mk, $uuid, Kripto::TEKS, $teks);    // gagal bila data diubah
```

## Lampiran B: kode modul Citra

Simpan sebagai `app/Services/Citra.php`, dengan penyesuaian yang sama seperti Lampiran A (`\GdImage`, `\InvalidArgumentException`).

```php
<?php
/** Pengolahan citra: baca, perkecil, sensor, bidang RGB, histogram, metrik. */
final class Citra
{
    public static function muat(string $file, int $maks = 512): GdImage
    {
        $info = @getimagesize($file);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) throw new InvalidArgumentException('Hanya JPG atau PNG');
        if ($info[0] * $info[1] > 24_000_000) throw new InvalidArgumentException('Resolusi terlalu besar');
        $g = $info[2] === IMAGETYPE_JPEG ? imagecreatefromjpeg($file) : imagecreatefrompng($file);
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = @exif_read_data($file)['Orientation'] ?? 1;
            $putar = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($putar) $g = imagerotate($g, $putar, 0);
        }
        $w = imagesx($g); $h = imagesy($g); $s = min(1, $maks / max($w, $h));
        $nw = max(1, (int) round($w * $s)); $nh = max(1, (int) round($h * $s));
        $k = imagecreatetruecolor($nw, $nh);
        imagefill($k, 0, 0, 0xFFFFFF);
        imagecopyresampled($k, $g, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $k;
    }

    /** Sensor: tiap blok n x n di dalam kotak diganti rata-rata warnanya. */
    public static function sensor(GdImage $g, int $x, int $y, int $w, int $h, int $n = 16): void
    {
        $x2 = min(imagesx($g), $x + $w); $y2 = min(imagesy($g), $y + $h);
        for ($by = max(0, $y); $by < $y2; $by += $n) for ($bx = max(0, $x); $bx < $x2; $bx += $n) {
            $r = $gr = $b = $c = 0; $ex = min($bx + $n, $x2); $ey = min($by + $n, $y2);
            for ($j = $by; $j < $ey; $j++) for ($i = $bx; $i < $ex; $i++) { $p = imagecolorat($g, $i, $j); $r += $p >> 16 & 255; $gr += $p >> 8 & 255; $b += $p & 255; $c++; }
            imagefilledrectangle($g, $bx, $by, $ex - 1, $ey - 1, (intdiv($r, $c) << 16) | (intdiv($gr, $c) << 8) | intdiv($b, $c));
        }
    }

    /** Piksel ke satu string: seluruh bidang R, lalu G, lalu B. */
    public static function keBidang(GdImage $g): string
    {
        $R = $G = $B = ''; $w = imagesx($g); $h = imagesy($g);
        for ($y = 0; $y < $h; $y++) for ($x = 0; $x < $w; $x++) { $p = imagecolorat($g, $x, $y); $R .= chr($p >> 16 & 255); $G .= chr($p >> 8 & 255); $B .= chr($p & 255); }
        return $R.$G.$B;
    }

    public static function dariBidang(string $d, int $w, int $h): GdImage
    {
        $n = $w * $h;
        if (strlen($d) !== 3 * $n) throw new InvalidArgumentException('Ukuran piksel tidak cocok');
        $g = imagecreatetruecolor($w, $h);
        for ($i = 0; $i < $n; $i++) imagesetpixel($g, $i % $w, intdiv($i, $w), (ord($d[$i]) << 16) | (ord($d[$n + $i]) << 8) | ord($d[2 * $n + $i]));
        return $g;
    }

    public static function histogram(string $bidang): array { return array_values(count_chars($bidang, 0)); }

    public static function entropi(string $bidang): float
    {
        $n = strlen($bidang); $e = 0.0;
        foreach (count_chars($bidang, 1) as $c) { $p = $c / $n; $e -= $p * log($p, 2); }
        return $e;
    }

    /** Korelasi Pearson piksel bertetangga pada satu bidang. $dx,$dy = (1,0) mendatar, (0,1) tegak, (1,1) diagonal. */
    public static function korelasi(string $b, int $w, int $h, int $dx, int $dy): float
    {
        $n = 0; $sx = $sy = $sxx = $syy = $sxy = 0.0;
        for ($y = 0; $y < $h - $dy; $y++) for ($x = 0; $x < $w - $dx; $x++) {
            $p = ord($b[$y * $w + $x]); $q = ord($b[($y + $dy) * $w + $x + $dx]);
            $n++; $sx += $p; $sy += $q; $sxx += $p * $p; $syy += $q * $q; $sxy += $p * $q;
        }
        $d = sqrt(($n * $sxx - $sx ** 2) * ($n * $syy - $sy ** 2));
        return $d > 0 ? ($n * $sxy - $sx * $sy) / $d : 0.0;
    }

    public static function mse(string $a, string $b): float { $s = 0; $n = strlen($a); for ($i = 0; $i < $n; $i++) { $d = ord($a[$i]) - ord($b[$i]); $s += $d * $d; } return $s / $n; }

    /** [NPCR %, UACI %] */
    public static function npcrUaci(string $a, string $b): array
    {
        $n = strlen($a); $beda = 0; $jml = 0;
        for ($i = 0; $i < $n; $i++) { $d = abs(ord($a[$i]) - ord($b[$i])); if ($d) $beda++; $jml += $d; }
        return [100 * $beda / $n, 100 * $jml / (255 * $n)];
    }
}
```

Contoh pemakaian:

```php
$g = Citra::muat($request->file('foto')->getRealPath());      // putar, perkecil, hapus EXIF
$w = imagesx($g);
$h = imagesy($g);
Citra::sensor($g, (int) (0.61 * $w), (int) (0.27 * $h), (int) (0.23 * $w), (int) (0.37 * $h));

$piksel = Citra::keBidang($g);                                // R, lalu G, lalu B
$meta   = pack('NN', $w, $h);
$foto   = $kripto->enkripsi($mk, $uuid, Kripto::CITRA, $piksel, $meta);

$cipherImage = Citra::dariBidang($foto['ciphertext'], $w, $h);   // tampak acak
$kembali = Citra::dariBidang($kripto->dekripsi($mk, $uuid, Kripto::CITRA, $foto, $meta), $w, $h);
```
