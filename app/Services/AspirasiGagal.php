<?php

namespace App\Services;

use RuntimeException;

/** Kegagalan kirim aspirasi yang wajar (bukan bug): ditolak moderasi, foto tidak sah, atau terlalu sering. */
final class AspirasiGagal extends RuntimeException
{
    private function __construct(string $pesan, public readonly string $kolom, int $kode)
    {
        parent::__construct($pesan, $kode);
    }

    public static function ditolak(string $kolom, string $pesan): self
    {
        return new self($pesan, $kolom, 422);
    }

    public static function terlaluSering(int $batas): self
    {
        return new self("Kamu sudah mengirim {$batas} aspirasi dalam satu jam terakhir. Coba lagi nanti.", '', 429);
    }
}
