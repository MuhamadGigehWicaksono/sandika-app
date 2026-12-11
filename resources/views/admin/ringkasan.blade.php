@extends('layouts.admin')

@section('judul', 'Ringkasan')

@section('kanan-judul', $tanggal ?? now()->translatedFormat('l, j F Y'))

@section('isi')
    @php
        $nilaiStatistik = [
            ['label' => 'Masuk hari ini', 'kunci' => 'masuk_hari_ini', 'warna' => 'text-tinta'],
            ['label' => 'Belum ditangani', 'kunci' => 'belum_ditangani', 'warna' => 'text-ungu-tua'],
            ['label' => 'Diproses', 'kunci' => 'diproses', 'warna' => 'text-[#5C3A00]'],
            ['label' => 'Selesai', 'kunci' => 'selesai', 'warna' => 'text-[#143F30]'],
        ];
        $terbesar = max(1, collect($perKategori)->max(fn ($baris) => (int) data_get($baris, 'jumlah', 0)));
    @endphp

    <section aria-label="Statistik aspirasi" class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        @foreach ($nilaiStatistik as $stat)
            <article class="kartu-stat min-w-0 border border-garis p-4 sm:p-5">
                <h2 class="text-sm leading-snug text-redup">{{ $stat['label'] }}</h2>
                <p class="mt-1 font-judul text-[40px] leading-none font-bold {{ $stat['warna'] }}">{{ data_get($statistik, $stat['kunci'], 0) }}</p>
            </article>
        @endforeach
    </section>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="kartu min-w-0 p-5 sm:p-6" aria-labelledby="judul-kategori">
            <h2 id="judul-kategori" class="mb-4 font-judul text-xl font-semibold">Per kategori</h2>

            @if (collect($perKategori)->isNotEmpty())
                <ul class="space-y-3">
                    @foreach ($perKategori as $baris)
                        @php($jumlah = (int) data_get($baris, 'jumlah', 0))
                        <li>
                            <div class="mb-1 flex items-baseline justify-between gap-3 text-sm">
                                <span class="min-w-0 break-words">{{ data_get($baris, 'nama') }}</span>
                                <span class="shrink-0 font-bold tabular-nums">{{ $jumlah }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-ungu-muda" role="progressbar" aria-label="{{ data_get($baris, 'nama') }}" aria-valuemin="0" aria-valuemax="{{ $terbesar }}" aria-valuenow="{{ $jumlah }}">
                                <div class="h-full rounded-full bg-[linear-gradient(90deg,#974DE1_0%,#5B4FBD_45%,#168981_100%)]" style="width: {{ min(100, $jumlah / $terbesar * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="py-5 text-sm text-redup">Belum ada data kategori.</p>
            @endif
        </section>

        <section class="kartu min-w-0 p-5 sm:p-6" aria-labelledby="judul-tinjau">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-[#ECE5F6] pb-3">
                <h2 id="judul-tinjau" class="font-judul text-xl font-semibold">Perlu ditinjau</h2>
                <a href="{{ route('admin.moderasi') }}" class="inline-flex min-h-11 items-center rounded-sm px-2 text-sm font-semibold text-ungu-tua underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Lihat semua</a>
            </div>

            @forelse ($perluDitinjau as $butir)
                <article @class(['py-3', 'border-b border-[#ECE5F6]' => ! $loop->last])>
                    <h3 class="text-[13px] font-bold text-[#5C3A00]">{{ data_get($butir, 'alasan') }}</h3>
                    <p class="mt-1 text-[15px] leading-relaxed text-tinta">{{ data_get($butir, 'isi') }}</p>
                </article>
            @empty
                <p class="py-5 text-sm text-redup">Tidak ada aspirasi yang perlu ditinjau.</p>
            @endforelse
        </section>
    </div>
@endsection
