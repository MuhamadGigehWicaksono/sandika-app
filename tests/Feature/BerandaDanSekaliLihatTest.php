<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alias;
use App\Services\AspirasiService;
use App\Services\Kripto;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerandaDanSekaliLihatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'camellia.key' => str_repeat('k', 32),
        ]);
        $this->app->forgetInstance(Alias::class);
        $this->app->forgetInstance(Kripto::class);
        Storage::fake('local');
        $this->seed(CategorySeeder::class);
    }

    private function fotoUji(int $w = 120, int $h = 80): UploadedFile
    {
        $g = imagecreatetruecolor($w, $h);
        imagefilledrectangle($g, 0, 0, $w - 1, $h - 1, 0x336699);
        $path = tempnam(sys_get_temp_dir(), 'foto').'.png';
        imagepng($g, $path);

        return new UploadedFile($path, 'bukti.png', 'image/png', null, true);
    }

    public function test_beranda_menampilkan_feed_lolos_dan_menyembunyikan_sekali_lihat(): void
    {
        $penulis = User::factory()->create();
        $pembaca = User::factory()->create();
        $layanan = app(AspirasiService::class);

        $layanan->kirim($penulis, 'fasilitas', 'Lampu taman mati.', $this->fotoUji());
        $layanan->kirim($penulis, 'akademik', 'Untuk Pak Budi.', sekaliLihat: false);
        $layanan->kirim($penulis, 'akademik', 'Rahasia sekali lihat.');
        $layanan->kirim($penulis, 'akademik', 'Isi sangat rahasia.', sekaliLihat: true);

        $respon = $this->actingAs($pembaca)->get(route('beranda'));
        $respon->assertOk()
            ->assertSee('Lampu taman mati.')
            ->assertDontSee('Untuk Pak Budi.')
            ->assertSee('Pesan sekali lihat')
            ->assertDontSee('Isi sangat rahasia.');

        $this->actingAs($penulis)->get(route('beranda', ['tab' => 'saya']))
            ->assertOk()
            ->assertSee('Untuk Pak Budi.')
            ->assertSee('Pesan sekali lihatmu');
    }

    public function test_penyaji_foto_mengembalikan_png_no_store_dan_404_untuk_sekali_lihat(): void
    {
        $penulis = User::factory()->create();
        $pembaca = User::factory()->create();
        $layanan = app(AspirasiService::class);

        $biasa = $layanan->kirim($penulis, 'fasilitas', 'Ada foto.', $this->fotoUji());
        $sekali = $layanan->kirim($penulis, 'fasilitas', 'Foto sekali.', $this->fotoUji(), sekaliLihat: true);

        $res = $this->actingAs($pembaca)->get(route('aspirasi.foto', $biasa['uuid']));
        $res->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertTrue($res->headers->hasCacheControlDirective('no-store'));
        $this->assertStringStartsWith("\x89PNG", $res->getContent());

        $this->actingAs($pembaca)->get(route('aspirasi.foto', $sekali['uuid']))->assertNotFound();
    }

    public function test_buka_sekali_lihat_menampilkan_sekali_lalu_menghapus_permanen(): void
    {
        $penulis = User::factory()->create();
        $pembaca = User::factory()->create();
        $layanan = app(AspirasiService::class);

        $hasil = $layanan->kirim($penulis, 'fasilitas', 'Pesan rahasia dengan foto.', $this->fotoUji(), sekaliLihat: true);
        $uuidBin = hex2bin($hasil['uuid']);
        $barisAwal = DB::table('aspirations')->where('uuid', $uuidBin)->first();
        $fotoPath = DB::table('aspiration_images')->where('aspiration_id', $barisAwal->id)->value('path');
        Storage::disk('local')->assertExists($fotoPath);

        $buka1 = $this->actingAs($pembaca)->post(route('aspirasi.buka', $hasil['uuid']));
        $buka1->assertRedirect(route('beranda'))
            ->assertSessionHas('sekali_lihat', fn ($data) => $data['isi'] === 'Pesan rahasia dengan foto.'
                && str_starts_with((string) $data['foto_url'], 'data:image/png;base64,'));

        $barisAkhir = DB::table('aspirations')->where('uuid', $uuidBin)->first();
        $this->assertTrue((bool) $barisAkhir->is_opened);
        $this->assertNull($barisAkhir->ciphertext);
        $this->assertNull($barisAkhir->iv);
        $this->assertNull($barisAkhir->mac);
        $this->assertSame(0, DB::table('message_keys')->where('aspiration_id', $barisAwal->id)->count());
        $this->assertSame(0, DB::table('aspiration_images')->where('aspiration_id', $barisAwal->id)->count());
        Storage::disk('local')->assertMissing($fotoPath);

        $this->actingAs($pembaca)->post(route('aspirasi.buka', $hasil['uuid']))
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('galat', 'Pesan sudah tidak tersedia.')
            ->assertSessionMissing('sekali_lihat');
    }

    public function test_admin_tidak_boleh_membuka_atau_melaporkan_aspirasi(): void
    {
        $penulis = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $layanan = app(AspirasiService::class);
        $hasil = $layanan->kirim($penulis, 'fasilitas', 'Pesan sekali.', sekaliLihat: true);

        $this->actingAs($admin)->post(route('aspirasi.buka', $hasil['uuid']))->assertForbidden();
        $this->actingAs($admin)->post(route('aspirasi.laporkan', $hasil['uuid']))->assertForbidden();
    }

    public function test_pengguna_dapat_melaporkan_aspirasi_dan_masuk_antrean_moderasi(): void
    {
        $penulis = User::factory()->create();
        $pelapor = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $layanan = app(AspirasiService::class);
        $hasil = $layanan->kirim($penulis, 'fasilitas', 'Konten dilaporkan.');

        $this->actingAs($penulis)->post(route('aspirasi.laporkan', $hasil['uuid']))
            ->assertSessionHas('galat');
        $this->assertDatabaseCount('reports', 0);

        $this->actingAs($pelapor)->postJson(route('api.aspirasi.report', $hasil['uuid']), ['alasan' => 'Spam'])
            ->assertCreated();
        $this->assertDatabaseCount('reports', 1);

        $this->actingAs($admin)->get(route('admin.moderasi'))
            ->assertOk()
            ->assertSee('1 dalam antrean')
            ->assertSee('Spam (1)')
            ->assertSee('Konten dilaporkan.');
    }
}
