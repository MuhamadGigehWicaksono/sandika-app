@extends('layouts.admin')

@section('judul', 'Moderasi')

@section('isi')
    <x-pesan />

    @forelse ($antrean as $butir)
        <article class="kartu mb-4 p-5 sm:p-6">
            <header class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <span class="lencana lencana-proses">{{ data_get($butir, 'alasan') }}</span>
                <span class="text-[13px] text-redup">{{ data_get($butir, 'waktu') }}</span>
            </header>

            <p class="wrap-anywhere text-base leading-relaxed text-tinta">
                @if (data_get($butir, 'sekali_lihat'))
                    <em class="text-redup">Pesan sekali lihat</em>
                @else
                    {{ data_get($butir, 'isi') }}
                @endif
            </p>
            <p class="mt-2 text-[13px] text-redup">{{ data_get($butir, 'alias') }} · {{ data_get($butir, 'kategori') }}</p>

            @if (Route::has('admin.moderasi.loloskan') || Route::has('admin.moderasi.hapus'))
                <div class="mt-4 grid grid-cols-2 gap-3">
                    @if (Route::has('admin.moderasi.loloskan'))
                        <form action="{{ route('admin.moderasi.loloskan', data_get($butir, 'id')) }}" method="post">
                            @csrf
                            <button type="submit" class="tombol tombol-gelap w-full">Loloskan</button>
                        </form>
                    @endif
                    @if (Route::has('admin.moderasi.hapus'))
                        <form action="{{ route('admin.moderasi.hapus', data_get($butir, 'id')) }}" method="post">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tombol tombol-garis-merah w-full">Hapus</button>
                        </form>
                    @endif
                </div>
            @endif
        </article>
    @empty
        <section class="kartu p-6 text-center sm:p-8">
            <h2 class="font-judul text-xl font-bold text-tinta">Antrean moderasi kosong</h2>
            <p class="mt-2 text-sm text-redup">Semua aspirasi sudah diperiksa.</p>
        </section>
    @endforelse

    <x-halaman-admin :daftar="$antrean" />
@endsection
