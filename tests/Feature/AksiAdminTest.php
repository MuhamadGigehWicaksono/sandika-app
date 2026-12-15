<?php

namespace Tests\Feature;

use App\Mail\KodeSandi;
use App\Models\User;
use App\Services\Alias;
use App\Services\AspirasiService;
use App\Services\Kripto;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ForbiddenWordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AksiAdminTest extends TestCase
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
        $this->seed([CategorySeeder::class, ForbiddenWordSeeder::class]);
    }

    private function fotoUji(): UploadedFile
    {
        $g = imagecreatetruecolor(80, 60);
        imagefilledrectangle($g, 0, 0, 79, 59, 0x4488AA);
        $path = tempnam(sys_get_temp_dir(), 'foto').'.png';
        imagepng($g, $path);

        return new UploadedFile($path, 'bukti.png', 'image/png', null, true);
    }

    public function test_ubah_status_mengikuti_urutan_dan_mengembalikan_409_bila_melompat(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $hasil = app(AspirasiService::class)->kirim($user, 'fasilitas', 'AC mati.');
        $uuid = $hasil['uuid'];

        $this->actingAs($user)->patch(route('admin.aspirasi.status', $uuid), ['status' => 'diproses'])
            ->assertForbidden();

        // Diterima -> Selesai tidak diperbolehkan (409).
        $this->actingAs($admin)->patch(route('admin.aspirasi.status', $uuid), ['status' => 'selesai'])
            ->assertStatus(409);

        // Diterima -> Diproses -> Selesai sah.
        $this->patch(route('admin.aspirasi.status', $uuid), ['status' => 'diproses'])
            ->assertSessionHas('status');
        $this->patch(route('admin.aspirasi.status', $uuid), ['status' => 'selesai'])
            ->assertSessionHas('status');

        // Selesai -> Diterima tidak diperbolehkan (409).
        $this->patch(route('admin.aspirasi.status', $uuid), ['status' => 'diterima'])
            ->assertStatus(409);

        // Selesai -> Diproses sah.
        $this->patch(route('admin.aspirasi.status', $uuid), ['status' => 'diproses'])
            ->assertSessionHas('status');
        $this->assertSame('diproses', DB::table('aspirations')->where('uuid', hex2bin($uuid))->value('status'));
    }

    public function test_moderasi_loloskan_dan_hapus_beserta_berkas_foto(): void
    {
        $user = User::factory()->create();
        $pelapor = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $layanan = app(AspirasiService::class);

        $a1 = $layanan->kirim($user, 'akademik', 'Untuk Pak Budi.');
        $a2 = $layanan->kirim($user, 'fasilitas', 'Lampu rusak.', $this->fotoUji());
        $layanan->laporkan($a2['uuid'], $pelapor, 'Tidak pantas');

        $id1 = DB::table('aspirations')->where('uuid', hex2bin($a1['uuid']))->value('id');
        $id2 = DB::table('aspirations')->where('uuid', hex2bin($a2['uuid']))->value('id');
        $pathFoto = DB::table('aspiration_images')->where('aspiration_id', $id2)->value('path');

        $this->actingAs($admin)->post(route('admin.moderasi.loloskan', $id1))
            ->assertSessionHas('status');
        $this->assertSame('lolos', DB::table('aspirations')->where('id', $id1)->value('moderation_status'));

        $this->delete(route('admin.moderasi.hapus', $id2))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('aspirations', ['id' => $id2]);
        $this->assertDatabaseMissing('reports', ['aspiration_id' => $id2]);
        Storage::disk('local')->assertMissing($pathFoto);
    }

    public function test_pengguna_reset_sandi_mengirim_kodesandi_dan_ubah_aktif(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.pengguna.reset', $user->id))
            ->assertSessionHas('status');

        $kode = null;
        Mail::assertSent(KodeSandi::class, function (KodeSandi $mail) use (&$kode) {
            $kode = $mail->kode;

            return true;
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);
        $token = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertTrue(Hash::check($kode, $token));

        $this->patch(route('admin.pengguna.aktif', $user->id))->assertSessionHas('status');
        $this->assertFalse($user->fresh()->aktif);

        $this->patch(route('admin.pengguna.aktif', $user->id))->assertSessionHas('status');
        $this->assertTrue($user->fresh()->aktif);

        // Admin tidak bisa dimodifikasi dari endpoint ini.
        $this->post(route('admin.pengguna.reset', $admin->id))->assertForbidden();
        $this->patch(route('admin.pengguna.aktif', $admin->id))->assertForbidden();
    }

    public function test_kelola_kata_terlarang_tambah_tolak_duplikat_dan_hapus(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.kata.simpan'), ['kata' => '  KurangAjar ', 'tindakan' => 'tahan'])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('forbidden_words', ['word' => 'kurangajar', 'action' => 'tahan']);

        $this->post(route('admin.kata.simpan'), ['kata' => 'kurangajar', 'tindakan' => 'sensor'])
            ->assertSessionHasErrors('kata');

        $id = DB::table('forbidden_words')->where('word', 'kurangajar')->value('id');
        $this->delete(route('admin.kata.hapus', $id))->assertSessionHas('status');
        $this->assertDatabaseMissing('forbidden_words', ['id' => $id]);
    }

    public function test_periksa_integritas_dan_kembalikan_data_contoh(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.data-contoh'))->assertSessionHas('status');
        $this->assertSame(5, DB::table('aspirations')->count());
        $this->assertSame(1, DB::table('aspiration_images')->count());

        $this->post(route('admin.integritas'))->assertSessionHas('status');
        $cekUtuh = DB::table('integrity_checks')->latest('id')->first();
        $this->assertTrue((bool) $cekUtuh->is_intact);
        $this->assertSame(5, (int) $cekUtuh->total_aspirations);
        $this->assertSame(1, (int) $cekUtuh->total_images);

        // Rusak 1 byte ciphertext di database.
        $pertama = DB::table('aspirations')->whereNotNull('ciphertext')->first();
        $rusak = $pertama->ciphertext;
        $rusak[0] = chr(ord($rusak[0]) ^ 1);
        DB::table('aspirations')->where('id', $pertama->id)->update(['ciphertext' => $rusak]);

        $this->post(route('admin.integritas'))->assertSessionHas('galat');
        $cekRusak = DB::table('integrity_checks')->latest('id')->first();
        $this->assertFalse((bool) $cekRusak->is_intact);

        // Pulihkan ulang lewat data contoh -> kembali utuh.
        $this->post(route('admin.data-contoh'))->assertSessionHas('status');
        $this->post(route('admin.integritas'))->assertSessionHas('status');
    }
}
