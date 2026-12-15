<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/**
 * Alur kirim aspirasi (docs/PLAN.md 8.3): batas kirim -> moderasi -> foto (PCD) -> enkripsi (Camellia)
 * -> simpan berkas foto -> transaksi database. Plaintext tidak pernah ditulis ke database, berkas, maupun log.
 */
final class AspirasiService
{
    public const BATAS_PER_JAM = 5;

    private const DISK = 'local';

    public function __construct(
        private readonly Kripto $kripto,
        private readonly Moderasi $moderasi,
    ) {}

    /**
     * @param  array{x: float, y: float, w: float, h: float}|null  $sensor  pecahan 0-1 dari lebar/tinggi foto
     * @return array{uuid: string, ditandai: bool} uuid dalam bentuk hex
     *
     * @throws AspirasiGagal
     */
    public function kirim(User $user, string $slugKategori, string $isi, ?UploadedFile $foto = null, ?array $sensor = null, bool $sekaliLihat = false): array
    {
        $kategoriId = DB::table('categories')->where('slug', $slugKategori)->value('id')
            ?? throw AspirasiGagal::ditolak('kategori', 'Kategori tidak valid.');

        $jam = now()->startOfHour()->format('Y-m-d H:i:s');

        $terkirim = (int) DB::table('submission_log')->where('user_id', $user->id)->where('hour_bucket', $jam)->value('count');
        if ($terkirim >= self::BATAS_PER_JAM) {
            throw AspirasiGagal::terlaluSering(self::BATAS_PER_JAM);
        }

        $hasil = $this->moderasi->periksa($isi);

        if ($hasil->ditandai && $sekaliLihat) {
            throw AspirasiGagal::ditolak('isi', 'Pesan sekali lihat tidak boleh memuat kata atau identitas yang perlu ditinjau admin. Ubah isinya atau matikan sekali lihat.');
        }

        $piksel = null;
        $lebar = $tinggi = 0;

        if ($foto) {
            try {
                $gambar = Citra::muat($foto->getRealPath());
            } catch (InvalidArgumentException $e) {
                throw AspirasiGagal::ditolak('foto', $e->getMessage());
            }

            $lebar = imagesx($gambar);
            $tinggi = imagesy($gambar);

            // Sensor dikerjakan di server SEBELUM enkripsi, jadi wajah asli tidak pernah tersimpan.
            if ($sensor && $sensor['w'] > 0 && $sensor['h'] > 0) {
                Citra::sensor(
                    $gambar,
                    (int) round($sensor['x'] * $lebar),
                    (int) round($sensor['y'] * $tinggi),
                    max(1, (int) round($sensor['w'] * $lebar)),
                    max(1, (int) round($sensor['h'] * $tinggi)),
                );
            }

            $piksel = Citra::keBidang($gambar);
        }

        $uuid = random_bytes(16);
        $mk = random_bytes(32);

        $teks = $this->kripto->enkripsi($mk, $uuid, Kripto::TEKS, $hasil->teks);
        $kunci = $this->kripto->bungkus($mk, $uuid);
        $citra = $piksel !== null
            ? $this->kripto->enkripsi($mk, $uuid, Kripto::CITRA, $piksel, pack('NN', $lebar, $tinggi))
            : null;

        $path = $citra ? 'citra/'.bin2hex($uuid).'.bin' : null;

        if ($path) {
            Storage::disk(self::DISK)->put($path, $citra['ciphertext']);
        }

        try {
            DB::transaction(function () use ($user, $kategoriId, $uuid, $teks, $kunci, $citra, $path, $lebar, $tinggi, $hasil, $sekaliLihat, $jam) {
                // Batas kirim yang sah dicek di dalam transaksi dengan penguncian baris (anti kiriman serentak).
                DB::table('submission_log')->insertOrIgnore(['user_id' => $user->id, 'hour_bucket' => $jam, 'count' => 0]);
                $log = DB::table('submission_log')->where('user_id', $user->id)->where('hour_bucket', $jam)->lockForUpdate()->first();

                if ($log->count >= self::BATAS_PER_JAM) {
                    throw AspirasiGagal::terlaluSering(self::BATAS_PER_JAM);
                }

                DB::table('submission_log')->where('id', $log->id)->increment('count');

                $id = DB::table('aspirations')->insertGetId([
                    'uuid' => $uuid,
                    'alias' => $user->alias(),
                    'owner_tag' => $user->penandaPemilik(),
                    'category_id' => $kategoriId,
                    'ciphertext' => $teks['ciphertext'],
                    'iv' => $teks['iv'],
                    'mac' => $teks['mac'],
                    'moderation_status' => $hasil->ditandai ? 'ditandai' : 'lolos',
                    'moderation_reason' => $hasil->alasan,
                    'is_view_once' => $sekaliLihat,
                ]);

                DB::table('message_keys')->insert(['aspiration_id' => $id] + $kunci);

                if ($citra) {
                    DB::table('aspiration_images')->insert([
                        'aspiration_id' => $id,
                        'path' => $path,
                        'width' => $lebar,
                        'height' => $tinggi,
                        'iv' => $citra['iv'],
                        'mac' => $citra['mac'],
                    ]);
                }
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $e;
        }

        return ['uuid' => bin2hex($uuid), 'ditandai' => $hasil->ditandai];
    }
}
