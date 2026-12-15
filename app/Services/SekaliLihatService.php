<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pembukaan pesan sekali lihat dalam satu transaksi dengan penguncian baris.
 * Setelah dibuka: kunci pesan, ciphertext, dan berkas foto dihapus permanen.
 */
final class SekaliLihatService
{
    public function __construct(
        private readonly Kripto $kripto,
        private readonly AspirasiService $aspirasi,
    ) {}

    /**
     * @return array{uuid: string, alias: string, kategori: string, waktu: string, isi: string, foto_url: ?string}
     *
     * @throws AspirasiGagal
     */
    public function buka(string $uuidHex): array
    {
        if (! ctype_xdigit($uuidHex) || strlen($uuidHex) !== 32) {
            throw AspirasiGagal::tidakDitemukan();
        }

        $uuidBin = (string) hex2bin($uuidHex);
        $fotoPathHapus = null;

        $hasil = DB::transaction(function () use ($uuidBin, $uuidHex, &$fotoPathHapus) {
            $baris = DB::table('aspirations')
                ->join('categories', 'categories.id', '=', 'aspirations.category_id')
                ->where('aspirations.uuid', $uuidBin)
                ->select([
                    'aspirations.id',
                    'aspirations.uuid',
                    'aspirations.alias',
                    'aspirations.ciphertext',
                    'aspirations.iv',
                    'aspirations.mac',
                    'aspirations.moderation_status',
                    'aspirations.is_view_once',
                    'aspirations.is_opened',
                    'aspirations.expires_at',
                    'aspirations.created_at',
                    'categories.name as kategori_nama',
                ])
                ->lockForUpdate()
                ->first();

            if (! $baris || $baris->moderation_status !== 'lolos') {
                throw AspirasiGagal::tidakDitemukan();
            }

            if ($baris->expires_at !== null && Carbon::parse($baris->expires_at)->isPast()) {
                throw AspirasiGagal::tidakDitemukan();
            }

            if (! $baris->is_view_once) {
                throw AspirasiGagal::ditolak('', 'Aspirasi ini bukan pesan sekali lihat.');
            }

            if ($baris->is_opened) {
                throw AspirasiGagal::sudahDibuka();
            }

            $kunci = DB::table('message_keys')->where('aspiration_id', $baris->id)->first();

            if (! $kunci || $baris->ciphertext === null) {
                throw AspirasiGagal::sudahDibuka();
            }

            try {
                $mk = $this->kripto->bukaBungkus([
                    'wrapped_key' => $kunci->wrapped_key,
                    'iv_wrap' => $kunci->iv_wrap,
                    'mac_wrap' => $kunci->mac_wrap,
                ], $baris->uuid);

                $isi = $this->kripto->dekripsi($mk, $baris->uuid, Kripto::TEKS, [
                    'iv' => $baris->iv,
                    'ciphertext' => $baris->ciphertext,
                    'mac' => $baris->mac,
                ]);

                $foto = DB::table('aspiration_images')->where('aspiration_id', $baris->id)->first();
                $fotoDataUri = null;

                if ($foto) {
                    $foto->uuid = $baris->uuid;
                    $png = $this->aspirasi->dekripsiFotoPng($foto, $mk);
                    $fotoDataUri = 'data:image/png;base64,'.base64_encode($png);
                    $fotoPathHapus = $foto->path;
                }
            } catch (RuntimeException) {
                throw AspirasiGagal::rusak();
            }

            DB::table('message_keys')->where('aspiration_id', $baris->id)->delete();
            DB::table('aspiration_images')->where('aspiration_id', $baris->id)->delete();
            DB::table('aspirations')->where('id', $baris->id)->update([
                'ciphertext' => null,
                'iv' => null,
                'mac' => null,
                'is_opened' => true,
            ]);

            return [
                'uuid' => $uuidHex,
                'alias' => $baris->alias,
                'kategori' => $baris->kategori_nama,
                'waktu' => $this->aspirasi->formatWaktu($baris->created_at),
                'isi' => $isi,
                'foto_url' => $fotoDataUri,
            ];
        });

        if ($fotoPathHapus) {
            Storage::disk('local')->delete($fotoPathHapus);
        }

        return $hasil;
    }
}
