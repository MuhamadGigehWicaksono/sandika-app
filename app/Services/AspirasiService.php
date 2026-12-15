<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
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

    public function feed(User $user, string $tab = 'semua', ?string $slugKategori = null): Paginator
    {
        $pemilik = $user->penandaPemilik();

        $query = DB::table('aspirations as a')
            ->join('categories as c', 'c.id', '=', 'a.category_id')
            ->leftJoin('message_keys as k', function ($join) {
                $join->on('k.aspiration_id', '=', 'a.id')->where('a.is_view_once', false);
            })
            ->leftJoin('aspiration_images as img', function ($join) {
                $join->on('img.aspiration_id', '=', 'a.id')->where('a.is_view_once', false);
            })
            ->where(function ($q) {
                $q->whereNull('a.expires_at')->orWhere('a.expires_at', '>', now());
            })
            ->select([
                'a.id',
                'a.uuid',
                'a.alias',
                'a.owner_tag',
                'a.ciphertext',
                'a.iv',
                'a.mac',
                'a.status',
                'a.moderation_status',
                'a.is_view_once',
                'a.is_opened',
                'a.created_at',
                'c.name as kategori_nama',
                'k.wrapped_key',
                'k.iv_wrap',
                'k.mac_wrap',
                'img.path as foto_path',
            ]);

        if ($tab === 'saya') {
            $query->where('a.owner_tag', $pemilik);
        } else {
            $query->where('a.moderation_status', 'lolos');
        }

        if ($slugKategori) {
            $query->where('c.slug', $slugKategori);
        }

        return $query->orderByDesc('a.created_at')
            ->orderByDesc('a.id')
            ->simplePaginate(10)
            ->withQueryString()
            ->through(function (object $baris) use ($pemilik) {
                $uuidHex = bin2hex($baris->uuid);
                $sekali = (bool) $baris->is_view_once;

                return (object) [
                    'uuid' => $uuidHex,
                    'alias' => $baris->alias,
                    'kategori' => $baris->kategori_nama,
                    'waktu' => $this->formatWaktu($baris->created_at),
                    'status' => $baris->moderation_status === 'ditandai' ? 'menunggu tinjauan' : $baris->status,
                    'isi' => $sekali ? null : $this->dekripsiTeksAman($baris),
                    'foto_url' => (! $sekali && $baris->foto_path) ? route('aspirasi.foto', $uuidHex) : null,
                    'sekali_lihat' => $sekali,
                    'sudah_dibuka' => (bool) $baris->is_opened,
                    'milik_saya' => hash_equals($pemilik, $baris->owner_tag),
                ];
            });
    }

    public function dekripsiTeksAman(object $baris): string
    {
        if ($baris->ciphertext === null || $baris->iv === null || $baris->mac === null || $baris->wrapped_key === null) {
            return 'Isi tidak tersedia.';
        }

        try {
            $mk = $this->kripto->bukaBungkus([
                'wrapped_key' => $baris->wrapped_key,
                'iv_wrap' => $baris->iv_wrap,
                'mac_wrap' => $baris->mac_wrap,
            ], $baris->uuid);

            return $this->kripto->dekripsi($mk, $baris->uuid, Kripto::TEKS, [
                'iv' => $baris->iv,
                'ciphertext' => $baris->ciphertext,
                'mac' => $baris->mac,
            ]);
        } catch (Throwable) {
            return 'Isi tidak dapat dibaca karena data rusak atau diubah.';
        }
    }

    public function dekripsiFotoPng(object $baris, string $mk): string
    {
        $cipher = Storage::disk(self::DISK)->get($baris->path);

        if ($cipher === null) {
            throw new RuntimeException('Berkas foto tidak ditemukan.');
        }

        $piksel = $this->kripto->dekripsi($mk, $baris->uuid, Kripto::CITRA, [
            'iv' => $baris->iv,
            'ciphertext' => $cipher,
            'mac' => $baris->mac,
        ], pack('NN', $baris->width, $baris->height));

        $gambar = Citra::dariBidang($piksel, (int) $baris->width, (int) $baris->height);

        ob_start();
        imagepng($gambar);

        return (string) ob_get_clean();
    }

    public function ambilFotoPng(string $uuidHex, User $user): string
    {
        $uuidBin = $this->parseUuid($uuidHex);

        $baris = DB::table('aspirations as a')
            ->join('message_keys as k', 'k.aspiration_id', '=', 'a.id')
            ->join('aspiration_images as img', 'img.aspiration_id', '=', 'a.id')
            ->where('a.uuid', $uuidBin)
            ->select([
                'a.uuid',
                'a.owner_tag',
                'a.moderation_status',
                'a.is_view_once',
                'a.expires_at',
                'k.wrapped_key',
                'k.iv_wrap',
                'k.mac_wrap',
                'img.path',
                'img.width',
                'img.height',
                'img.iv',
                'img.mac',
            ])
            ->first();

        abort_if(! $baris || $baris->is_view_once, 404);
        abort_if($baris->expires_at !== null && Carbon::parse($baris->expires_at)->isPast(), 404);

        $boleh = $baris->moderation_status === 'lolos'
            || $user->adalahAdmin()
            || hash_equals($user->penandaPemilik(), $baris->owner_tag);

        abort_unless($boleh, 404);

        $mk = $this->kripto->bukaBungkus([
            'wrapped_key' => $baris->wrapped_key,
            'iv_wrap' => $baris->iv_wrap,
            'mac_wrap' => $baris->mac_wrap,
        ], $baris->uuid);

        return $this->dekripsiFotoPng($baris, $mk);
    }

    public function laporkan(string $uuidHex, User $user, ?string $alasan = null): bool
    {
        $uuidBin = $this->parseUuid($uuidHex);

        $baris = DB::table('aspirations')
            ->where('uuid', $uuidBin)
            ->first(['id', 'owner_tag', 'moderation_status', 'expires_at']);

        abort_if(! $baris || $baris->moderation_status !== 'lolos', 404);
        abort_if($baris->expires_at !== null && Carbon::parse($baris->expires_at)->isPast(), 404);

        $pelapor = $user->penandaPemilik();

        if (hash_equals($pelapor, $baris->owner_tag)) {
            throw AspirasiGagal::ditolak('', 'Kamu tidak dapat melaporkan aspirasimu sendiri.');
        }

        $alasanBersih = trim((string) $alasan);

        return DB::table('reports')->insertOrIgnore([
            'aspiration_id' => $baris->id,
            'reporter_tag' => $pelapor,
            'reason' => $alasanBersih !== '' ? mb_substr($alasanBersih, 0, 100) : 'Dilaporkan pengguna',
        ]) > 0;
    }

    public function parseUuid(string $uuidHex): string
    {
        abort_unless(ctype_xdigit($uuidHex) && strlen($uuidHex) === 32, 404);

        return (string) hex2bin($uuidHex);
    }

    public function formatWaktu(string $waktu): string
    {
        $t = Carbon::parse($waktu)->locale('id');

        if ($t->isYesterday()) {
            return 'Kemarin';
        }

        if ($t->greaterThanOrEqualTo(now()->subDay())) {
            return $t->diffForHumans([
                'short' => true,
                'syntax' => CarbonInterface::DIFF_ABSOLUTE,
                'parts' => 1,
            ]);
        }

        return $t->translatedFormat('j M');
    }
}
