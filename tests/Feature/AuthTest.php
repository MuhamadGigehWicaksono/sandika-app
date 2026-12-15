<?php

namespace Tests\Feature;

use App\Mail\KodeSandi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['camellia.key' => str_repeat('k', 32)]);
    }

    private function dataDaftar(array $ubah = []): array
    {
        return array_merge([
            'peran' => 'mahasiswa',
            'nomor_induk' => '30602300127',
            'email' => 'Rina@mhs.kampus.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'setuju' => '1',
        ], $ubah);
    }

    // ----- Daftar -----

    public function test_daftar_berhasil_menyimpan_hash_dan_email_huruf_kecil(): void
    {
        $this->post(route('daftar.proses'), $this->dataDaftar())->assertRedirect(route('login'));

        $user = User::firstWhere('nomor_induk', '30602300127');
        $this->assertSame('rina@mhs.kampus.ac.id', $user->email);
        $this->assertSame('mahasiswa', $user->peran);
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_daftar_tidak_bisa_menjadi_admin(): void
    {
        $this->post(route('daftar.proses'), $this->dataDaftar(['peran' => 'admin']))->assertSessionHasErrors('peran');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_daftar_menolak_duplikat_dan_data_buruk(): void
    {
        User::factory()->create(['nomor_induk' => '30602300127', 'email' => 'rina@mhs.kampus.ac.id']);

        $this->post(route('daftar.proses'), $this->dataDaftar())->assertSessionHasErrors(['nomor_induk', 'email']);
        $this->post(route('daftar.proses'), $this->dataDaftar(['nomor_induk' => 'abc', 'password' => 'pendek', 'password_confirmation' => 'beda', 'setuju' => null]))
            ->assertSessionHasErrors(['nomor_induk', 'password', 'setuju']);
    }

    // ----- Masuk / keluar -----

    public function test_masuk_dengan_nim_dan_dengan_email(): void
    {
        $user = User::factory()->create(['nomor_induk' => '30602300127', 'email' => 'rina@mhs.kampus.ac.id']);

        $this->post(route('masuk.proses'), ['identitas' => '30602300127', 'password' => 'password123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('masuk.proses'), ['identitas' => 'RINA@mhs.kampus.ac.id', 'password' => 'password123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_masuk_gagal_pesan_sama_untuk_akun_tak_ada_dan_sandi_salah(): void
    {
        User::factory()->create(['nomor_induk' => '30602300127']);

        $a = $this->post(route('masuk.proses'), ['identitas' => '30602300127', 'password' => 'salah-salah']);
        $b = $this->post(route('masuk.proses'), ['identitas' => '99999999999', 'password' => 'salah-salah']);

        $this->assertGuest();
        $this->assertSame($a->getSession()->get('galat'), $b->getSession()->get('galat'));
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        User::factory()->nonaktif()->create(['nomor_induk' => '30602300127']);

        $this->post(route('masuk.proses'), ['identitas' => '30602300127', 'password' => 'password123'])
            ->assertSessionHas('galat');
        $this->assertGuest();
    }

    public function test_masuk_dibatasi_setelah_lima_kegagalan(): void
    {
        User::factory()->create(['nomor_induk' => '30602300127']);

        foreach (range(1, 5) as $i) {
            $this->post(route('masuk.proses'), ['identitas' => '30602300127', 'password' => 'salah-salah']);
        }

        // Sandi benar pun ditolak selama dibatasi.
        $this->post(route('masuk.proses'), ['identitas' => '30602300127', 'password' => 'password123']);
        $this->assertGuest();
    }

    public function test_admin_diarahkan_ke_ringkasan_dan_pengguna_biasa_dilarang(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->create();

        $this->post(route('masuk.proses'), ['identitas' => 'admin@sandika.test', 'password' => 'password123'])
            ->assertRedirect(route('admin.ringkasan'));
        $this->actingAs($admin)->get(route('admin.ringkasan'))->assertOk();

        $this->actingAs($mahasiswa)->get(route('admin.ringkasan'))->assertForbidden();
    }

    public function test_tamu_diarahkan_dan_pengguna_masuk_tidak_melihat_form_masuk(): void
    {
        $this->get(route('akun'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('beranda'));
    }

    public function test_pengguna_yang_dinonaktifkan_saat_sesi_berjalan_dikeluarkan(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('beranda'))->assertOk();

        $user->update(['aktif' => false]);

        $this->get(route('beranda'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ----- Lupa sandi -----

    private function mintaKode(string $identitas): ?string
    {
        Mail::fake();
        $this->post(route('lupa.kirim'), ['identitas' => $identitas])->assertRedirect(route('sandi.baru'));

        $kode = null;
        Mail::assertSent(KodeSandi::class, function (KodeSandi $m) use (&$kode) {
            $kode = $m->kode;

            return true;
        });

        return $kode;
    }

    public function test_alur_lupa_sandi_lengkap(): void
    {
        $user = User::factory()->create(['nomor_induk' => '30602300127']);
        $kode = $this->mintaKode('30602300127');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);
        $this->get(route('sandi.baru'))->assertOk();

        $this->post(route('sandi.simpan'), [
            'identitas' => '30602300127', 'kode' => $kode,
            'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);

        // Kode tidak bisa dipakai dua kali.
        $this->post(route('sandi.simpan'), [
            'identitas' => '30602300127', 'kode' => $kode,
            'password' => 'lain12345', 'password_confirmation' => 'lain12345',
        ])->assertSessionHas('galat');
    }

    public function test_kode_salah_ditolak_dan_dibatasi(): void
    {
        User::factory()->create(['nomor_induk' => '30602300127']);
        $kode = $this->mintaKode('30602300127');
        $salah = $kode === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $i) {
            $this->post(route('sandi.simpan'), [
                'identitas' => '30602300127', 'kode' => $salah,
                'password' => 'baru12345', 'password_confirmation' => 'baru12345',
            ])->assertSessionHas('galat');
        }

        // Percobaan ke-6 dengan kode benar tetap gagal dan kode dihapus.
        $this->post(route('sandi.simpan'), [
            'identitas' => '30602300127', 'kode' => $kode,
            'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHas('galat');
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        $user = User::factory()->create(['nomor_induk' => '30602300127']);
        $kode = $this->mintaKode('30602300127');
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(16)]);

        $this->post(route('sandi.simpan'), [
            'identitas' => '30602300127', 'kode' => $kode,
            'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHas('galat');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_lupa_sandi_tidak_membocorkan_akun_yang_tidak_ada(): void
    {
        Mail::fake();

        $this->post(route('lupa.kirim'), ['identitas' => 'tidak-ada@x.id'])
            ->assertRedirect(route('sandi.baru'))
            ->assertSessionHas('status');
        Mail::assertNothingSent();
        $this->get(route('sandi.baru'))->assertOk();
    }

    // ----- Akun -----

    public function test_ganti_alias_menaikkan_versi_tanpa_mengubah_penanda_pemilik(): void
    {
        $user = User::factory()->create();
        $penanda = $user->penandaPemilik();

        $this->actingAs($user)->post(route('akun.alias'))->assertSessionHas('status');

        $this->assertSame(2, $user->fresh()->alias_versi);
        $this->assertSame($penanda, $user->fresh()->penandaPemilik());
    }

    public function test_ganti_sandi_memerlukan_sandi_lama_yang_benar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('akun.sandi'), [
            'sandi_lama' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('sandi_lama');

        $this->put(route('akun.sandi'), [
            'sandi_lama' => 'password123', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_halaman_akun_menampilkan_alias_dan_data_tersamar(): void
    {
        $user = User::factory()->create(['nomor_induk' => '30602300127', 'email' => 'rina@mhs.kampus.ac.id']);

        $this->actingAs($user)->get(route('akun'))
            ->assertOk()
            ->assertSee($user->alias())
            ->assertSee('3060****127')
            ->assertSee('r***@mhs.kampus.ac.id')
            ->assertDontSee('30602300127');
    }
}
