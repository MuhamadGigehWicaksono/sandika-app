@extends('layouts.admin')

@section('judul', 'Aspirasi')

@section('isi')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <nav aria-label="Saringan status" class="segmen grid grid-cols-2 sm:inline-flex">
            @php
                $saring = [
                    null => 'Semua',
                    'diterima' => 'Diterima',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                ];
            @endphp
            @foreach ($saring as $nilai => $label)
                @php($aktif = ($status ?? null) === $nilai)
                <a href="{{ request()->fullUrlWithQuery(['status' => $nilai]) }}" @if ($aktif) aria-current="page" @endif
                   @class(['segmen-item min-h-11 px-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'segmen-aktif' => $aktif])>
                    {{ $label }} <span class="ml-1 tabular-nums">{{ data_get($hitung, $nilai ?? 'semua', 0) }}</span>
                </a>
            @endforeach
        </nav>

        <form action="{{ route('admin.aspirasi') }}" method="get" class="relative sm:w-64">
            <label for="cari" class="sr-only">Cari</label>
            <x-ikon nama="cari" class="pointer-events-none absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-redup" />
            <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Cari" class="isian w-full pl-10">
        </form>
    </div>

    <x-pesan />

    <section class="kartu overflow-hidden" aria-label="Daftar aspirasi">
        <div class="hidden grid-cols-[1.1fr_1fr_2fr_0.8fr_0.9fr] gap-4 border-b border-[#ECE5F6] px-5 py-3 text-[13px] font-bold text-redup lg:grid">
            <span>Pengirim</span>
            <span>Kategori</span>
            <span>Isi</span>
            <span>Masuk</span>
            <span>Status</span>
        </div>

        <ul>
            @forelse ($aspirasi as $butir)
                @php($sekali = (bool) data_get($butir, 'sekali_lihat'))
                <li class="grid gap-3 border-b border-[#ECE5F6] px-5 py-4 last:border-0 lg:grid-cols-[1.1fr_1fr_2fr_0.8fr_0.9fr] lg:items-center lg:gap-4">
                    <p class="font-bold text-tinta">{{ data_get($butir, 'alias') }}</p>
                    <p class="text-sm text-redup">{{ data_get($butir, 'kategori') }}</p>
                    <p class="line-clamp-2 text-[15px] text-tinta">
                        @if ($sekali)
                            <em class="text-redup">Pesan sekali lihat</em>
                        @else
                            {{ data_get($butir, 'isi') }}
                        @endif
                    </p>
                    <p class="text-sm text-redup">{{ data_get($butir, 'waktu') }}</p>
                    <form action="{{ route('admin.aspirasi.status', data_get($butir, 'uuid')) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <label for="status-{{ data_get($butir, 'uuid') }}" class="sr-only">Status {{ data_get($butir, 'alias') }}</label>
                        <select id="status-{{ data_get($butir, 'uuid') }}" name="status" class="isian h-9 py-0 text-sm" data-kirim-otomatis>
                            @foreach (['diterima', 'diproses', 'selesai'] as $pilihan)
                                <option value="{{ $pilihan }}" @selected(data_get($butir, 'status') === $pilihan)>{{ ucfirst($pilihan) }}</option>
                            @endforeach
                        </select>
                    </form>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-redup">Belum ada aspirasi.</li>
            @endforelse
        </ul>
    </section>
@endsection
