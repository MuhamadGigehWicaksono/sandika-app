<?php

namespace App\Services;

use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ForbiddenWordSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Verifikasi integritas MAC seluruh data terenkripsi serta pemulihan data contoh demo.
 */
final class AdminKeamananService
{
    public function __construct(
        private readonly Kripto $kripto,
    ) {}

    /**
     * Memeriksa MAC seluruh kunci pesan, ciphertext teks, dan berkas citra terenkripsi.
     *
     * @return array{utuh: bool, total_aspirasi: int, total_foto: int}
     */
    public function periksaIntegritas(): array
    {
        $semua = DB::table('aspirations as a')
            ->leftJoin('message_keys as k', 'k.aspiration_id', '=', 'a.id')
            ->leftJoin('aspiration_images as img', 'img.aspiration_id', '=', 'a.id')
            ->select([
                'a.id',
                'a.uuid',
                'a.ciphertext',
                'a.iv',
                'a.mac',
                'a.is_view_once',
                'a.is_opened',
                'k.wrapped_key',
                'k.iv_wrap',
                'k.mac_wrap',
                'img.path',
                'img.width',
                'img.height',
                'img.iv as img_iv',
                'img.mac as img_mac',
            ])
            ->get();

        $utuh = true;
        $totalAspirasi = $semua->count();
        $totalFoto = 0;

        foreach ($semua as $baris) {
            if ($baris->is_view_once && $baris->is_opened) {
                $sisa = $baris->ciphertext !== null
                    || $baris->iv !== null
                    || $baris->mac !== null
                    || $baris->wrapped_key !== null
                    || $baris->path !== null;

                if ($sisa) {
                    $utuh = false;
                }

                continue;
            }

            if ($baris->path !== null) {
                $totalFoto++;
            }

            if ($baris->wrapped_key === null || $baris->ciphertext === null || $baris->iv === null || $baris->mac === null) {
                $utuh = false;

                continue;
            }

            try {
                $mk = $this->kripto->bukaBungkus([
                    'wrapped_key' => $baris->wrapped_key,
                    'iv_wrap' => $baris->iv_wrap,
                    'mac_wrap' => $baris->mac_wrap,
                ], $baris->uuid);

                $this->kripto->dekripsi($mk, $baris->uuid, Kripto::TEKS, [
                    'iv' => $baris->iv,
                    'ciphertext' => $baris->ciphertext,
                    'mac' => $baris->mac,
                ]);

                if ($baris->path !== null) {
                    $cipherFoto = Storage::disk('local')->get($baris->path);
                    if ($cipherFoto === null) {
                        $utuh = false;

                        continue;
                    }

                    $this->kripto->dekripsi($mk, $baris->uuid, Kripto::CITRA, [
                        'iv' => $baris->img_iv,
                        'ciphertext' => $cipherFoto,
                        'mac' => $baris->img_mac,
                    ], pack('NN', (int) $baris->width, (int) $baris->height));
                }
            } catch (Throwable) {
                $utuh = false;
            }
        }

        DB::table('integrity_checks')->insert([
            'is_intact' => $utuh,
            'total_aspirations' => $totalAspirasi,
            'total_images' => $totalFoto,
            'checked_at' => now(),
        ]);

        return [
            'utuh' => $utuh,
            'total_aspirasi' => $totalAspirasi,
            'total_foto' => $totalFoto,
        ];
    }

    public function kembalikanDataContoh(): void
    {
        (new CategorySeeder)->run();
        (new ForbiddenWordSeeder)->run();

        $mahasiswa = (User::where('peran', 'mahasiswa')->first() ?? User::firstOrCreate(
            ['email' => 'rina@mhs.kampus.ac.id'],
            ['nomor_induk' => '30602300127', 'password' => 'password123', 'peran' => 'mahasiswa'],
        ))->refresh();

        $dosen = (User::where('peran', 'dosen')->first() ?? User::firstOrCreate(
            ['email' => 'budi@kampus.ac.id'],
            ['nomor_induk' => '0612038401', 'password' => 'password123', 'peran' => 'dosen'],
        ))->refresh();

        $lama = DB::table('aspiration_images')->pluck('path')->all();
        foreach ($lama as $path) {
            Storage::disk('local')->delete($path);
        }

        DB::transaction(function () {
            DB::table('reports')->delete();
            DB::table('aspiration_images')->delete();
            DB::table('message_keys')->delete();
            DB::table('aspirations')->delete();
            DB::table('integrity_checks')->delete();
        });

        $kategori = DB::table('categories')->pluck('id', 'slug');

        $contoh = [
            [
                'penulis' => $mahasiswa,
                'slug' => 'fasilitas',
                'isi' => 'Lampu ruang baca perpustakaan berkedip terus dan AC-nya mati.',
                'status' => 'diterima',
                'moderasi' => 'lolos',
                'alasan' => null,
                'sekali' => false,
                'foto' => true,
                'mundur_menit' => 40,
            ],
            [
                'penulis' => $dosen,
                'slug' => 'kesejahteraan-diri',
                'isi' => 'Terima kasih untuk layanan konseling kampus yang cepat merespons pekan ini.',
                'status' => 'diterima',
                'moderasi' => 'lolos',
                'alasan' => null,
                'sekali' => true,
                'foto' => false,
                'mundur_menit' => 60,
            ],
            [
                'penulis' => $mahasiswa,
                'slug' => 'akademik',
                'isi' => 'Jadwal bimbingan sering berubah mendadak. Mohon diumumkan minimal sehari sebelumnya.',
                'status' => 'diproses',
                'moderasi' => 'lolos',
                'alasan' => null,
                'sekali' => false,
                'foto' => false,
                'mundur_menit' => 180,
            ],
            [
                'penulis' => $dosen,
                'slug' => 'hubungan-dosen-mahasiswa',
                'isi' => 'Mohon mahasiswa memberi kabar jika batal hadir bimbingan.',
                'status' => 'selesai',
                'moderasi' => 'lolos',
                'alasan' => null,
                'sekali' => false,
                'foto' => false,
                'mundur_menit' => 1440,
            ],
            [
                'penulis' => $mahasiswa,
                'slug' => 'akademik',
                'isi' => 'Pak Budi belum membalas pesan terkait jadwal revisi skripsi.',
                'status' => 'diterima',
                'moderasi' => 'ditandai',
                'alasan' => 'Terdeteksi nama',
                'sekali' => false,
                'foto' => false,
                'mundur_menit' => 15,
            ],
        ];

        foreach ($contoh as $item) {
            $this->simpanContoh($item, (int) $kategori[$item['slug']]);
        }
    }

    /** @param array<string, mixed> $item */
    private function simpanContoh(array $item, int $kategoriId): void
    {
        /** @var User $penulis */
        $penulis = $item['penulis'];
        $uuid = random_bytes(16);
        $mk = random_bytes(32);

        $teks = $this->kripto->enkripsi($mk, $uuid, Kripto::TEKS, $item['isi']);
        $kunci = $this->kripto->bungkus($mk, $uuid);

        $citra = null;
        $path = null;
        $lebar = 240;
        $tinggi = 150;

        if ($item['foto']) {
            $piksel = $this->buatFotoContoh($lebar, $tinggi);
            $citra = $this->kripto->enkripsi($mk, $uuid, Kripto::CITRA, $piksel, pack('NN', $lebar, $tinggi));
            $path = 'citra/'.bin2hex($uuid).'.bin';
            Storage::disk('local')->put($path, $citra['ciphertext']);
        }

        DB::transaction(function () use ($penulis, $kategoriId, $uuid, $teks, $kunci, $citra, $path, $lebar, $tinggi, $item) {
            $id = DB::table('aspirations')->insertGetId([
                'uuid' => $uuid,
                'alias' => $penulis->alias(),
                'owner_tag' => $penulis->penandaPemilik(),
                'category_id' => $kategoriId,
                'ciphertext' => $teks['ciphertext'],
                'iv' => $teks['iv'],
                'mac' => $teks['mac'],
                'status' => $item['status'],
                'moderation_status' => $item['moderasi'],
                'moderation_reason' => $item['alasan'],
                'is_view_once' => $item['sekali'],
                'created_at' => now()->subMinutes((int) $item['mundur_menit']),
            ]);

            DB::table('message_keys')->insert(['aspiration_id' => $id] + $kunci);

            if ($citra && $path) {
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
    }

    private function buatFotoContoh(int $lebar, int $tinggi): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        for ($y = 0; $y < $tinggi; $y++) {
            for ($x = 0; $x < $lebar; $x++) {
                $r = 90 + intdiv($x * 110, $lebar);
                $g = 70 + intdiv($y * 120, $tinggi);
                $b = 180 - intdiv($x * 60, $lebar);
                imagesetpixel($gambar, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }
        Citra::sensor($gambar, 80, 40, 80, 70);

        return Citra::keBidang($gambar);
    }
}
