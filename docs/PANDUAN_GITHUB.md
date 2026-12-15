# Panduan GitHub Tim SANDIKA

Panduan singkat supaya kerja bareng aman, tidak bentrok (merge conflict), dan sesuai jobdesc.

**Repositori:** https://github.com/MuhamadGigehWicaksono/sandika-app

> Belum bisa membuka atau push ke repo? Kirim username GitHub ke pemilik repo (**@MuhamadGigehWicaksono**) untuk diundang sebagai *collaborator*, lalu terima undangannya di email atau di https://github.com/MuhamadGigehWicaksono/sandika-app/invitations

---

## 1. Aturan Wajib

1. **Jangan pernah push langsung ke `main` atau `develop`.** Selalu kerja di cabang sendiri, lalu buat Pull Request (PR).
2. **Satu tugas = satu cabang = satu PR.**
3. **Selalu `pull` dulu sebelum mulai kerja.**
4. **Hanya ubah file milik jobdesc sendiri** (lihat bagian 6).
5. **Jangan commit `.env` dan `CAMELLIA_KEY`.**
6. **Jangan pakai `git push --force`.**

---

## 2. Persiapan (sekali saja)

```bash
# 1. Atur identitas
git config --global user.name "Nama Kamu"
git config --global user.email "email-github@kamu.com"

# 2. Ambil proyek
git clone https://github.com/MuhamadGigehWicaksono/sandika-app.git
cd sandika-app
git switch develop

# 3. Jalankan proyek
composer install
npm install
cp .env.example .env
php artisan key:generate
php -r "echo base64_encode(random_bytes(32));"
#   → salin hasilnya ke .env: CAMELLIA_KEY=hasil_tadi
#   → atur DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
#   → pastikan di .env: SANDIKA_PRATINJAU=false dan MAIL_MAILER=log
php artisan migrate --seed
php artisan serve

#  -> buka terminal baru dan jalankan
npm run dev
```

Buka `http://localhost:8000`. Kalau halaman masuk muncul, persiapan selesai. Untuk mencoba, masuk dengan salah satu akun demo dari seeder:

| Peran | Identitas (NIM/NIDN atau email) | Sandi |
|---|---|---|
| Admin | `admin@sandika.test` | `admin12345` |
| Mahasiswa | `30602300127` atau `rina@mhs.kampus.ac.id` | `password123` |
| Dosen | `0612038401` atau `budi@kampus.ac.id` | `password123` |

> Setiap orang membuat `CAMELLIA_KEY` **sendiri**. Jangan dibagikan di grup. Kalau kosong, halaman setelah masuk akan error karena nama samaran tidak bisa dihitung.

Catatan:

- **Lupa sandi:** kode verifikasi tidak dikirim ke email sungguhan saat `MAIL_MAILER=log`. Ambil kodenya dari `storage/logs/laravel.log`.
- **Mode pratinjau:** anggota frontend yang ingin melihat tampilan dengan data contoh tanpa login bisa mengisi `SANDIKA_PRATINJAU=true`. Mode ini membuat halaman `/` terbuka tanpa login.
- **Menjalankan tes:** `php artisan test`. Tes membaca `.env` lokalmu, jadi `SANDIKA_PRATINJAU` harus `false`. Kalau sedang `true`, jalankan `SANDIKA_PRATINJAU=false php artisan test` supaya tes halaman utama (`ExampleTest`) tidak gagal.

### Kalau `migrate` gagal

| Pesan | Penyebab dan solusi |
|---|---|
| `Table 'users' already exists` | Database masih berisi tabel lama. Jalankan `php artisan migrate:fresh --seed`. Kalau masih gagal, hapus lalu buat ulang database `sandika`, kemudian jalankan `php artisan migrate --seed`. |
| Tabel masih bentrok setelah `migrate:fresh` | Ada *view* bernama `users`. Jalankan `php artisan migrate:fresh --drop-views --seed`. |

Jangan mengimpor `database/sandika.sql` ke database yang akan dimigrasi. Berkas itu hanya acuan skema, dan mengimpornya akan membuat tabel bentrok dengan migrasi.

Setelah menarik perubahan yang mengubah migrasi (misalnya tabel `users`), jalankan `php artisan migrate:fresh --seed` agar database lokalmu ikut berubah.

---

## 3. Sebelum Mulai Kerja

```bash
git switch develop
git pull origin develop
git switch -c fitur/nama-tugas
```

Contoh nama cabang: `fitur/enkripsi-aspirasi`, `fitur/sensor-foto`, `perbaikan/alias-login`.

**Melanjutkan cabang kemarin?** Perbarui dulu:

```bash
git switch fitur/nama-tugas
git merge develop
```

---

## 4. Saat Kerja

Simpan pekerjaan sedikit-sedikit:

```bash
git status                      # cek file apa saja yang berubah
git add nama-file.php           # tambahkan file yang kamu ubah saja
git commit -m "feat: tambah enkripsi isi aspirasi"
```

Awalan pesan commit:

| Awalan | Artinya |
|---|---|
| `feat:` | fitur baru |
| `fix:` | perbaikan bug |
| `style:` | tampilan / CSS |
| `docs:` | dokumen |

> **Cek `git status` sebelum `git add`.** Pastikan `.env` tidak ikut.

---

## 5. Setelah Selesai Kerja

```bash
# 1. Ambil perubahan teman, gabungkan ke cabangmu
git switch develop
git pull origin develop
git switch fitur/nama-tugas
git merge develop

# 2. Pastikan aplikasi masih jalan
php artisan serve

# 3. Kirim ke GitHub
git push -u origin fitur/nama-tugas
```

Lalu di GitHub:

1. Klik **Compare & pull request**.
2. Pastikan arahnya **`develop` ← `fitur/nama-tugas`**.
3. Tulis singkat apa yang dikerjakan, lalu klik **Create pull request**.
4. Tunggu PM atau teman mereview. Setelah disetujui, klik **Squash and merge**.

Setelah PR di-merge:

```bash
git switch develop
git pull origin develop
git branch -d fitur/nama-tugas
```

---

## 6. File Milik Masing-Masing

| No | Jobdesc | File yang boleh diubah |
|---|---|---|
| 1 | PM | `README.md`, `routes/web.php`, `composer.json`, `config/`, `.env.example` |
| 2 | Akun & database | `AuthController`, `User`, `Alias.php`, `database/seeders/`, `routes/modul/auth.php` |
| 3 | Aspirasi | `AspirasiController`, `AspirasiService.php`, `Aspiration`, `routes/modul/aspirasi.php` |
| 4 | Kripto pesan | `Kripto.php`, `config/camellia.php` |
| 5 | Kripto kunci & sekali lihat | `SekaliLihatService.php`, `MessageKey` |
| 6 | Moderasi | `Moderasi.php`, `HanyaAdmin.php`, controller admin moderasi, `routes/modul/admin.php` |
| 7 | PCD foto | `Citra.php`, `AspirationImage`, `FotoController` |
| 8 | PCD analisis | `AnalisisCitra.php`, `LabController`, `routes/modul/lab.php` |
| 9 | Frontend pengguna | `resources/views/` (kecuali `admin/`), `resources/css/` |
| 10 | Frontend admin | `resources/views/admin/`, `layouts/admin.blade.php` |
| 11 | QA | `tests/` |
| 12 | Dokumentasi | `docs/` |

Aturan tambahan:

- Setiap modul menulis rute di `routes/modul/<nama>.php` miliknya, **bukan** di `routes/web.php`.
- Migrasi yang sudah di-merge **jangan diedit**. Buat migrasi baru.
- Butuh paket baru (`composer require`)? **Minta ke PM.**
- Perlu mengubah file orang lain? **Bilang dulu ke pemiliknya.**

---

## 7. Kalau Terjadi Konflik

Konflik muncul saat `git merge develop`. Jangan panik.

1. Buka file yang konflik di VS Code. Bentuknya seperti ini:
   ```
   <<<<<<< HEAD
   kode kamu
   =======
   kode teman
   >>>>>>> develop
   ```
2. Pilih **Accept Current** (punyamu), **Accept Incoming** (punya teman), atau **Accept Both**.
3. Kalau ragu, **tanya pemilik kodenya**.
4. Selesaikan:
   ```bash
   git add nama-file.php
   git commit
   ```

Mau batal dan ulang dari awal? Jalankan `git merge --abort`.

---

## 8. Kalau Salah

| Masalah | Solusi |
|---|---|
| Terlanjur ngoding di `develop` (belum commit) | `git stash` → `git switch -c fitur/nama-tugas` → `git stash pop` |
| Salah ubah file, ingin dikembalikan | `git restore nama-file.php` |
| File terlanjur di-`add` | `git restore --staged nama-file.php` |
| `.env` atau kunci terlanjur ter-push | **Lapor PM segera**, lalu buat kunci baru |
| PR yang di-merge merusak aplikasi | Buka PR-nya di GitHub, klik **Revert** |

---

## 9. Ringkasan Harian

```
MULAI   : git switch develop → git pull → git switch -c fitur/xxx
KERJA   : git status → git add file → git commit -m "feat: ..."
SELESAI : git pull develop → git merge develop → git push → buat PR ke develop
```

---

## 10. Pakai GitHub CLI (`gh`)

GitHub CLI dipakai **bersama** perintah `git` di atas. `git` untuk pull, commit, dan push; `gh` untuk login, clone, dan Pull Request tanpa membuka browser.

**Pasang dan login (sekali saja)**

1. Unduh dari [cli.github.com](https://cli.github.com) lalu pasang.
2. Login:
   ```bash
   gh auth login
   ```
   Pilih: `GitHub.com` → `HTTPS` → `Yes` (pakai untuk git) → `Login with a web browser`. Salin kode yang muncul ke browser.
3. Cek: `gh auth status`

**Clone proyek**

```bash
gh repo clone MuhamadGigehWicaksono/sandika-app
cd sandika-app
git switch develop
```

**Alur kerja lengkap dengan `gh`**

```bash
# MULAI
git switch develop
git pull origin develop
git switch -c fitur/nama-tugas

# KERJA
git status
git add nama-file.php
git commit -m "feat: tambah enkripsi isi aspirasi"

# SELESAI
git pull origin develop          # gabungkan perubahan teman
git push -u origin fitur/nama-tugas
gh pr create --base develop --title "feat: enkripsi isi aspirasi" --body "Menambahkan enkripsi Camellia pada isi aspirasi"
```

**Perintah `gh` yang sering dipakai**

| Keperluan | Perintah |
|---|---|
| Lihat status PR saya | `gh pr status` |
| Lihat semua PR | `gh pr list` |
| Buka PR di browser | `gh pr view --web` |
| Coba cabang PR teman (misal PR nomor 12) | `gh pr checkout 12` |
| Setujui PR teman | `gh pr review 12 --approve` |
| Merge PR (setelah disetujui) | `gh pr merge 12 --squash --delete-branch` |
| Lihat daftar tugas (issue) | `gh issue list` |

---

## 11. Pakai GitHub Desktop

Cocok untuk yang belum terbiasa dengan terminal. Semua langkah lewat tombol.

**Pasang dan login (sekali saja)**

1. Unduh dari [desktop.github.com](https://desktop.github.com) lalu pasang.
2. Login: **File → Options → Accounts → Sign in** (Mac: **GitHub Desktop → Settings → Accounts**).
3. Atur nama dan email di menu yang sama, bagian **Git**.

**Clone proyek**

1. **File → Clone repository** → tab **GitHub.com** → pilih `MuhamadGigehWicaksono/sandika-app` → **Clone**.
   Kalau tidak muncul, pilih tab **URL** dan tempel `https://github.com/MuhamadGigehWicaksono/sandika-app`.
2. Di tombol **Current branch** (atas), pilih **`develop`**.
3. Buka terminal lewat **Repository → Open in Command Prompt/Terminal**, lalu jalankan langkah 3 di bagian 2 (`composer install` dan seterusnya).

**MULAI kerja**

1. **Current branch** → pilih **`develop`**.
2. Klik **Fetch origin**, lalu **Pull origin** kalau tombolnya muncul.
3. **Current branch → New branch** → isi `fitur/nama-tugas` → pastikan *based on* **`develop`** → **Create branch**.

**Melanjutkan cabang kemarin**

1. **Current branch** → pilih cabangmu.
2. Menu **Branch → Update from develop**.

**SAAT kerja (commit)**

1. Di panel kiri, **centang hanya file yang kamu ubah**. Pastikan `.env` **tidak** ada atau tidak dicentang.
2. Isi kolom **Summary**, misalnya `feat: tambah enkripsi isi aspirasi`.
3. Klik **Commit to fitur/nama-tugas**.

**SELESAI kerja**

1. Menu **Branch → Update from develop** (ambil perubahan teman).
2. Klik **Publish branch** (pertama kali) atau **Push origin**.
3. Klik **Create Pull Request** (atau **Branch → Create pull request**). Browser terbuka.
4. Pastikan arahnya **`base: develop` ← `compare: fitur/nama-tugas`**, lalu **Create pull request**.

**Setelah PR di-merge**

1. **Current branch** → pilih **`develop`** → **Fetch origin** → **Pull origin**.
2. Hapus cabang lama: **Branch → Delete**.

**Kalau ada konflik**

GitHub Desktop menampilkan daftar file yang konflik. Klik **Open in Visual Studio Code**, pilih **Accept Current / Incoming / Both**, simpan, lalu klik **Continue merge**.

**Kalau salah**

| Masalah | Solusi |
|---|---|
| Ingin membuang perubahan satu file | Klik kanan file → **Discard changes** |
| Pindah cabang padahal ada perubahan | Pilih **Bring my changes to …** (bawa ke cabang tujuan) |
| Commit terakhir salah (belum di-push) | Tab **History** → klik kanan commit → **Undo commit** |

---

## 12. Mana yang Dipakai?

| Langkah | Terminal (`git` + `gh`) | GitHub Desktop |
|---|---|---|
| Ambil terbaru | `git pull origin develop` | **Fetch origin → Pull origin** |
| Buat cabang | `git switch -c fitur/xxx` | **Current branch → New branch** |
| Commit | `git add` + `git commit -m` | Centang file → isi **Summary** → **Commit** |
| Gabung perubahan teman | `git merge develop` | **Branch → Update from develop** |
| Push | `git push` | **Push origin** |
| Buat PR | `gh pr create --base develop` | **Create Pull Request** |

Boleh pilih salah satu. Yang penting **alurnya sama**: pull → cabang baru → commit → update dari develop → push → PR ke `develop`.

---

## 13. Khusus PM

1. Repo sudah ada: `MuhamadGigehWicaksono/sandika-app`. Buat cabang `develop`, jadikan cabang default (*Settings → General*).
2. Undang 11 anggota (*Settings → Collaborators*).
3. Kunci `main` dan `develop` (*Settings → Branches*): wajib lewat PR dan minimal 1 approve.
   > Untuk repo private, fitur ini butuh GitHub Pro. Klaim gratis lewat **GitHub Student Developer Pack**.
4. Aktifkan hanya **Squash merging** dan **Automatically delete head branches** (*Settings → General*).
5. Pastikan `.gitignore` berisi `.env`, `/vendor/`, `/node_modules/`, dan `/storage/app/private/`.
6. Buat file `routes/web.php` yang hanya memanggil file modul:
   ```php
   require __DIR__.'/modul/auth.php';
   require __DIR__.'/modul/aspirasi.php';
   require __DIR__.'/modul/lab.php';
   require __DIR__.'/modul/admin.php';
   ```
7. Saat siap demo, merge `develop` → `main`.