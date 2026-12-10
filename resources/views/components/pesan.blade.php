@php
    $berhasil = session('status');
    $galat = session('galat') ?? ($errors->any() ? $errors->first() : null);
@endphp

@if ($berhasil || $galat)
    <div class="space-y-3">
        @if ($berhasil)
            <div class="pesan-berhasil" role="status">
                <x-ikon nama="centang" class="h-5 w-5" />
                <p>{{ $berhasil }}</p>
            </div>
        @endif

        @if ($galat)
            <div class="pesan-galat" role="alert">
                <x-ikon nama="info" class="h-5 w-5" />
                <p>{{ $galat }}</p>
            </div>
        @endif
    </div>
@endif
