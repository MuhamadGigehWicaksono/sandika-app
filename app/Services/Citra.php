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
}
