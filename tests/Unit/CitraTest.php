<?php

namespace Tests\Unit;

use App\Services\Citra;
use App\Services\Kripto;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CitraTest extends TestCase
{
    public function test_histogram_dan_histogram_rgb_menghitung_256_bin(): void
    {
        $bidang = "\x00\x00\x05\xff";
        $hist = Citra::histogram($bidang);

        $this->assertCount(256, $hist);
        $this->assertSame(2, $hist[0]);
        $this->assertSame(1, $hist[5]);
        $this->assertSame(1, $hist[255]);

        $rgb = Citra::histogramRgb(str_repeat("\x01", 4).str_repeat("\x02", 4).str_repeat("\x03", 4));
        $this->assertSame(4, $rgb['r'][1]);
        $this->assertSame(4, $rgb['g'][2]);
        $this->assertSame(4, $rgb['b'][3]);
    }

    public function test_entropi_dan_korelasi_citra_polos_vs_terenkripsi_ctr(): void
    {
        $w = 64;
        $h = 64;
        $gambar = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $v = (int) round(($x + $y) * 255 / ($w + $h - 2));
                imagesetpixel($gambar, $x, $y, ($v << 16) | ($v << 8) | $v);
            }
        }

        $piksel = Citra::keBidang($gambar);
        $rAsli = substr($piksel, 0, $w * $h);

        $kripto = new Kripto(str_repeat('k', 32));
        $paket = $kripto->enkripsi(random_bytes(32), random_bytes(16), Kripto::CITRA, $piksel, pack('NN', $w, $h));
        $rCipher = substr($paket['ciphertext'], 0, $w * $h);

        $this->assertGreaterThan(0.9, Citra::korelasi($rAsli, $w, $h, 1, 0));
        $this->assertLessThan(0.1, abs(Citra::korelasi($rCipher, $w, $h, 1, 0)));
        $this->assertGreaterThan(7.8, Citra::entropi($rCipher));
        $this->assertLessThan(10.0, Citra::psnr($piksel, $paket['ciphertext']));
        $this->assertNull(Citra::psnr($piksel, $piksel));
        $this->assertSame(0.0, Citra::mse($piksel, $piksel));
    }

    public function test_npcr_dan_uaci_sensitif_terhadap_perubahan_kunci_1_bit(): void
    {
        $data = random_bytes(3 * 64 * 64);
        $iv = random_bytes(16);
        $k1 = random_bytes(32);
        $k2 = $k1;
        $k2[0] = chr(ord($k2[0]) ^ 1);

        $c1 = openssl_encrypt($data, 'camellia-256-ctr', $k1, OPENSSL_RAW_DATA, $iv);
        $c2 = openssl_encrypt($data, 'camellia-256-ctr', $k2, OPENSSL_RAW_DATA, $iv);

        [$npcr, $uaci] = Citra::npcrUaci($c1, $c2);

        $this->assertGreaterThan(98.0, $npcr);
        $this->assertGreaterThan(30.0, $uaci);
        $this->assertLessThan(37.0, $uaci);
        $this->assertSame([0.0, 0.0], Citra::npcrUaci($c1, $c1));
    }

    public function test_mse_menolak_panjang_berbeda(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Citra::mse('abc', 'ab');
    }
}
