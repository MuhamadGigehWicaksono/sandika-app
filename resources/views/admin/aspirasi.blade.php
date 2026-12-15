@extends('layouts.admin')

@section('judul', 'Aspirasi')

@section('isi')
    <div class="mb-5 flex flex-col gap-3 md:flex-row md:flex-wrap md:items-center md:justify-between">
        <nav aria-label="Saringan status" class="segmen grid grid-cols-2 sm:inline-flex">
            @php
                $saring = [
                    'semua' => 'Semua',
                    'diterima' => 'Diterima',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                ];
            @endphp
            @foreach ($saring as $nilai => $label)
                @php($aktif = ($status ?? 'semua') === $nilai)
                <a href="{{ request()->fullUrlWithQuery(['page' => null, 'status' => $nilai === 'semua' ? null : $nilai]) }}" @if ($aktif) aria-current="page" @endif
                   @class(['segmen-item min-h-11 flex-wrap px-1 text-sm font-semibold sm:px-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'segmen-aktif' => $aktif])>
                    {{ $label }} <span class="ml-1 tabular-nums">{{ data_get($hitung, $nilai, 0) }}</span>
                </a>
            @endforeach
        </nav>

        <form action="{{ route('admin.aspirasi') }}" method="get" class="relative md:w-64">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <label for="cari" class="sr-only">Cari nama samaran atau kategori</label>
            <x-ikon nama="cari" class="pointer-events-none absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-redup" />
            <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Cari" class="isian w-full pl-10">
        </form>
    </div>

    <x-pesan />

    <section class="kartu overflow-hidden" aria-label="Daftar aspirasi">
        <div class="grid grid-cols-[1.1fr_1fr_2fr_0.8fr_0.9fr] gap-4 border-b border-[#ECE5F6] px-5 py-3 text-[13px] font-bold text-redup max-lg:hidden">
            <span>Pengirim</span>
            <span>Kategori</span>
            <span>Isi</span>
            <span>Masuk</span>
            <span>Status</span>
        </div>

        <ul>
            @forelse ($aspirasi as $butir)
                @php($sekali = (bool) data_get($butir, 'sekali_lihat'))
                <li class="grid min-w-0 wrap-anywhere gap-3 border-b border-[#ECE5F6] px-5 py-4 last:border-0 lg:grid-cols-[1.1fr_1fr_2fr_0.8fr_0.9fr] lg:items-center lg:gap-4">
                    <p class="font-bold text-tinta">{{ data_get($butir, 'alias') }}</p>
                    <p class="text-sm text-redup">{{ data_get($butir, 'kategori') }}</p>
                    <p class="line-clamp-2 wrap-anywhere text-[15px] text-tinta">
                        @if ($sekali)
                            <em class="text-redup">Pesan sekali lihat</em>
                        @else
                            {{ data_get($butir, 'isi') }}
                        @endif
                    </p>
                    <p class="text-sm text-redup">{{ data_get($butir, 'waktu') }}</p>
                    @if (Route::has('admin.aspirasi.status'))
                        <form action="{{ route('admin.aspirasi.status', data_get($butir, 'uuid')) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <label for="status-{{ data_get($butir, 'uuid') }}" class="sr-only">Status {{ data_get($butir, 'alias') }}</label>
                            <select id="status-{{ data_get($butir, 'uuid') }}" name="status" class="isian h-9 py-0 text-sm" data-kirim-otomatis>
                                @php($statusSekarang = data_get($butir, 'status'))
                                @foreach (['diterima', 'diproses', 'selesai'] as $pilihan)
                                    @php($tidakSah = ($statusSekarang === 'diterima' && $pilihan === 'selesai') || ($statusSekarang === 'selesai' && $pilihan === 'diterima'))
                                    <option value="{{ $pilihan }}" @selected($statusSekarang === $pilihan) @disabled($tidakSah)>{{ ucfirst($pilihan) }}</option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        <div><x-lencana :status="data_get($butir, 'status')" /></div>
                    @endif
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-redup">Belum ada aspirasi.</li>
            @endforelse
        </ul>
    </section>

    <x-halaman-admin :daftar="$aspirasi" />
@endsection
