<?php

namespace Tests\Unit;

use App\Services\HasilModerasi;
use App\Services\Moderasi;
use PHPUnit\Framework\TestCase;

class ModerasiTest extends TestCase
{
    private const KATA = [
        ['word' => 'anjing', 'action' => 'tahan'],
        ['word' => 'goblok', 'action' => 'tahan'],
        ['word' => 'bodoh', 'action' => 'sensor'],
        ['word' => 'bang', 'action' => 'tahan'],
        ['word' => 'dasar tolol', 'action' => 'tahan'],
    ];

    private function periksa(string $teks): HasilModerasi
    {
        return (new Moderasi)->periksa($teks, self::KATA);
    }

    public function test_teks_bersih_lolos_tanpa_perubahan(): void
    {
        $h = $this->periksa('AC di ruang B203 sudah tiga minggu rusak. Sejak 12-12-2026, jam 08.00.');

        $this->assertFalse($h->ditandai);
        $this->assertNull($h->alasan);
        $this->assertSame('AC di ruang B203 sudah tiga minggu rusak. Sejak 12-12-2026, jam 08.00.', $h->teks);
    }

    public function test_kata_tahan_ditandai_dan_teks_asli_tetap(): void
    {
        $h = $this->periksa('Dosennya goblok banget');

        $this->assertTrue($h->ditandai);
        $this->assertSame('Kata ditandai: goblok', $h->alasan);
        $this->assertSame('Dosennya goblok banget', $h->teks);
    }

    public function test_variasi_angka_dan_huruf_berulang_tetap_terdeteksi(): void
    {
        $this->assertTrue($this->periksa('g0bl0k')->ditandai);
        $this->assertTrue($this->periksa('GOBLOOOK')->ditandai);
        $this->assertTrue($this->periksa('4njing')->ditandai);
    }

    public function test_kata_harus_utuh_sehingga_bangkok_tidak_terblokir(): void
    {
        $this->assertFalse($this->periksa('Liburan ke Bangkok bulan depan')->ditandai);
        $this->assertTrue($this->periksa('Bang, tolong ya')->ditandai);
    }

    public function test_angka_murni_tidak_dianggap_huruf(): void
    {
        $this->assertFalse((new Moderasi)->periksa('Ada 50 orang', [['word' => 'so', 'action' => 'tahan']])->ditandai);
    }

    public function test_kata_sensor_disamarkan_dan_pesan_tetap_lolos(): void
    {
        $h = $this->periksa('Kamu bodoh sekali, BODOH!');

        $this->assertFalse($h->ditandai);
        $this->assertSame('Kamu b**** sekali, B****!', $h->teks);
    }

    public function test_frasa_dua_kata_dicocokkan_berurutan(): void
    {
        $this->assertTrue($this->periksa('dasar tolol')->ditandai);
        $this->assertFalse($this->periksa('tolol dasar')->ditandai);
    }

    public function test_identitas_pada_teks_asli_ditandai(): void
    {
        $this->assertSame('Terdeteksi email', $this->periksa('Hubungi rina@mhs.kampus.ac.id ya')->alasan);
        $this->assertSame('Terdeteksi nomor telepon', $this->periksa('WA saya 0812-3456-7890')->alasan);
        $this->assertSame('Terdeteksi nomor telepon', $this->periksa('telp +62 812 3456 7890')->alasan);
        $this->assertSame('Terdeteksi NIM/NIDN', $this->periksa('NIM saya 30602300127')->alasan);
        $this->assertSame('Terdeteksi nama', $this->periksa('Pak Budi sering telat')->alasan);
    }

    public function test_sapaan_tanpa_nama_atau_huruf_kecil_tidak_ditandai(): void
    {
        $this->assertFalse($this->periksa('pak budi sering telat')->ditandai);
        $this->assertFalse($this->periksa('Ibu kantin ramah sekali')->ditandai);
        $this->assertFalse($this->periksa('Bumi itu bulat')->ditandai);
    }

    public function test_daftar_kosong_hanya_memeriksa_identitas(): void
    {
        $h = (new Moderasi)->periksa('goblok', []);

        $this->assertFalse($h->ditandai);
    }
}
