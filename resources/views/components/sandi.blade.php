@props(['nama', 'label'])

@php($galat = $errors->first($nama))

<div class="space-y-2">
    <label for="{{ $nama }}" class="label">{{ $label }}</label>

    <div class="relative">
        <input
            id="{{ $nama }}"
            name="{{ $nama }}"
            type="password"
            @if ($galat) aria-invalid="true" aria-describedby="{{ $nama }}-galat" @endif
            {{ $attributes->class(['isian', 'pr-14', 'isian-galat' => $galat]) }}
        >

        <button
            type="button"
            class="absolute top-1/2 right-1 grid h-11 w-11 -translate-y-1/2 cursor-pointer place-items-center rounded-[10px] text-ungu focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ungu"
            data-lihat-sandi="{{ $nama }}"
            aria-controls="{{ $nama }}"
            aria-label="Tampilkan kata sandi"
            aria-pressed="false"
        >
            <x-ikon nama="mata" class="h-5 w-5" data-mata="buka" />
            <x-ikon nama="mata-tutup" class="hidden h-5 w-5" data-mata="tutup" />
        </button>
    </div>

    @error($nama)
        <p id="{{ $nama }}-galat" class="galat">{{ $message }}</p>
    @enderror
</div>
