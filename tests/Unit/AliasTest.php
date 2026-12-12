<?php

namespace Tests\Unit;

use App\Services\Alias;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AliasTest extends TestCase
{
    private function alias(?string $kunci = null): Alias
    {
        return new Alias($kunci ?? str_repeat('k', 32));
    }

    public function test_alias_deterministik_dan_berformat_hewan_angka(): void
    {
        $a = $this->alias()->untuk(7, 1);

        $this->assertSame($a, $this->alias()->untuk(7, 1));
        $this->assertMatchesRegularExpression('/^[A-Za-z]+-\d{2}$/', $a);
    }

    public function test_alias_berubah_saat_versi_berganti(): void
    {
        $service = $this->alias();
        $semua = array_map(fn ($v) => $service->untuk(7, $v), range(1, 20));

        $this->assertGreaterThan(10, count(array_unique($semua)));
    }

    public function test_kunci_berbeda_menghasilkan_alias_berbeda(): void
    {
        $this->assertNotSame(
            $this->alias(str_repeat('a', 32))->penandaPemilik(1),
            $this->alias(str_repeat('b', 32))->penandaPemilik(1),
        );
    }

    public function test_penanda_pemilik_32_byte_dan_stabil(): void
    {
        $service = $this->alias();

        $this->assertSame(32, strlen($service->penandaPemilik(5)));
        $this->assertSame($service->penandaPemilik(5), $service->penandaPemilik(5));
        $this->assertNotSame($service->penandaPemilik(5), $service->penandaPemilik(6));
    }

    public function test_kunci_bukan_32_byte_ditolak(): void
    {
        $this->expectException(RuntimeException::class);
        new Alias('pendek');
    }
}
