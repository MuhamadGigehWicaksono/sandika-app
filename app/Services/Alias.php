<?php

namespace App\Services;

use RuntimeException;

/**
 * Nama samaran dan penanda pemilik, diturunkan dari kunci induk lewat HKDF.
 * Tidak ada yang disimpan di tabel: hanya alias_versi yang ada di users.
 */
final class Alias
{
    private const HEWAN = [
        'Bangau', 'Elang', 'Pipit', 'Rajawali', 'Kutilang', 'Camar', 'Merpati', 'Jalak',
        'Gelatik', 'Prenjak', 'Cendrawasih', 'Kasuari', 'Punai', 'Walet', 'Kakatua', 'Nuri',
        'Alap', 'Betet', 'Cucak', 'Derkuku', 'Enggang', 'Flamingo', 'Garuda', 'Hantu',
        'Ibis', 'Tekukur', 'Kenari', 'Layang', 'Murai', 'Nektar', 'Pelikan', 'Puyuh',
    ];

    private readonly string $kunciAlias;

    private readonly string $kunciPemilik;

    public function __construct(string $kunciInduk)
    {
        if (strlen($kunciInduk) !== 32) {
            throw new RuntimeException('CAMELLIA_KEY belum diisi atau bukan 32 byte (base64). Lihat .env.example.');
        }

        $this->kunciAlias = hash_hkdf('sha256', $kunciInduk, 32, 'sandika-alias-v1');
        $this->kunciPemilik = hash_hkdf('sha256', $kunciInduk, 32, 'sandika-pemilik-v1');
    }

    /** Contoh keluaran: "Bangau-50". Ganti $versi untuk mendapat alias baru. */
    public function untuk(int $userId, int $versi): string
    {
        $h = hash_hmac('sha256', $userId.'|'.$versi, $this->kunciAlias, true);
        $hewan = self::HEWAN[unpack('n', substr($h, 0, 2))[1] % count(self::HEWAN)];
        $angka = unpack('n', substr($h, 2, 2))[1] % 100;

        return sprintf('%s-%02d', $hewan, $angka);
    }

    /** Penanda pemilik aspirasi (owner_tag): 32 byte biner, tidak berubah saat alias diganti. */
    public function penandaPemilik(int $userId): string
    {
        return hash_hmac('sha256', (string) $userId, $this->kunciPemilik, true);
    }
}
