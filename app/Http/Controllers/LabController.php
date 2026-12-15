<?php

namespace App\Http\Controllers;

use App\Services\Citra;
use App\Services\Kripto;
use App\Support\PesanValidasi;
use GdImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

/**
 * Endpoint eksperimen Lab Camellia untuk pengujian teks dan citra tanpa menyimpan data ke DB/disk.
 */
class LabController extends Controller
{
    public function teks(Request $request, Kripto $kripto): JsonResponse
    {
        $data = $request->validate([
            'teks' => ['required', 'string', 'max:1000'],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        $uuid = random_bytes(16);
        $mk = random_bytes(32);

        $mulai = hrtime(true);
        $paket = $kripto->enkripsi($mk, $uuid, Kripto::TEKS, $data['teks']);
        $waktuMs = (hrtime(true) - $mulai) / 1_000_000;

        $hasilDekripsi = $kripto->dekripsi($mk, $uuid, Kripto::TEKS, $paket);

        $paketRusak = $paket;
        $paketRusak['ciphertext'][0] = chr(ord($paketRusak['ciphertext'][0]) ^ 1);
        $macMenolak = false;
        try {
            $kripto->dekripsi($mk, $uuid, Kripto::TEKS, $paketRusak);
        } catch (RuntimeException) {
            $macMenolak = true;
        }

        return response()->json([
            'algoritma' => 'Camellia-256-CTR + HMAC-SHA256',
            'iv_hex' => bin2hex($paket['iv']),
            'ciphertext_hex' => bin2hex($paket['ciphertext']),
            'ciphertext_base64' => base64_encode($paket['ciphertext']),
            'mac_hex' => bin2hex($paket['mac']),
            'panjang_byte' => strlen($paket['ciphertext']),
            'hasil_dekripsi' => $hasilDekripsi,
            'mac_menolak_ubah_byte' => $macMenolak,
            'waktu_ms' => round($waktuMs, 3),
        ]);
    }

    public function citra(Request $request, Kripto $kripto): JsonResponse
    {
        $data = $request->validate([
            'foto' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:8192'],
            'sensor' => ['nullable', 'boolean'],
            'sensor_x' => ['nullable', 'numeric', 'between:0,1'],
            'sensor_y' => ['nullable', 'numeric', 'between:0,1'],
            'sensor_w' => ['nullable', 'numeric', 'between:0,1'],
            'sensor_h' => ['nullable', 'numeric', 'between:0,1'],
        ], PesanValidasi::PESAN + [
            'foto.mimetypes' => 'Foto harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 8 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 8 MB.',
        ], PesanValidasi::NAMA);

        try {
            $gambar = Citra::muat($request->file('foto')->getRealPath());
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 415);
        }

        $w = imagesx($gambar);
        $h = imagesy($gambar);

        if ($request->boolean('sensor')
            && collect(['x', 'y', 'w', 'h'])->every(fn ($k) => is_numeric($data['sensor_'.$k] ?? null))
            && (float) $data['sensor_w'] > 0 && (float) $data['sensor_h'] > 0) {
            Citra::sensor(
                $gambar,
                (int) round((float) $data['sensor_x'] * $w),
                (int) round((float) $data['sensor_y'] * $h),
                max(1, (int) round((float) $data['sensor_w'] * $w)),
                max(1, (int) round((float) $data['sensor_h'] * $h)),
            );
        }

        $piksel = Citra::keBidang($gambar);
        $uuid = random_bytes(16);
        $mk = random_bytes(32);
        $meta = pack('NN', $w, $h);

        $mulai = hrtime(true);
        $ctr = $kripto->enkripsi($mk, $uuid, Kripto::CITRA, $piksel, $meta);
        $waktuMs = (hrtime(true) - $mulai) / 1_000_000;

        $kembali = $kripto->dekripsi($mk, $uuid, Kripto::CITRA, $ctr, $meta);

        // Pembanding ECB untuk menunjukkan kebocoran pola blok pada citra (PLAN.md 7.5 & 8.7).
        $kunciEcb = hash_hkdf('sha256', $mk, 32, 'citra-ecb-lab-v1');
        $ecbMentah = openssl_encrypt($piksel, 'camellia-256-ecb', $kunciEcb, OPENSSL_RAW_DATA);
        $ecbCipher = substr($ecbMentah === false ? '' : $ecbMentah, 0, strlen($piksel));

        // Uji sensitivitas kunci 1 bit (pada IV yang sama agar perbedaan murni dari kunci).
        $mkBeda1Bit = $mk;
        $mkBeda1Bit[0] = chr(ord($mkBeda1Bit[0]) ^ 1);
        $kEnc1 = substr(hash_hkdf('sha256', $mk, 64, 'citra-v1'), 0, 32);
        $kEnc2 = substr(hash_hkdf('sha256', $mkBeda1Bit, 64, 'citra-v1'), 0, 32);
        $ctKunci1 = openssl_encrypt($piksel, 'camellia-256-ctr', $kEnc1, OPENSSL_RAW_DATA, $ctr['iv']);
        $ctKunci2 = openssl_encrypt($piksel, 'camellia-256-ctr', $kEnc2, OPENSSL_RAW_DATA, $ctr['iv']);
        [$npcr, $uaci] = Citra::npcrUaci((string) $ctKunci1, (string) $ctKunci2);

        $macMenolakUbahByte = $this->ujiMacMenolak($kripto, $mk, $uuid, [
            'iv' => $ctr['iv'],
            'ciphertext' => chr(ord($ctr['ciphertext'][0]) ^ 1).substr($ctr['ciphertext'], 1),
            'mac' => $ctr['mac'],
        ], $meta);

        $macMenolakKunciSalah = $this->ujiMacMenolak($kripto, $mkBeda1Bit, $uuid, $ctr, $meta);

        $n = $w * $h;

        return response()->json([
            'lebar' => $w,
            'tinggi' => $h,
            'gambar' => [
                'asli' => $this->kePngDataUri($gambar),
                'ctr' => $this->kePngDataUri(Citra::dariBidang($ctr['ciphertext'], $w, $h)),
                'ecb' => $this->kePngDataUri(Citra::dariBidang($ecbCipher, $w, $h)),
                'dekripsi' => $this->kePngDataUri(Citra::dariBidang($kembali, $w, $h)),
            ],
            'histogram' => [
                'asli' => Citra::histogramRgb($piksel),
                'ctr' => Citra::histogramRgb($ctr['ciphertext']),
                'ecb' => Citra::histogramRgb($ecbCipher),
            ],
            'entropi' => [
                'asli' => round($this->rataEntropi($piksel, $n), 4),
                'ctr' => round($this->rataEntropi($ctr['ciphertext'], $n), 4),
                'ecb' => round($this->rataEntropi($ecbCipher, $n), 4),
            ],
            'korelasi' => [
                'asli' => $this->ringkasKorelasi(substr($piksel, 0, $n), $w, $h),
                'ctr' => $this->ringkasKorelasi(substr($ctr['ciphertext'], 0, $n), $w, $h),
                'ecb' => $this->ringkasKorelasi(substr($ecbCipher, 0, $n), $w, $h),
            ],
            'mse_dekripsi' => Citra::mse($piksel, $kembali),
            'mse_asli_ctr' => round(Citra::mse($piksel, $ctr['ciphertext']), 4),
            'psnr_asli_ctr' => ($psnr = Citra::psnr($piksel, $ctr['ciphertext'])) !== null ? round($psnr, 4) : null,
            'npcr_persen' => round($npcr, 4),
            'uaci_persen' => round($uaci, 4),
            'mac_menolak_ubah_byte' => $macMenolakUbahByte,
            'mac_menolak_kunci_salah' => $macMenolakKunciSalah,
            'waktu_ms' => round($waktuMs, 3),
        ]);
    }

    /** @param array{iv: string, ciphertext: string, mac: string} $paket */
    private function ujiMacMenolak(Kripto $kripto, string $mk, string $uuid, array $paket, string $meta): bool
    {
        try {
            $kripto->dekripsi($mk, $uuid, Kripto::CITRA, $paket, $meta);

            return false;
        } catch (RuntimeException) {
            return true;
        }
    }

    private function rataEntropi(string $data, int $n): float
    {
        return (
            Citra::entropi(substr($data, 0, $n))
            + Citra::entropi(substr($data, $n, $n))
            + Citra::entropi(substr($data, 2 * $n, $n))
        ) / 3;
    }

    /** @return array{mendatar: float, tegak: float, diagonal: float} */
    private function ringkasKorelasi(string $bidangR, int $w, int $h): array
    {
        return [
            'mendatar' => round(Citra::korelasi($bidangR, $w, $h, 1, 0), 4),
            'tegak' => round(Citra::korelasi($bidangR, $w, $h, 0, 1), 4),
            'diagonal' => round(Citra::korelasi($bidangR, $w, $h, 1, 1), 4),
        ];
    }

    private function kePngDataUri(GdImage $gambar): string
    {
        ob_start();
        imagepng($gambar);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }
}
