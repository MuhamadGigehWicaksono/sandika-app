<?php

namespace App\Services;

/** Hasil pemeriksaan teks: $teks sudah memuat sensor kata (bila ada), $ditandai berarti perlu ditinjau admin. */
final readonly class HasilModerasi
{
    public function __construct(
        public string $teks,
        public bool $ditandai,
        public ?string $alasan,
    ) {}
}
