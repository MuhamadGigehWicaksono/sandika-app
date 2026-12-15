<?php

namespace Tests\Unit;

use App\Services\Kripto;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class KriptoTest extends TestCase
{
    private function kripto(string $kunci = 'k'): Kripto
    {
        return new Kripto(str_repeat($kunci, 32));
    }

    public function test_enkripsi_lalu_dekripsi_mengembalikan_teks_asli(): void
    {
        $k = $this->kripto();
        $uuid = random_bytes(16);
        $mk = random_bytes(32);

        $paket = $k->enkripsi($mk, $uuid, Kripto::TEKS, 'AC ruang B203 rusak.');

        $this->assertNotSame('AC ruang B203 rusak.', $paket['ciphertext']);
        $this->assertSame(strlen('AC ruang B203 rusak.'), strlen($paket['ciphertext']));
        $this->assertSame('AC ruang B203 rusak.', $k->dekripsi($mk, $uuid, Kripto::TEKS, $paket));
    }

    public function test_iv_acak_membuat_ciphertext_berbeda_untuk_teks_sama(): void
    {
        $k = $this->kripto();
        $uuid = random_bytes(16);
        $mk = random_bytes(32);

        $a = $k->enkripsi($mk, $uuid, Kripto::TEKS, 'sama');
        $b = $k->enkripsi($mk, $uuid, Kripto::TEKS, 'sama');

        $this->assertNotSame($a['iv'], $b['iv']);
        $this->assertNotSame($a['ciphertext'], $b['ciphertext']);
    }

    public function test_ciphertext_yang_diubah_ditolak(): void
    {
        $k = $this->kripto();
        $uuid = random_bytes(16);
        $mk = random_bytes(32);
        $paket = $k->enkripsi($mk, $uuid, Kripto::TEKS, 'rahasia');
        $paket['ciphertext'][0] = chr(ord($paket['ciphertext'][0]) ^ 1);

        $this->expectException(RuntimeException::class);
        $k->dekripsi($mk, $uuid, Kripto::TEKS, $paket);
    }

    public function test_paket_tidak_bisa_dipindah_ke_uuid_lain(): void
    {
        $k = $this->kripto();
        $mk = random_bytes(32);
        $paket = $k->enkripsi($mk, random_bytes(16), Kripto::TEKS, 'rahasia');

        $this->expectException(RuntimeException::class);
        $k->dekripsi($mk, random_bytes(16), Kripto::TEKS, $paket);
    }

    public function test_ciphertext_teks_tidak_bisa_dibaca_sebagai_citra(): void
    {
        $k = $this->kripto();
        $uuid = random_bytes(16);
        $mk = random_bytes(32);
        $paket = $k->enkripsi($mk, $uuid, Kripto::TEKS, 'rahasia');

        $this->expectException(RuntimeException::class);
        $k->dekripsi($mk, $uuid, Kripto::CITRA, $paket);
    }

    public function test_meta_ikut_diverifikasi(): void
    {
        $k = $this->kripto();
        $uuid = random_bytes(16);
        $mk = random_bytes(32);
        $paket = $k->enkripsi($mk, $uuid, Kripto::CITRA, str_repeat('x', 12), pack('NN', 2, 2));

        $this->assertSame(str_repeat('x', 12), $k->dekripsi($mk, $uuid, Kripto::CITRA, $paket, pack('NN', 2, 2)));

        $this->expectException(RuntimeException::class);
        $k->dekripsi($mk, $uuid, Kripto::CITRA, $paket, pack('NN', 4, 1));
    }

    public function test_bungkus_dan_buka_bungkus_kunci_pesan(): void
    {
        $k = $this->kripto();
        $uuid = random_bytes(16);
        $mk = random_bytes(32);

        $kunci = $k->bungkus($mk, $uuid);

        $this->assertNotSame($mk, $kunci['wrapped_key']);
        $this->assertSame($mk, $k->bukaBungkus($kunci, $uuid));
    }

    public function test_kunci_terbungkus_tidak_bisa_dipakai_untuk_uuid_lain_atau_mek_lain(): void
    {
        $uuid = random_bytes(16);
        $kunci = $this->kripto('a')->bungkus(random_bytes(32), $uuid);

        try {
            $this->kripto('a')->bukaBungkus($kunci, random_bytes(16));
            $this->fail('UUID lain seharusnya ditolak.');
        } catch (RuntimeException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(RuntimeException::class);
        $this->kripto('b')->bukaBungkus($kunci, $uuid);
    }

    public function test_mek_bukan_32_byte_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Kripto('pendek');
    }
}
