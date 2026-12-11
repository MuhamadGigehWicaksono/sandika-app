@extends('layouts.auth')

@section('judul', 'Atur ulang kata sandi')

@section('isi')
    <p class="mb-4 text-sm text-redup">Kode verifikasi dikirim ke email kampusmu.</p>

    <form action="{{ route('lupa.kirim') }}" method="post" class="space-y-4">
        @csrf
        <x-pesan />

        <x-isian nama="identitas" label="NIM/NIDN atau email" placeholder="Masukkan NIM atau email" autocomplete="username" autofocus />

        <button type="submit" class="tombol-utama w-full cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Kirim kode</button>
    </form>

    <a href="{{ route('login') }}" class="tautan mt-2 inline-flex min-h-11 items-center rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Kembali ke Masuk</a>
@endsection
