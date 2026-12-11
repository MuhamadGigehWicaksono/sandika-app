@extends('layouts.app')

@section('judul', 'Akun')

@section('isi')
    <h1 class="mb-5 font-judul text-[32px] font-bold tracking-tight text-tinta lg:text-[44px]">Akun</h1>

    <div class="max-w-3xl space-y-4">
        <x-pesan />

        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-samaran">
            <div class="flex items-center gap-4">
                <x-avatar :nama="data_get($saya, 'alias')" :diri="true" class="size-16 text-xl" />

                <div class="min-w-0 flex-1">
                    <p class="text-sm text-redup">Nama samaran</p>
                    <h2 id="judul-samaran" class="font-judul text-[26px] leading-tight font-bold text-tinta">{{ data_get($saya, 'alias') }}</h2>
                </div>

                <form action="{{ route('akun.alias') }}" method="post">
                    @csrf
                    <button type="submit" class="tombol tombol-garis">Ganti</button>
                </form>
            </div>
        </section>

        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-sandi">
            <h2 id="judul-sandi" class="mb-4 font-judul text-xl font-semibold text-tinta">Ubah kata sandi</h2>

            <form action="{{ route('akun.sandi') }}" method="post" class="space-y-4">
                @csrf
                @method('PUT')

                <x-sandi nama="sandi_lama" label="Kata sandi saat ini" />
                <x-sandi nama="password" label="Kata sandi baru" />
                <x-sandi nama="password_confirmation" label="Ulangi kata sandi baru" />

                <button type="submit" class="tombol tombol-utama tombol-kecil">Simpan</button>
            </form>
        </section>

        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-data">
            <h2 id="judul-data" class="sr-only">Data akun</h2>

            <dl class="space-y-3 text-[15px]">
                <div class="flex gap-3">
                    <dt class="w-36 shrink-0 text-redup">Jenis akun</dt>
                    <dd class="font-bold text-tinta">{{ data_get($saya, 'peran') === 'dosen' ? 'Dosen' : 'Mahasiswa' }}</dd>
                </div>
                <div class="flex gap-3">
                    <dt class="w-36 shrink-0 text-redup">{{ data_get($saya, 'peran') === 'dosen' ? 'NIDN' : 'NIM' }}</dt>
                    <dd class="font-bold text-tinta">{{ data_get($saya, 'nomor_induk') }}</dd>
                </div>
                <div class="flex gap-3">
                    <dt class="w-36 shrink-0 text-redup">Email</dt>
                    <dd class="font-bold break-all text-tinta">{{ data_get($saya, 'email') }}</dd>
                </div>
            </dl>
        </section>

        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button type="submit" class="tombol tombol-garis w-full !text-ungu-tua">Keluar</button>
        </form>
    </div>
@endsection
