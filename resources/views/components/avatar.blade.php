@props(['nama' => '', 'diri' => false])

@php
    $inisial = mb_strtoupper(mb_substr(trim($nama), 0, 1));
    $warna = 'avatar-'.(crc32($nama) % 3);
@endphp

<span {{ $attributes->class(['avatar', $diri ? 'avatar-diri' : $warna]) }} aria-hidden="true">{{ $inisial }}</span>
