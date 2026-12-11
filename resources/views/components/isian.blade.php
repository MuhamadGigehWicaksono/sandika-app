@props(['nama', 'label', 'nilai' => null, 'tipe' => null, 'atribut' => []])

@php($galat = $errors->first($nama))

<div @class(['space-y-2' => $tipe !== 'hidden'])>
    @if ($tipe !== 'hidden')
        <label for="{{ $nama }}" class="label">{{ $label }}</label>
    @endif

    <input
        id="{{ $nama }}"
        name="{{ $nama }}"
        type="{{ $tipe ?? $attributes->get('type', 'text') }}"
        value="{{ old($nama, $nilai) }}"
        @if ($galat) aria-invalid="true" aria-describedby="{{ $nama }}-galat" @endif
        @foreach ($atribut as $atributNama => $atributNilai) {{ $atributNama }}="{{ $atributNilai }}" @endforeach
        {{ $attributes->except('type')->class(['isian', 'isian-galat' => $galat]) }}
    >

    @error($nama)
        <p id="{{ $nama }}-galat" class="galat">{{ $message }}</p>
    @enderror
</div>
