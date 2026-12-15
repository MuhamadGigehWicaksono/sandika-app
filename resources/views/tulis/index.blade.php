@extends('layouts.app')

@section('judul', 'Tulis')

@section('isi')
    <h1 class="mb-5 font-judul text-[32px] font-bold tracking-tight text-tinta lg:text-[44px]">Tulis aspirasi</h1>

    <form action="{{ route('aspirasi.simpan') }}" method="post" enctype="multipart/form-data" class="kartu max-w-3xl space-y-6 p-5 sm:p-6">
        @csrf
        <x-pesan />

        <fieldset>
            <legend class="label mb-2">Kategori</legend>
            <div class="flex flex-wrap gap-2.5">
                @foreach ($kategori as $butir)
                    @php($slug = data_get($butir, 'slug'))
                    <label class="relative">
                        <input type="radio" name="kategori" value="{{ $slug }}" class="chip-radio sr-only" @checked(old('kategori') ? old('kategori') === $slug : $loop->first) required>
                        <span class="chip">{{ data_get($butir, 'nama') }}</span>
                    </label>
                @endforeach
            </div>
            @error('kategori')
                <p class="galat mt-2">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="isi" class="label mb-2">Aspirasi</label>
            <textarea id="isi" name="isi" rows="6" maxlength="1000" required
                      class="isian min-h-[150px] w-full resize-y" data-hitung data-maks="1000"
                      @error('isi') aria-invalid="true" aria-describedby="isi-galat" @enderror>{{ old('isi') }}</textarea>
            @error('isi')
                <p id="isi-galat" class="galat mt-2">{{ $message }}</p>
            @enderror
            <div class="mt-2 flex items-center justify-between gap-3 text-[13px] text-redup">
                <span>Tampil sebagai {{ data_get($saya, 'alias') }}</span>
                <span data-hitung-teks>{{ mb_strlen(old('isi', '')) }}/1000</span>
            </div>
        </div>

        <div data-foto>
            <div data-foto-kosong>
                <label for="foto" class="tombol tombol-garis cursor-pointer">
                    <x-ikon nama="foto" class="h-5 w-5" />
                    Tambah foto
                </label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png" class="sr-only" data-foto-input>
            </div>

            <div data-foto-pratinjau hidden>
                <div class="relative overflow-hidden rounded-xl bg-ungu-muda">
                    <canvas data-foto-kanvas class="block w-full"></canvas>

                    <div data-sensor-kotak hidden
                         class="absolute cursor-move border-2 border-dashed border-white shadow-[0_0_0_9999px_rgba(32,23,53,.12)] touch-none"
                         role="group" aria-label="Area sensor wajah" tabindex="0">
                        <span data-sensor-ubah class="absolute -right-1 -bottom-1 size-5 cursor-nwse-resize rounded-sm bg-white/90"></span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-bold text-tinta">Sensor wajah</p>
                        <p class="text-[13px] text-redup">Geser kotak ke wajah</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" name="sensor" value="1" class="saklar-input sr-only" data-sensor checked>
                        <span class="saklar"></span>
                    </label>
                </div>

                <button type="button" data-hapus-foto class="tombol tombol-garis mt-3">
                    <x-ikon nama="silang" class="h-4 w-4" />
                    Hapus foto
                </button>
            </div>

            <p data-foto-galat hidden class="galat mt-2"></p>

            @foreach (['x', 'y', 'w', 'h'] as $kunci)
                <input type="hidden" name="sensor_{{ $kunci }}" value="">
            @endforeach
        </div>

        <div class="border-t border-[#ECE5F6] pt-5">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-base font-bold text-tinta">Sekali lihat</p>
                    <p class="text-sm text-redup">Terhapus setelah dibuka</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" name="sekali_lihat" value="1" class="saklar-input sr-only" @checked(old('sekali_lihat'))>
                    <span class="saklar"></span>
                </label>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4">
            <p class="inline-flex items-center gap-2 text-[13px] text-redup">
                <x-ikon nama="kunci" class="h-4 w-4" />
                Terenkripsi
            </p>
            <button type="submit" class="tombol tombol-utama w-[170px]">Kirim</button>
        </div>
    </form>
@endsection
