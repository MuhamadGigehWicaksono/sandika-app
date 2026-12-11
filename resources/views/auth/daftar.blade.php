@extends('layouts.auth')

@section('judul', 'Daftar')

@section('isi')
    <form action="{{ route('daftar.proses') }}" method="post" class="space-y-4" data-daftar>
        @csrf
        <x-pesan />

        @php($peran = old('peran', 'mahasiswa'))
        <fieldset class="segmen grid w-full grid-cols-2">
            <legend class="sr-only">Pilih peran</legend>
            <label for="peran-mahasiswa" class="segmen-item relative min-h-11 font-bold has-[:checked]:bg-white has-[:checked]:text-ungu-tua has-[:checked]:shadow-sm focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ungu">
                <input id="peran-mahasiswa" type="radio" name="peran" value="mahasiswa" class="peer absolute inset-0 size-full cursor-pointer opacity-0" @checked($peran === 'mahasiswa')>
                <span>Mahasiswa</span>
            </label>
            <label for="peran-dosen" class="segmen-item relative min-h-11 font-bold has-[:checked]:bg-white has-[:checked]:text-ungu-tua has-[:checked]:shadow-sm focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ungu">
                <input id="peran-dosen" type="radio" name="peran" value="dosen" class="peer absolute inset-0 size-full cursor-pointer opacity-0" @checked($peran === 'dosen')>
                <span>Dosen</span>
            </label>
        </fieldset>
        @error('peran')
            <p class="galat">{{ $message }}</p>
        @enderror

        <x-isian nama="nomor_induk" :label="$peran === 'dosen' ? 'NIDN' : 'NIM'" :placeholder="$peran === 'dosen' ? '0612038401' : '30602300127'" :data-label-nomor="$peran === 'dosen' ? 'NIDN' : 'NIM'" :data-placeholder-nomor="$peran === 'dosen' ? '0612038401' : '30602300127'" />

        <x-isian nama="email" label="Email kampus" tipe="email" :placeholder="$peran === 'dosen' ? 'nama@kampus.ac.id' : 'nama@mhs.kampus.ac.id'" autocomplete="email" data-email-mahasiswa="nama@mhs.kampus.ac.id" data-email-dosen="nama@kampus.ac.id" />

        <x-sandi nama="password" label="Kata sandi" placeholder="Minimal 8 karakter" autocomplete="new-password" />

        <div id="kekuatan-sandi" class="flex min-h-5 items-center gap-2" aria-live="polite">
            <div class="grid min-w-0 flex-1 grid-cols-4 gap-1" aria-hidden="true">
                @foreach (range(1, 4) as $batang)
                    <span data-batang class="h-1 rounded-full bg-[#ECE4F8]" data-tingkat="{{ $batang }}"></span>
                @endforeach
            </div>
            <span data-teks class="shrink-0 text-xs text-redup"></span>
        </div>

        <x-sandi nama="password_confirmation" label="Ulangi kata sandi" placeholder="Ketik ulang kata sandi" autocomplete="new-password" />

        <div class="flex min-h-11 items-start gap-3">
            <input id="setuju" name="setuju" type="checkbox" value="1" @checked(old('setuju')) class="mt-1 size-5 shrink-0 cursor-pointer rounded border-[#A79CBB] accent-ungu focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">
            <label for="setuju" class="cursor-pointer text-sm leading-6">Saya setuju dengan pedoman komunitas</label>
        </div>
        @error('setuju')
            <p class="galat">{{ $message }}</p>
        @enderror

        <button type="submit" class="tombol-utama w-full cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Buat akun</button>
    </form>

    <p class="mt-3 flex min-h-11 flex-wrap items-center justify-center gap-x-1 text-sm text-redup sm:mt-4">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="tautan inline-flex min-h-11 items-center rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Masuk</a>
    </p>
@endsection
