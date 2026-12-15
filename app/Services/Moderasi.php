<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Moderasi teks sebelum enkripsi (docs/PLAN.md bagian 11).
 *
 * 1. Identitas (email, telepon, NIM/NIDN, "Pak/Bu + Nama") dicek pada teks asli -> ditandai.
 * 2. Kata terlarang dicocokkan sebagai kata utuh pada salinan ternormalisasi
 *    (huruf kecil, angka/simbol mirip huruf diganti, huruf berulang diringkas).
 *    Tindakan "tahan"  -> ditandai (tidak tampil di feed, masuk antrean Moderasi admin).
 *    Tindakan "sensor" -> kata disamarkan (b****), pesan tetap lolos.
 */
final class Moderasi
{
    private const PETA = ['4' => 'a', '@' => 'a', '3' => 'e', '1' => 'i', '0' => 'o', '5' => 's', '$' => 's', '7' => 't'];

    /** @param  array<int, array{word: string, action: string}>|null  $daftar  null = baca dari tabel forbidden_words */
    public function periksa(string $teks, ?array $daftar = null): HasilModerasi
    {
        $daftar ??= DB::table('forbidden_words')->get(['word', 'action'])
            ->map(fn ($b) => ['word' => $b->word, 'action' => $b->action])->all();

        $alasan = $this->cekIdentitas($teks);

        preg_match_all('/[\p{L}\p{N}@$]+/u', $teks, $cocok, PREG_OFFSET_CAPTURE);
        $token = array_map(fn ($t) => ['teks' => $t[0], 'offset' => $t[1], 'norm' => $this->normal($t[0])], $cocok[0]);

        $disensor = [];

        foreach ($daftar as $entri) {
            $kata = array_values(array_filter(
                array_map($this->normal(...), preg_split('/\s+/u', trim($entri['word'])) ?: []),
                fn ($k) => $k !== '',
            ));
            $n = count($kata);

            if ($n === 0) {
                continue;
            }

            for ($i = 0; $i + $n <= count($token); $i++) {
                for ($j = 0; $j < $n; $j++) {
                    if ($token[$i + $j]['norm'] !== $kata[$j]) {
                        continue 2;
                    }
                }

                if ($entri['action'] === 'tahan') {
                    $alasan ??= 'Kata ditandai: '.mb_substr($entri['word'], 0, 80);
                } else {
                    for ($j = 0; $j < $n; $j++) {
                        $disensor[$i + $j] = true;
                    }
                }
            }
        }

        return new HasilModerasi($this->sensorToken($teks, $token, array_keys($disensor)), $alasan !== null, $alasan);
    }

    private function cekIdentitas(string $t): ?string
    {
        return match (true) {
            (bool) preg_match('/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+/u', $t) => 'Terdeteksi email',
            (bool) preg_match('/(?<!\d)(?:\+?62[\s.\-]?|0)8(?:[\s.\-]?\d){8,11}(?!\d)/', $t) => 'Terdeteksi nomor telepon',
            (bool) preg_match('/(?<!\d)\d{8,20}(?!\d)/', $t) => 'Terdeteksi NIM/NIDN',
            (bool) preg_match('/\b(?:Pak|Bu|Bapak|Ibu)\s+\p{Lu}\p{L}+/u', $t) => 'Terdeteksi nama',
            default => null,
        };
    }

    private function normal(string $kata): string
    {
        $kata = mb_strtolower($kata);

        // Angka dan simbol hanya diganti bila kata memuat huruf, supaya "50" tidak menjadi "so".
        if (preg_match('/\p{L}/u', $kata)) {
            $kata = strtr($kata, self::PETA);
        }

        $kata = preg_replace('/[^\p{L}]/u', '', $kata) ?? '';

        return preg_replace('/(\p{L})\1+/u', '$1', $kata) ?? '';
    }

    /** @param  array<int, array{teks: string, offset: int, norm: string}>  $token */
    private function sensorToken(string $teks, array $token, array $indeks): string
    {
        rsort($indeks);

        foreach ($indeks as $i) {
            $asli = $token[$i]['teks'];
            $samar = mb_substr($asli, 0, 1).str_repeat('*', max(0, mb_strlen($asli) - 1));
            $teks = substr_replace($teks, $samar, $token[$i]['offset'], strlen($asli));
        }

        return $teks;
    }
}
