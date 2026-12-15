@props(['daftar'])

@if ($daftar instanceof \Illuminate\Contracts\Pagination\Paginator && $daftar->hasPages())
    <nav aria-label="Halaman daftar" class="mt-5 flex items-center gap-3">
        @if ($daftar->previousPageUrl())
            <a href="{{ $daftar->previousPageUrl() }}" rel="prev" class="tombol-garis focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Sebelumnya</a>
        @endif
        @if ($daftar->nextPageUrl())
            <a href="{{ $daftar->nextPageUrl() }}" rel="next" class="tombol-garis ml-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Berikutnya</a>
        @endif
    </nav>
@endif
