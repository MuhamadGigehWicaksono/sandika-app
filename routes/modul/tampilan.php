<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/*
| Rute PRATINJAU SANDIKA.
| Data contoh, tanpa database. Nyalakan dengan SANDIKA_PRATINJAU=true.
*/

if (! config('app.pratinjau')) {
    return;
}

$kategori = collect([
    ['slug' => 'fasilitas', 'nama' => 'Fasilitas'],
    ['slug' => 'akademik', 'nama' => 'Akademik'],
    ['slug' => 'hubungan-dosen-mahasiswa', 'nama' => 'Hubungan dosen-mahasiswa'],
    ['slug' => 'kesejahteraan-diri', 'nama' => 'Kesejahteraan diri'],
]);

$aspirasi = collect([
    [
        'uuid' => 'a1',
        'alias' => 'Rajawali-63',
        'kategori' => 'Fasilitas',
        'waktu' => '40 mnt',
        'status' => 'diterima',
        'isi' => 'Lampu ruang baca perpustakaan berkedip terus dan AC-nya mati.',
        'foto_url' => asset('images/contoh-foto.svg'),
        'sekali_lihat' => false,
        'sudah_dibuka' => true,
        'milik_saya' => false,
    ],
    [
        'uuid' => 'a2',
        'alias' => 'Elang-41',
        'kategori' => 'Kesejahteraan diri',
        'waktu' => '1 jam',
        'status' => 'diterima',
        'isi' => null,
        'foto_url' => null,
        'sekali_lihat' => true,
        'sudah_dibuka' => false,
        'milik_saya' => false,
    ],
    [
        'uuid' => 'a3',
        'alias' => 'Kenari-08',
        'kategori' => 'Akademik',
        'waktu' => '3 jam',
        'status' => 'diproses',
        'isi' => 'Jadwal bimbingan sering berubah mendadak. Mohon diumumkan minimal sehari sebelumnya.',
        'foto_url' => null,
        'sekali_lihat' => false,
        'sudah_dibuka' => true,
        'milik_saya' => true,
    ],
    [
        'uuid' => 'a4',
        'alias' => 'Pipit-54',
        'kategori' => 'Fasilitas',
        'waktu' => '5 jam',
        'status' => 'diterima',
        'isi' => 'Wi-Fi gedung C sering putus setiap sore.',
        'foto_url' => null,
        'sekali_lihat' => false,
        'sudah_dibuka' => true,
        'milik_saya' => false,
    ],
    [
        'uuid' => 'a5',
        'alias' => 'Cucak-84',
        'kategori' => 'Hubungan dosen-mahasiswa',
        'waktu' => 'Kemarin',
        'status' => 'selesai',
        'isi' => 'Mohon mahasiswa memberi kabar jika batal hadir bimbingan.',
        'foto_url' => null,
        'sekali_lihat' => false,
        'sudah_dibuka' => true,
        'milik_saya' => false,
    ],
]);

View::share('saya', (object) [
    'alias' => 'Bangau-50',
    'peran' => 'mahasiswa',
    'nomor_induk' => '3060****127',
    'email' => 'r***@mhs.kampus.ac.id',
]);

View::share('admin', 'admin@sandika.test');
View::share('jumlahModerasi', 2);

// Halaman umum
Route::get('/', function () use ($aspirasi, $kategori) {
    $tab = request()->query('tab', 'semua');
    $kategoriAktif = request()->query('kategori');
    $hasil = $aspirasi
        ->when($tab === 'saya', fn ($daftar) => $daftar->filter(fn ($a) => $a['milik_saya']))
        ->when($kategoriAktif, fn ($daftar) => $daftar->filter(fn ($a) => Str::slug($a['kategori']) === $kategoriAktif))
        ->values();

    return view('beranda.index', [
        'aspirasi' => $hasil,
        'kategori' => $kategori,
        'tab' => $tab,
        'kategoriAktif' => $kategoriAktif,
    ]);
})->name('beranda');

Route::get('/masuk', fn () => view('auth.masuk'))->name('login');
Route::get('/daftar', fn () => view('auth.daftar', ['peran' => old('peran', 'mahasiswa')]))->name('daftar');
Route::get('/lupa-sandi', fn () => view('auth.lupa'))->name('lupa');
Route::get('/lupa-sandi/baru', fn () => view('auth.sandi-baru', [
    'emailSamar' => 'r***@mhs.kampus.ac.id',
    'identitas' => old('identitas', '30602300127'),
]))->name('sandi.baru');

Route::get('/tulis', fn () => view('tulis.index', ['kategori' => $kategori]))->name('tulis');
Route::get('/akun', fn () => view('akun.index'))->name('akun');

// Admin
Route::get('/admin', fn () => view('admin.ringkasan', [
    'statistik' => ['masuk_hari_ini' => 12, 'belum_ditangani' => 4, 'diproses' => 3, 'selesai' => 5],
    'perKategori' => [
        ['nama' => 'Fasilitas', 'jumlah' => 5],
        ['nama' => 'Akademik', 'jumlah' => 3],
        ['nama' => 'Hubungan dosen-mahasiswa', 'jumlah' => 2],
        ['nama' => 'Kesejahteraan diri', 'jumlah' => 1],
    ],
    'perluDitinjau' => [
        ['alasan' => 'Kata terlarang', 'isi' => 'Dosen pembimbing sering tidak hadir tanpa kabar.'],
        ['alasan' => 'Terdeteksi nama', 'isi' => 'Nilai mata kuliah saya belum keluar sejak semester lalu.'],
    ],
    'tanggal' => 'Rabu, 9 Desember 2026',
]))->name('admin.ringkasan');

Route::get('/admin/aspirasi', function () use ($aspirasi) {
    $cari = request()->string('cari')->trim()->toString();
    $status = request()->query('status');
    if (! in_array($status, ['diterima', 'diproses', 'selesai'], true)) {
        $status = null;
    }

    $hasil = $aspirasi->filter(fn ($a) => $cari === '' || Str::contains($a['alias'].' '.$a['kategori'], $cari, true));
    $hitung = $hasil->countBy('status');
    $hitung['semua'] = $hasil->count();

    return view('admin.aspirasi', [
        'aspirasi' => $status ? $hasil->where('status', $status) : $hasil,
        'hitung' => $hitung,
        'status' => $status,
        'cari' => $cari,
    ]);
})->name('admin.aspirasi');

Route::get('/admin/moderasi', fn () => view('admin.moderasi', [
    'antrean' => collect([
        ['id' => 1, 'alasan' => 'Kata terlarang', 'waktu' => '12 mnt lalu', 'isi' => 'Dosen pembimbing sering tidak hadir tanpa kabar.', 'alias' => 'Elang-41', 'kategori' => 'Akademik'],
        ['id' => 2, 'alasan' => 'Terdeteksi nama', 'waktu' => '1 jam lalu', 'isi' => 'Nilai mata kuliah saya belum keluar sejak semester lalu.', 'alias' => 'Pipit-54', 'kategori' => 'Akademik'],
    ]),
]))->name('admin.moderasi');

Route::get('/admin/pengguna', function () {
    $cari = request()->string('cari')->trim()->toString();
    $peran = request()->query('peran');
    if (! in_array($peran, ['mahasiswa', 'dosen'], true)) {
        $peran = null;
    }

    $hasil = collect([
        ['id' => 1, 'nomor_induk' => '30602300127', 'peran' => 'mahasiswa', 'jumlah_aspirasi' => 4, 'aktif' => true],
        ['id' => 2, 'nomor_induk' => '30602300188', 'peran' => 'mahasiswa', 'jumlah_aspirasi' => 2, 'aktif' => false],
        ['id' => 3, 'nomor_induk' => '0612038401', 'peran' => 'dosen', 'jumlah_aspirasi' => 1, 'aktif' => true],
        ['id' => 4, 'nomor_induk' => '0612038477', 'peran' => 'dosen', 'jumlah_aspirasi' => 3, 'aktif' => true],
    ])->filter(fn ($user) => str_contains($user['nomor_induk'], $cari));
    $hitung = $hasil->countBy('peran');
    $hitung['semua'] = $hasil->count();

    return view('admin.pengguna', [
        'daftarPengguna' => $peran ? $hasil->where('peran', $peran) : $hasil,
        'hitung' => $hitung,
        'peran' => $peran,
        'cari' => $cari,
    ]);
})->name('admin.pengguna');

Route::get('/admin/pengaturan', fn () => view('admin.pengaturan', [
    'kataTerlarang' => collect([
        ['id' => 1, 'kata' => 'anjing', 'tindakan' => 'tahan'],
        ['id' => 2, 'kata' => 'bodoh', 'tindakan' => 'sensor'],
        ['id' => 3, 'kata' => 'goblok', 'tindakan' => 'tahan'],
    ]),
    'keamanan' => [
        'enkripsi' => 'Camellia-256-CTR',
        'integritas' => 'HMAC-SHA256',
        'kunci' => 'Dibungkus kunci induk',
        'pemeriksaan_terakhir' => 'Hari ini, 09.40',
        'data_tersimpan' => '10 aspirasi · 2 foto',
        'utuh' => true,
    ],
]))->name('admin.pengaturan');

// Form: pratinjau tidak menyimpan apa pun.
Route::post('/masuk', fn () => redirect()->route(str_contains((string) request('identitas'), 'admin') ? 'admin.ringkasan' : 'beranda'))
    ->name('masuk.proses');
Route::post('/daftar', fn () => redirect()->route('login'))->name('daftar.proses');
Route::post('/lupa-sandi', fn () => back()->with('status', 'Kode verifikasi dikirim.'))->name('lupa.kirim');
Route::post('/lupa-sandi/baru', fn () => redirect()->route('login')->with('status', 'Kata sandi diperbarui.'))->name('sandi.simpan');
Route::post('/keluar', fn () => redirect()->route('login'))->name('logout');

Route::post('/tulis', fn () => redirect()->route('beranda')->with('status', 'Aspirasi terkirim.'))->name('aspirasi.simpan');
Route::post('/aspirasi/{uuid}/buka', fn (string $uuid) => redirect()->route('beranda')->with('sekali_lihat', [
    'uuid' => $uuid,
    'isi' => 'Pesan ini hanya bisa dibuka sekali.',
]))->name('aspirasi.buka');

Route::post('/akun/alias', fn () => back()->with('status', 'Nama samaran diganti.'))->name('akun.alias');
Route::put('/akun/sandi', fn () => back()->with('status', 'Kata sandi diperbarui.'))->name('akun.sandi');

Route::patch('/admin/aspirasi/{uuid}/status', fn () => back())->name('admin.aspirasi.status');
Route::post('/admin/moderasi/{id}/loloskan', fn () => back()->with('status', 'Aspirasi diloloskan.'))->name('admin.moderasi.loloskan');
Route::delete('/admin/moderasi/{id}', fn () => back()->with('status', 'Aspirasi dihapus.'))->name('admin.moderasi.hapus');
Route::post('/admin/pengguna/{id}/reset-sandi', fn () => back()->with('status', 'Kata sandi direset.'))->name('admin.pengguna.reset');
Route::patch('/admin/pengguna/{id}/aktif', fn () => back()->with('status', 'Status pengguna diubah.'))->name('admin.pengguna.aktif');
Route::post('/admin/kata', fn () => back()->with('status', 'Kata ditambahkan.'))->name('admin.kata.simpan');
Route::delete('/admin/kata/{id}', fn () => back()->with('status', 'Kata dihapus.'))->name('admin.kata.hapus');
Route::post('/admin/integritas', fn () => back()->with('status', 'Pemeriksaan selesai. Semua utuh.'))->name('admin.integritas');
Route::post('/admin/data-contoh', fn () => back()->with('status', 'Data contoh dikembalikan.'))->name('admin.data-contoh');
