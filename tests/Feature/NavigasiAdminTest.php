<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AspirasiService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NavigasiAdminTest extends TestCase
{
    use RefreshDatabase;

    private const MENU = ['ringkasan', 'aspirasi', 'moderasi', 'pengguna', 'pengaturan'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['camellia.key' => str_repeat('k', 32)]);
    }

    public function test_setiap_tautan_membuka_halaman_sendiri_dan_hanya_satu_menu_aktif(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (self::MENU as $nama) {
            $rute = 'admin.'.$nama;
            $halaman = $this->get(route($rute))->assertOk()->assertViewIs($rute)
                ->assertSee('action="'.route('logout').'"', false)
                ->assertDontSee('dalam antrean');

            $this->assertTrue($halaman->headers->hasCacheControlDirective('no-store'));
            $menu = str($halaman->getContent())->after('data-menu-admin')->before('</nav>');
            $this->assertSame(1, $menu->substrCount('aria-current="page"'));
            $this->assertStringContainsString('href="'.route($rute).'" aria-current="page"', (string) $menu->squish());
            foreach (self::MENU as $tujuan) {
                $this->assertStringContainsString('href="'.route('admin.'.$tujuan).'"', (string) $menu);
            }
        }
    }

    public function test_semua_menu_memerlukan_login_dan_peran_admin(): void
    {
        foreach (self::MENU as $nama) {
            $this->get(route('admin.'.$nama))->assertRedirect(route('login'));
        }

        $this->actingAs(User::factory()->dosen()->create());
        foreach (self::MENU as $nama) {
            $this->get(route('admin.'.$nama))->assertForbidden();
        }
    }

    public function test_badge_dan_tautan_moderasi_sesuai_antrean_dan_pesan_sekali_lihat_tetap_rahasia(): void
    {
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();
        $layanan = app(AspirasiService::class);
        $layanan->kirim($user, 'fasilitas', 'Lampu koridor rusak.');
        $layanan->kirim($user, 'akademik', 'Perlu konfirmasi dari Pak Budi.');
        $layanan->kirim($user, 'akademik', 'Isi privat sekali saja.', sekaliLihat: true);

        $this->actingAs(User::factory()->admin()->create());
        foreach (['ringkasan', 'moderasi'] as $nama) {
            $this->get(route('admin.'.$nama))->assertOk()
                ->assertSee('1 dalam antrean')->assertSee('Perlu konfirmasi dari Pak Budi.')
                ->assertDontSee('Lampu koridor rusak.')->assertDontSee('Isi privat sekali saja.');
        }

        $this->get(route('admin.aspirasi'))->assertOk()
            ->assertSee('Lampu koridor rusak.')->assertSee('Pesan sekali lihat')
            ->assertDontSee('Isi privat sekali saja.')->assertViewHas('hitung', fn ($hitung) => $hitung['semua'] === 3);

        $this->get(route('admin.aspirasi', ['status' => 'diterima', 'cari' => 'Fasilitas']))
            ->assertOk()->assertSee('Lampu koridor rusak.')->assertDontSee('Pak Budi')
            ->assertSee('name="status" value="diterima"', false);
        $this->get(route('admin.aspirasi', ['status' => 'selesai']))->assertSee('Belum ada aspirasi.');

        DB::table('aspirations')->update(['moderation_status' => 'lolos']);
        $this->get(route('admin.moderasi'))->assertDontSee('dalam antrean')->assertSee('Antrean moderasi kosong');
    }

    public function test_pengguna_tersaring_dan_identitas_disamarkan(): void
    {
        $dosen = User::factory()->dosen()->create();
        $mahasiswa = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.pengguna', ['peran' => 'dosen', 'cari' => '0612']))
            ->assertOk()->assertSee($dosen->nomorIndukSamar())->assertDontSee($dosen->nomor_induk)
            ->assertDontSee($mahasiswa->nomorIndukSamar())->assertDontSee($dosen->email)
            ->assertSee('name="peran" value="dosen"', false);
    }

    public function test_pengaturan_tidak_mengklaim_integritas_sebelum_pemeriksaan(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        DB::table('forbidden_words')->insert(['word' => 'contohkata', 'action' => 'tahan']);
        $this->get(route('admin.pengaturan'))->assertOk()->assertSee('contohkata')
            ->assertSee('Belum diperiksa')->assertDontSee('Semua utuh')->assertDontSee('Ada data rusak');

        DB::table('integrity_checks')->insert(['is_intact' => false]);
        $this->get(route('admin.pengaturan'))->assertSee('Ada data rusak');
    }
}
