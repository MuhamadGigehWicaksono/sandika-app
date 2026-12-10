@props(['nama', 'label', 'nilai' => null, 'tipe' => 'text'])

@php($galat = $errors->first($nama))

<div class="space-y-2">
    <label for="{{ $nama }}" class="label">{{ $label }}</label>

    <input
        id="{{ $nama }}"
        name="{{ $nama }}"
        type="{{ $tipe }}"
        value="{{ old($nama, $nilai) }}"
        @if ($galat) aria-invalid="true" aria-describedby="{{ $nama }}-galat" @endif
        {{ $attributes->class(['isian', 'isian-galat' => $galat]) }}
    >

    @error($nama)
        <p id="{{ $nama }}-galat" class="galat">{{ $message }}</p>
    @enderror
</div>
