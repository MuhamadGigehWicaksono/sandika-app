@extends('layouts.auth')

@section('judul', 'Masuk')

@section('isi')
    <form action="{{ route('masuk.proses') }}" method="post" class="space-y-4">
        @csrf
        <x-pesan />

        <x-isian nama="identitas" label="NIM/NIDN atau email" placeholder="Masukkan NIM atau email" autocomplete="username" autofocus />

        <x-sandi nama="password" label="Kata sandi" placeholder="Masukkan kata sandi" autocomplete="current-password" />

        <div class="-mt-1">
            <a href="{{ route('lupa') }}" class="tautan inline-flex min-h-11 items-center rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Lupa kata sandi?</a>
        </div>

        <button type="submit" class="tombol-utama w-full cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Masuk</button>
    </form>

    <p class="mt-3 flex min-h-11 flex-wrap items-center justify-center gap-x-1 text-sm text-redup sm:mt-4">
        Belum punya akun?
        <a href="{{ route('daftar') }}" class="tautan inline-flex min-h-11 items-center rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Daftar</a>
    </p>
@endsection
