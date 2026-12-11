@extends('layouts.auth')

@section('judul', 'Kata sandi baru')

@section('isi')
    <p class="mb-4 text-sm text-redup">Masukkan kode yang dikirim ke {{ $emailSamar }}.</p>

    <form action="{{ route('sandi.simpan') }}" method="post" class="space-y-4">
        @csrf

        <x-isian nama="identitas" label="" tipe="hidden" :nilai="$identitas" />
        <x-pesan />

        <x-isian nama="kode" label="Kode verifikasi" placeholder="000000" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" class="text-center tracking-[0.3em]" />

        <x-sandi nama="password" label="Kata sandi baru" placeholder="Minimal 8 karakter" autocomplete="new-password" />

        <x-sandi nama="password_confirmation" label="Ulangi kata sandi baru" placeholder="Ketik ulang kata sandi baru" autocomplete="new-password" />

        <button type="submit" class="tombol-utama w-full cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Simpan</button>
    </form>

    <nav aria-label="Pilihan kata sandi" class="mt-2 flex min-h-11 items-center justify-between gap-3 text-sm">
        <form action="{{ route('lupa.kirim') }}" method="post">
            @csrf
            <input type="hidden" name="identitas" value="{{ $identitas }}">
            <button type="submit" class="tautan min-h-11 cursor-pointer rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Kirim ulang kode</button>
        </form>
        <a href="{{ route('login') }}" class="tautan inline-flex min-h-11 items-center rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Batal</a>
    </nav>
@endsection
