<?php

namespace App\Services;

use GdImage;
use InvalidArgumentException;

/**
 * Pengolahan citra: baca, perkecil, sensor, bidang RGB.
 * Rancangan: docs/PLAN.md bagian 7 dan Lampiran B. Metode analisis (histogram, entropi, dst.)
 * untuk Lab Camellia ditambahkan oleh tugas PCD.
 */
final class Citra
{
    /** Putar sesuai EXIF, perkecil ke sisi terpanjang $maks, dan gambar ulang (EXIF/GPS hilang). */
    public static function muat(string $file, int $maks = 512): GdImage
    {
        $info = @getimagesize($file);

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new InvalidArgumentException('Foto harus berformat JPG atau PNG.');
        }

        if ($info[0] * $info[1] > 24_000_000) {
            throw new InvalidArgumentException('Resolusi foto terlalu besar.');
        }

        $g = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($file) : @imagecreatefrompng($file);

        if (! $g) {
            throw new InvalidArgumentException('Foto tidak bisa dibaca.');
        }

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file);
            $putar = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;

            if ($putar && ($diputar = imagerotate($g, $putar, 0))) {
                $g = $diputar;
            }
        }

        $w = imagesx($g);
        $h = imagesy($g);
        $skala = min(1, $maks / max($w, $h));
        $nw = max(1, (int) round($w * $skala));
        $nh = max(1, (int) round($h * $skala));

        $kanvas = imagecreatetruecolor($nw, $nh);
        imagefill($kanvas, 0, 0, 0xFFFFFF);
        imagecopyresampled($kanvas, $g, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $kanvas;
    }

    /** Sensor: tiap blok n x n di dalam kotak diganti rata-rata warnanya. */
    public static function sensor(GdImage $g, int $x, int $y, int $w, int $h, int $n = 16): void
    {
        $x2 = min(imagesx($g), $x + $w);
        $y2 = min(imagesy($g), $y + $h);

        for ($by = max(0, $y); $by < $y2; $by += $n) {
            for ($bx = max(0, $x); $bx < $x2; $bx += $n) {
                $r = $gr = $b = $c = 0;
                $ex = min($bx + $n, $x2);
                $ey = min($by + $n, $y2);

                for ($j = $by; $j < $ey; $j++) {
                    for ($i = $bx; $i < $ex; $i++) {
                        $p = imagecolorat($g, $i, $j);
                        $r += $p >> 16 & 255;
                        $gr += $p >> 8 & 255;
                        $b += $p & 255;
                        $c++;
                    }
                }

                imagefilledrectangle($g, $bx, $by, $ex - 1, $ey - 1, (intdiv($r, $c) << 16) | (intdiv($gr, $c) << 8) | intdiv($b, $c));
            }
        }
    }

    /** Piksel ke satu string: seluruh bidang R, lalu G, lalu B. */
    public static function keBidang(GdImage $g): string
    {
        $r = $gr = $b = '';
        $w = imagesx($g);
        $h = imagesy($g);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $p = imagecolorat($g, $x, $y);
                $r .= chr($p >> 16 & 255);
                $gr .= chr($p >> 8 & 255);
                $b .= chr($p & 255);
            }
        }

        return $r.$gr.$b;
    }

    public static function dariBidang(string $d, int $w, int $h): GdImage
    {
        $n = $w * $h;

        if (strlen($d) !== 3 * $n) {
            throw new InvalidArgumentException('Ukuran piksel tidak cocok.');
        }

        $g = imagecreatetruecolor($w, $h);

        for ($i = 0; $i < $n; $i++) {
            imagesetpixel($g, $i % $w, intdiv($i, $w), (ord($d[$i]) << 16) | (ord($d[$n + $i]) << 8) | ord($d[2 * $n + $i]));
        }

        return $g;
    }

    /** @return array<int, int> Sebaran intensitas 0..255 pada satu bidang */
    public static function histogram(string $bidang): array
    {
        return array_values(count_chars($bidang, 0));
    }

    /** @return array{r: array<int, int>, g: array<int, int>, b: array<int, int>} */
    public static function histogramRgb(string $data): array
    {
        $n = intdiv(strlen($data), 3);

        if ($n === 0 || strlen($data) !== 3 * $n) {
            throw new InvalidArgumentException('Ukuran piksel RGB tidak cocok.');
        }

        return [
            'r' => self::histogram(substr($data, 0, $n)),
            'g' => self::histogram(substr($data, $n, $n)),
            'b' => self::histogram(substr($data, 2 * $n, $n)),
        ];
    }

    public static function entropi(string $bidang): float
    {
        $n = strlen($bidang);

        if ($n === 0) {
            return 0.0;
        }

        $entropi = 0.0;

        foreach (count_chars($bidang, 1) as $cacah) {
            $peluang = $cacah / $n;
            $entropi -= $peluang * log($peluang, 2);
        }

        return $entropi;
    }

    /** Korelasi Pearson piksel bertetangga pada satu bidang. $dx,$dy = (1,0) mendatar, (0,1) tegak, (1,1) diagonal. */
    public static function korelasi(string $bidang, int $w, int $h, int $dx, int $dy): float
    {
        if (strlen($bidang) < $w * $h || $w <= $dx || $h <= $dy) {
            return 0.0;
        }

        $n = 0;
        $sx = $sy = $sxx = $syy = $sxy = 0.0;

        for ($y = 0; $y < $h - $dy; $y++) {
            for ($x = 0; $x < $w - $dx; $x++) {
                $p = ord($bidang[$y * $w + $x]);
                $q = ord($bidang[($y + $dy) * $w + $x + $dx]);
                $n++;
                $sx += $p;
                $sy += $q;
                $sxx += $p * $p;
                $syy += $q * $q;
                $sxy += $p * $q;
            }
        }

        if ($n === 0) {
            return 0.0;
        }

        $akar = max(0.0, ($n * $sxx - $sx ** 2) * ($n * $syy - $sy ** 2));
        $penyebut = sqrt($akar);

        return $penyebut > 0 ? ($n * $sxy - $sx * $sy) / $penyebut : 0.0;
    }

    public static function mse(string $a, string $b): float
    {
        $n = strlen($a);

        if ($n === 0 || $n !== strlen($b)) {
            throw new InvalidArgumentException('Panjang data citra tidak sama.');
        }

        $jumlah = 0;

        for ($i = 0; $i < $n; $i++) {
            $selisih = ord($a[$i]) - ord($b[$i]);
            $jumlah += $selisih * $selisih;
        }

        return $jumlah / $n;
    }

    /** Peak Signal-to-Noise Ratio (dB); null jika MSE = 0 (identik). */
    public static function psnr(string $a, string $b): ?float
    {
        $mse = self::mse($a, $b);

        return $mse > 0.0 ? 10 * log10((255 ** 2) / $mse) : null;
    }

    /** @return array{0: float, 1: float} [NPCR %, UACI %] */
    public static function npcrUaci(string $a, string $b): array
    {
        $n = strlen($a);

        if ($n === 0 || $n !== strlen($b)) {
            throw new InvalidArgumentException('Panjang data citra tidak sama.');
        }

        $beda = 0;
        $jumlah = 0;

        for ($i = 0; $i < $n; $i++) {
            $selisih = abs(ord($a[$i]) - ord($b[$i]));
            if ($selisih > 0) {
                $beda++;
            }
            $jumlah += $selisih;
        }

        return [100.0 * $beda / $n, 100.0 * $jumlah / (255 * $n)];
    }
}
