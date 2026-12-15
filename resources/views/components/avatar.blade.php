@props(['nama' => '', 'diri' => false])

@php
    $teksNama = trim((string) $nama);
    $inisial = mb_strtoupper(mb_substr($teksNama, 0, 1));
    $warna = 'avatar-'.((crc32($teksNama) & 0x7fffffff) % 3);
@endphp

<span {{ $attributes->class(['avatar', $diri ? 'avatar-diri' : $warna]) }} aria-hidden="true">{{ $inisial }}</span>
