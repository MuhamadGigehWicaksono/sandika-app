@extends('layouts.admin')

@section('judul', 'Pengguna')

@section('isi')
    @php
        $adaAksi = Route::has('admin.pengguna.reset') || Route::has('admin.pengguna.aktif');
        $kolom = $adaAksi ? 'lg:grid-cols-[1.4fr_1fr_0.7fr_0.8fr_1.6fr]' : 'lg:grid-cols-4';
        $peranAktif = $peran ?? null;
        $opsi = ['semua' => 'Semua', 'mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen'];
    @endphp

    <div class="mb-5 flex flex-col gap-3 md:flex-row md:flex-wrap md:items-center md:justify-between">
        <nav aria-label="Saringan peran" class="segmen grid grid-cols-3 sm:inline-flex">
            @foreach ($opsi as $nilai => $label)
                @php($aktif = ($nilai === 'semua' && ! $peranAktif) || $peranAktif === $nilai)
                <a href="{{ request()->fullUrlWithQuery(['page' => null, 'peran' => $nilai === 'semua' ? null : $nilai]) }}" @if ($aktif) aria-current="page" @endif
                   @class(['segmen-item min-h-11 flex-wrap px-1 text-sm font-semibold sm:px-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'segmen-aktif' => $aktif])>
                    {{ $label }} <span class="ml-1 tabular-nums">{{ data_get($hitung, $nilai, 0) }}</span>
                </a>
            @endforeach
        </nav>

        <form action="{{ route('admin.pengguna') }}" method="get" class="relative md:w-64">
            @if ($peran)
                <input type="hidden" name="peran" value="{{ $peran }}">
            @endif
            <label for="cari-pengguna" class="sr-only">Cari NIM / NIDN</label>
            <x-ikon nama="cari" class="pointer-events-none absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-redup" />
            <input id="cari-pengguna" name="cari" type="search" value="{{ $cari }}" placeholder="Cari NIM / NIDN" class="isian w-full pl-10">
        </form>
    </div>

    <x-pesan />

    <section class="kartu overflow-hidden" aria-label="Daftar pengguna">
        <div @class(['grid gap-4 border-b border-[#ECE5F6] px-5 py-3 text-[13px] font-bold text-redup max-lg:hidden', $kolom])>
            <span>Nomor induk</span><span>Peran</span><span>Aspirasi</span><span>Status</span>
            @if ($adaAksi)
                <span>Aksi</span>
            @endif
        </div>

        <ul>
            @forelse ($daftarPengguna as $pengguna)
                @php($aktif = (bool) data_get($pengguna, 'aktif'))
                <li @class(['grid gap-3 border-b border-[#ECE5F6] px-5 py-4 last:border-0 lg:items-center lg:gap-4', $kolom])>
                    <p @class(['font-mono text-[13px]', 'text-tinta' => $aktif, 'text-redup' => ! $aktif])>{{ data_get($pengguna, 'nomor_induk') }}</p>
                    <p class="text-sm text-tinta">{{ ucfirst(data_get($pengguna, 'peran')) }}</p>
                    <p class="text-sm tabular-nums text-tinta">{{ data_get($pengguna, 'jumlah_aspirasi') }}</p>
                    <p>
                        @if ($aktif)
                            <span class="lencana lencana-selesai">Aktif</span>
                        @else
                            <span class="lencana bg-ungu-muda text-redup">Nonaktif</span>
                        @endif
                    </p>
                    <div @class(['flex flex-wrap gap-2' => $adaAksi, 'hidden' => ! $adaAksi])>
                        @if (Route::has('admin.pengguna.reset'))
                            <form action="{{ route('admin.pengguna.reset', data_get($pengguna, 'id')) }}" method="post">
                                @csrf
                                <button type="submit" class="tombol tombol-garis tombol-kecil">Reset sandi</button>
                            </form>
                        @endif
                        @if (Route::has('admin.pengguna.aktif'))
                            <form action="{{ route('admin.pengguna.aktif', data_get($pengguna, 'id')) }}" method="post">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="tombol {{ $aktif ? 'tombol-garis-merah' : 'tombol-garis' }} tombol-kecil">
                                    {{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-redup">Belum ada pengguna.</li>
            @endforelse
        </ul>
    </section>

    <x-halaman-admin :daftar="$daftarPengguna" />
@endsection
