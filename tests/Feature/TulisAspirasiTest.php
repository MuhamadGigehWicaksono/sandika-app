<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alias;
use App\Services\Citra;
use App\Services\Kripto;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ForbiddenWordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TulisAspirasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'camellia.key' => str_repeat('k', 32),
        ]);
        $this->app->forgetInstance(Alias::class);
        $this->app->forgetInstance(Kripto::class);

        Storage::fake('local');
        $this->seed([CategorySeeder::class, ForbiddenWordSeeder::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function mahasiswa(string $nim = '30602300127'): User
    {
        return User::create(['nomor_induk' => $nim, 'email' => $nim.'@mhs.test', 'password' => 'password123', 'peran' => 'mahasiswa'])->refresh();
    }

    private function kirim(User $user, array $isi = []): TestResponse
    {
        return $this->actingAs($user)->post(route('aspirasi.simpan'), $isi + [
            'kategori' => 'fasilitas',
            'isi' => 'AC di ruang B203 sudah tiga minggu rusak.',
        ]);
    }

    private function baris(): object
    {
        return DB::table('aspirations')->latest('id')->first();
    }

    private function bacaTeks(object $a): string
    {
        $kripto = app(Kripto::class);
        $kunci = (array) DB::table('message_keys')->where('aspiration_id', $a->id)->first(['wrapped_key', 'iv_wrap', 'mac_wrap']);
        $mk = $kripto->bukaBungkus($kunci, $a->uuid);

        return $kripto->dekripsi($mk, $a->uuid, Kripto::TEKS, ['iv' => $a->iv, 'ciphertext' => $a->ciphertext, 'mac' => $a->mac]);
    }

    private function fotoUji(int $w = 600, int $h = 400): UploadedFile
    {
        $g = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                imagesetpixel($g, $x, $y, (intdiv($x * 255, $w) << 16) | (intdiv($y * 255, $h) << 8) | (($x * $y) % 256));
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'foto').'.png';
        imagepng($g, $path);

        return new UploadedFile($path, 'bukti.png', 'image/png', null, true);
    }

    public function test_tamu_diarahkan_ke_masuk(): void
    {
        $this->get(route('tulis'))->assertRedirect(route('login'));
        $this->post(route('aspirasi.simpan'), [])->assertRedirect(route('login'));
    }

    public function test_halaman_tulis_memuat_kategori_dengan_slug(): void
    {
        $this->withoutVite()->actingAs($this->mahasiswa())->get(route('tulis'))
            ->assertOk()
            ->assertSee('value="fasilitas"', false)
            ->assertSee('value="akademik"', false);
    }

    public function test_admin_tidak_boleh_menulis(): void
    {
        $admin = User::create(['nomor_induk' => 'admin', 'email' => 'a@sandika.test', 'password' => 'admin12345', 'peran' => 'admin'])->refresh();

        $this->actingAs($admin)->get(route('tulis'))->assertForbidden();
        $this->kirim($admin)->assertForbidden();
        $this->assertSame(0, DB::table('aspirations')->count());
    }

    public function test_aspirasi_teks_tersimpan_terenkripsi_dan_bisa_didekripsi(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user)->assertRedirect(route('beranda'))->assertSessionHas('status', 'Aspirasi terkirim.');

        $a = $this->baris();
        $this->assertNotSame('AC di ruang B203 sudah tiga minggu rusak.', $a->ciphertext);
        $this->assertStringNotContainsString('AC di ruang', $a->ciphertext);
        $this->assertSame('AC di ruang B203 sudah tiga minggu rusak.', $this->bacaTeks($a));
        $this->assertSame('lolos', $a->moderation_status);
        $this->assertSame('diterima', $a->status);
        $this->assertEquals(0, $a->is_view_once);
        $this->assertSame($user->alias(), $a->alias);
        $this->assertSame($user->penandaPemilik(), $a->owner_tag);
        $this->assertFalse(Schema::hasColumn('aspirations', 'user_id'));
        $this->assertSame(0, DB::table('aspiration_images')->count());
    }

    public function test_data_yang_diubah_di_database_terdeteksi(): void
    {
        $this->kirim($this->mahasiswa());
        $a = $this->baris();
        $rusak = $a->ciphertext;
        $rusak[0] = chr(ord($rusak[0]) ^ 1);
        DB::table('aspirations')->where('id', $a->id)->update(['ciphertext' => $rusak]);

        $this->expectException(\RuntimeException::class);
        $this->bacaTeks($this->baris());
    }

    public function test_validasi_kolom(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user, ['kategori' => 'tidak-ada'])->assertSessionHasErrors('kategori');
        $this->kirim($user, ['isi' => ''])->assertSessionHasErrors('isi');
        $this->kirim($user, ['isi' => str_repeat('a', 1001)])->assertSessionHasErrors('isi');
        $this->kirim($user, ['sensor_x' => '2'])->assertSessionHasErrors('sensor_x');
        $this->assertSame(0, DB::table('aspirations')->count());
    }

    public function test_kata_tahan_membuat_aspirasi_ditandai_dan_tetap_tersimpan(): void
    {
        $this->kirim($this->mahasiswa(), ['isi' => 'Dosen itu goblok'])
            ->assertSessionHas('status', 'Aspirasi terkirim. Admin akan meninjaunya sebelum tampil.');

        $a = $this->baris();
        $this->assertSame('ditandai', $a->moderation_status);
        $this->assertSame('Kata ditandai: goblok', $a->moderation_reason);
        $this->assertSame('Dosen itu goblok', $this->bacaTeks($a));
    }

    public function test_kata_sensor_disamarkan_sebelum_enkripsi(): void
    {
        $this->kirim($this->mahasiswa(), ['isi' => 'Jadwalnya bodoh sekali']);

        $a = $this->baris();
        $this->assertSame('lolos', $a->moderation_status);
        $this->assertSame('Jadwalnya b**** sekali', $this->bacaTeks($a));
    }

    public function test_identitas_pada_teks_menandai_aspirasi(): void
    {
        $this->kirim($this->mahasiswa(), ['isi' => 'Hubungi saya di 081234567890']);

        $this->assertSame('Terdeteksi nomor telepon', $this->baris()->moderation_reason);
    }

    public function test_sekali_lihat_yang_perlu_ditinjau_ditolak(): void
    {
        $this->kirim($this->mahasiswa(), ['isi' => 'Dosen itu goblok', 'sekali_lihat' => '1'])
            ->assertSessionHasErrors('isi');

        $this->assertSame(0, DB::table('aspirations')->count());
        $this->assertSame(0, DB::table('submission_log')->count());
    }

    public function test_sekali_lihat_bersih_tersimpan_dengan_penanda(): void
    {
        $this->kirim($this->mahasiswa(), ['sekali_lihat' => '1'])->assertSessionHasNoErrors();

        $a = $this->baris();
        $this->assertEquals(1, $a->is_view_once);
        $this->assertEquals(0, $a->is_opened);
    }

    public function test_batas_lima_kiriman_per_jam(): void
    {
        Carbon::setTestNow('2026-12-09 08:10:00');
        $user = $this->mahasiswa();

        for ($i = 0; $i < 5; $i++) {
            $this->kirim($user)->assertSessionHas('status');
        }

        $this->kirim($user)->assertSessionHas('galat');
        $this->assertSame(5, DB::table('aspirations')->count());

        $lain = $this->mahasiswa('30602300188');
        $this->kirim($lain)->assertSessionHas('status');

        Carbon::setTestNow('2026-12-09 09:01:00');
        $this->kirim($user)->assertSessionHas('status');
        $this->assertSame(7, DB::table('aspirations')->count());
    }

    public function test_foto_disensor_dienkripsi_dan_bisa_dikembalikan(): void
    {
        $foto = $this->fotoUji(600, 400);
        $asli = imagecreatefrompng($foto->getRealPath());

        $this->kirim($this->mahasiswa(), [
            'foto' => $foto,
            'sensor' => '1', 'sensor_x' => '0.5', 'sensor_y' => '0.25', 'sensor_w' => '0.25', 'sensor_h' => '0.5',
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $a = $this->baris();
        $f = DB::table('aspiration_images')->where('aspiration_id', $a->id)->first();

        $this->assertSame(512, $f->width);
        $this->assertSame(341, $f->height);
        Storage::disk('local')->assertExists($f->path);
        $this->assertSame('citra/'.bin2hex($a->uuid).'.bin', $f->path);

        $cipher = Storage::disk('local')->get($f->path);
        $this->assertSame(3 * 512 * 341, strlen($cipher));

        $kripto = app(Kripto::class);
        $kunci = (array) DB::table('message_keys')->where('aspiration_id', $a->id)->first(['wrapped_key', 'iv_wrap', 'mac_wrap']);
        $mk = $kripto->bukaBungkus($kunci, $a->uuid);
        $piksel = $kripto->dekripsi($mk, $a->uuid, Kripto::CITRA, ['iv' => $f->iv, 'ciphertext' => $cipher, 'mac' => $f->mac], pack('NN', 512, 341));

        $hasil = Citra::dariBidang($piksel, 512, 341);

        // Di luar kotak sensor piksel sama dengan foto yang diperkecil; di dalam kotak sudah dipikselasi.
        $kecil = imagecreatetruecolor(512, 341);
        imagecopyresampled($kecil, $asli, 0, 0, 0, 0, 512, 341, imagesx($asli), imagesy($asli));
        $this->assertSame(imagecolorat($kecil, 10, 10), imagecolorat($hasil, 10, 10));
        $this->assertNotSame(imagecolorat($kecil, 300, 150), imagecolorat($hasil, 300, 150));
        $this->assertSame(imagecolorat($hasil, 290, 90), imagecolorat($hasil, 300, 95)); // satu blok 16x16 (mulai x=256,y=85)

        // Cipher tidak mengandung piksel asli.
        $this->assertNotSame(Citra::keBidang($hasil), $cipher);
    }

    public function test_foto_tanpa_sensor_kembali_identik_dengan_foto_diperkecil(): void
    {
        $foto = $this->fotoUji(300, 200);
        $asli = imagecreatefrompng($foto->getRealPath());

        $this->kirim($this->mahasiswa(), ['foto' => $foto])->assertSessionHasNoErrors();

        $a = $this->baris();
        $f = DB::table('aspiration_images')->first();
        $this->assertSame([300, 200], [$f->width, $f->height]);

        $kripto = app(Kripto::class);
        $kunci = (array) DB::table('message_keys')->where('aspiration_id', $a->id)->first(['wrapped_key', 'iv_wrap', 'mac_wrap']);
        $piksel = $kripto->dekripsi($kripto->bukaBungkus($kunci, $a->uuid), $a->uuid, Kripto::CITRA, [
            'iv' => $f->iv, 'ciphertext' => Storage::disk('local')->get($f->path), 'mac' => $f->mac,
        ], pack('NN', 300, 200));

        $this->assertSame(Citra::keBidang($asli), $piksel);
    }

    public function test_berkas_bukan_gambar_ditolak_dan_tidak_menyisakan_data(): void
    {
        $palsu = UploadedFile::fake()->createWithContent('bukti.png', '<?php echo "bukan gambar";');

        $this->kirim($this->mahasiswa(), ['foto' => $palsu])->assertSessionHasErrors('foto');

        $this->assertSame(0, DB::table('aspirations')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_foto_lebih_dari_8_mb_ditolak(): void
    {
        $besar = UploadedFile::fake()->image('besar.png', 100, 100)->size(9000);

        $this->kirim($this->mahasiswa(), ['foto' => $besar])->assertSessionHasErrors('foto');
        $this->assertSame(0, DB::table('aspirations')->count());
    }

    public function test_kegagalan_database_menghapus_berkas_foto(): void
    {
        $user = $this->mahasiswa();
        DB::table('categories')->where('slug', 'fasilitas')->update(['id' => 99]);
        DB::statement('PRAGMA foreign_keys = OFF');
        Schema::drop('message_keys');

        try {
            $this->withoutExceptionHandling()->kirim($user, ['foto' => $this->fotoUji(64, 64)]);
            $this->fail('Seharusnya gagal.');
        } catch (\Throwable) {
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }
}
