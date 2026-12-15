<?php

namespace App\Support;

/** Pesan validasi berbahasa Indonesia, dipakai di semua controller autentikasi. */
final class PesanValidasi
{
    public const PESAN = [
        'required' => ':attribute wajib diisi.',
        'email' => 'Format :attribute tidak valid.',
        'unique' => ':attribute sudah terdaftar.',
        'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        'min.string' => ':attribute minimal :min karakter.',
        'max.string' => ':attribute maksimal :max karakter.',
        'accepted' => 'Kamu perlu menyetujui pedoman komunitas.',
        'in' => ':attribute tidak valid.',
        'digits' => ':attribute harus :digits digit.',
        'digits_between' => ':attribute harus berupa angka :min sampai :max digit.',
        'different' => 'Kata sandi baru harus berbeda dari yang lama.',
        'current_password' => 'Kata sandi saat ini salah.',
        'exists' => ':attribute tidak valid.',
        'file' => ':attribute harus berupa berkas.',
        'numeric' => ':attribute harus berupa angka.',
        'between.numeric' => ':attribute harus antara :min dan :max.',
        'boolean' => ':attribute tidak valid.',
    ];

    public const NAMA = [
        'identitas' => 'NIM/NIDN atau email',
        'nomor_induk' => 'Nomor induk',
        'email' => 'Email',
        'password' => 'Kata sandi',
        'sandi_lama' => 'Kata sandi saat ini',
        'peran' => 'Peran',
        'kode' => 'Kode verifikasi',
        'kategori' => 'Kategori',
        'isi' => 'Aspirasi',
        'foto' => 'Foto',
        'sensor' => 'Sensor wajah',
        'sensor_x' => 'Area sensor',
        'sensor_y' => 'Area sensor',
        'sensor_w' => 'Area sensor',
        'sensor_h' => 'Area sensor',
        'sekali_lihat' => 'Sekali lihat',
        'kata' => 'Kata',
        'tindakan' => 'Tindakan',
        'status' => 'Status',
        'alasan' => 'Alasan',
    ];
}
