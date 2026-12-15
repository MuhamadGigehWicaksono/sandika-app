<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alias;
use App\Services\Kripto;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LabCamelliaTest extends TestCase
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
    }

    private function fotoUji(int $w = 128, int $h = 96): UploadedFile
    {
        $g = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                imagesetpixel($g, $x, $y, (intdiv($x * 255, $w) << 16) | (intdiv($y * 255, $h) << 8) | 90);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'lab').'.png';
        imagepng($g, $path);

        return new UploadedFile($path, 'lab.png', 'image/png', null, true);
    }

    public function test_tamu_ditolak_di_endpoint_lab(): void
    {
        $this->postJson(route('api.lab.teks'), ['teks' => 'uji'])->assertUnauthorized();
        $this->postJson(route('api.lab.citra'), [])->assertUnauthorized();
    }

    public function test_lab_teks_mengenkripsi_tanpa_menyimpan_data_atau_menulis_plaintext_ke_log(): void
    {
        $user = User::factory()->create();
        $plaintext = 'Kalimat rahasia lab Camellia 12345';
        $logPesan = [];
        Log::listen(function ($event) use (&$logPesan) {
            $logPesan[] = $event->message;
        });

        $res = $this->actingAs($user)->postJson(route('api.lab.teks'), ['teks' => $plaintext]);

        $res->assertOk()
            ->assertJsonPath('algoritma', 'Camellia-256-CTR + HMAC-SHA256')
            ->assertJsonPath('hasil_dekripsi', $plaintext)
            ->assertJsonPath('mac_menolak_ubah_byte', true)
            ->assertJsonPath('panjang_byte', strlen($plaintext));

        $this->assertDatabaseCount('aspirations', 0);
        foreach ($logPesan as $pesan) {
            $this->assertStringNotContainsString($plaintext, $pesan);
        }
    }

    public function test_lab_citra_menghitung_metrik_pcd_dan_tidak_menyimpan_berkas(): void
    {
        $user = User::factory()->create();

        $res = $this->actingAs($user)->postJson(route('api.lab.citra'), [
            'foto' => $this->fotoUji(),
            'sensor' => '1',
            'sensor_x' => '0.25',
            'sensor_y' => '0.25',
            'sensor_w' => '0.5',
            'sensor_h' => '0.5',
        ]);

        $res->assertOk()
            ->assertJsonPath('lebar', 128)
            ->assertJsonPath('tinggi', 96)
            ->assertJsonPath('mse_dekripsi', 0)
            ->assertJsonPath('mac_menolak_ubah_byte', true)
            ->assertJsonPath('mac_menolak_kunci_salah', true);

        $json = $res->json();
        $this->assertCount(256, $json['histogram']['ctr']['r']);
        $this->assertGreaterThan(7.8, $json['entropi']['ctr']);
        $this->assertGreaterThan(0.9, $json['korelasi']['asli']['mendatar']);
        $this->assertLessThan(0.15, abs($json['korelasi']['ctr']['mendatar']));
        $this->assertGreaterThan(98.0, $json['npcr_persen']);
        $this->assertGreaterThan(30.0, $json['uaci_persen']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_batas_unggah_8mb_dan_log_bebas_plaintext_aspirasi(): void
    {
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();
        $pembaca = User::factory()->create();

        $logPesan = [];
        Log::listen(function ($event) use (&$logPesan) {
            $logPesan[] = $event->message.' '.json_encode($event->context);
        });

        // Batas tepat 8 MB (8192 KB) harus ditolak bila melebihi 8192 KB.
        $terlaluBesar = UploadedFile::fake()->image('besar.png', 100, 100)->size(8193);
        $this->actingAs($user)->post(route('aspirasi.simpan'), [
            'kategori' => 'fasilitas',
            'isi' => 'Uji batas unggah.',
            'foto' => $terlaluBesar,
        ])->assertSessionHasErrors('foto');

        $teksRahasia = 'Aspirasi rahasia tidak boleh bocor ke log.';
        $this->actingAs($user)->post(route('aspirasi.simpan'), [
            'kategori' => 'fasilitas',
            'isi' => $teksRahasia,
            'sekali_lihat' => '1',
        ])->assertSessionHas('status');

        $uuid = bin2hex(DB::table('aspirations')->latest('id')->value('uuid'));
        $this->actingAs($pembaca)->post(route('aspirasi.buka', $uuid))->assertRedirect(route('beranda'));

        foreach ($logPesan as $pesan) {
            $this->assertStringNotContainsString($teksRahasia, $pesan);
        }
    }
}
