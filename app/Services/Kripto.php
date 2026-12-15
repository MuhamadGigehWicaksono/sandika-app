<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

/**
 * Kripto aspirasi: Camellia-256-CTR + HMAC-SHA256 (encrypt-then-MAC), kunci per pesan.
 * Rancangan: docs/PLAN.md bagian 6 dan Lampiran A.
 */
final class Kripto
{
    public const VERSI = "\x01";

    public const TEKS = "\x01";

    public const CITRA = "\x02";

    private readonly string $wEnc;

    private readonly string $wMac;

    public function __construct(string $mek)
    {
        if (strlen($mek) !== 32) {
            throw new InvalidArgumentException('CAMELLIA_KEY belum diisi atau bukan 32 byte (base64). Lihat .env.example.');
        }

        $this->wEnc = hash_hkdf('sha256', $mek, 32, 'bungkus-enc-v1');
        $this->wMac = hash_hkdf('sha256', $mek, 32, 'bungkus-mac-v1');
    }

    /**
     * @param  string  $uuid  16 byte, dibuat sebelum INSERT
     * @param  string  $jenis  self::TEKS atau self::CITRA
     * @return array{iv: string, ciphertext: string, mac: string}
     */
    public function enkripsi(string $mk, string $uuid, string $jenis, string $data, string $meta = ''): array
    {
        [$kEnc, $kMac] = $this->turunan($mk, $jenis);
        $iv = random_bytes(16);
        $ct = $this->ctr($data, $kEnc, $iv);

        return ['iv' => $iv, 'ciphertext' => $ct, 'mac' => $this->mac($kMac, $uuid, $jenis, $meta, $iv, $ct)];
    }

    /** @param array{iv: string, ciphertext: string, mac: string} $p */
    public function dekripsi(string $mk, string $uuid, string $jenis, array $p, string $meta = ''): string
    {
        [$kEnc, $kMac] = $this->turunan($mk, $jenis);
        $harap = $this->mac($kMac, $uuid, $jenis, $meta, $p['iv'], $p['ciphertext']);

        if (! hash_equals($harap, $p['mac'])) {
            throw new RuntimeException('MAC tidak cocok: data rusak atau diubah.');
        }

        return $this->ctr($p['ciphertext'], $kEnc, $p['iv']);
    }

    /** @return array{iv_wrap: string, wrapped_key: string, mac_wrap: string} */
    public function bungkus(string $mk, string $uuid): array
    {
        $iv = random_bytes(16);
        $w = $this->ctr($mk, $this->wEnc, $iv);

        return [
            'iv_wrap' => $iv,
            'wrapped_key' => $w,
            'mac_wrap' => hash_hmac('sha256', self::VERSI.$uuid.$iv.$w, $this->wMac, true),
        ];
    }

    /** @param array{iv_wrap: string, wrapped_key: string, mac_wrap: string} $k */
    public function bukaBungkus(array $k, string $uuid): string
    {
        $harap = hash_hmac('sha256', self::VERSI.$uuid.$k['iv_wrap'].$k['wrapped_key'], $this->wMac, true);

        if (! hash_equals($harap, $k['mac_wrap'])) {
            throw new RuntimeException('Kunci rusak atau tertukar.');
        }

        return $this->ctr($k['wrapped_key'], $this->wEnc, $k['iv_wrap']);
    }

    /** @return array{0: string, 1: string} [K_enc, K_mac] */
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
        $hasil = openssl_encrypt($data, 'camellia-256-ctr', $kunci, OPENSSL_RAW_DATA, $iv);

        if ($hasil === false) {
            throw new RuntimeException('Camellia tidak tersedia di OpenSSL.');
        }

        return $hasil;
    }
}
