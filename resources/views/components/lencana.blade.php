@props(['status'])

@php
    $varian = match (mb_strtolower(trim((string) $status))) {
        'diproses', 'tahan', 'menunggu tinjauan' => 'lencana-proses',
        'selesai', 'aktif' => 'lencana-selesai',
        default => 'lencana-netral',
    };
@endphp

<span {{ $attributes->class(['lencana', $varian]) }}>{{ \Illuminate\Support\Str::headline($status) }}</span>
