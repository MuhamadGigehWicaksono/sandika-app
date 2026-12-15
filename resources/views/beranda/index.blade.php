@extends('layouts.app')

@section('judul', 'Beranda')

@section('isi')
    @php
        $tabAktif = $tab ?? request()->query('tab', 'semua');
        $kategoriAktif = $kategoriAktif ?? request()->query('kategori');
        $sekaliLihat = session('sekali_lihat');

        // PERBAIKAN: pakai Contracts\Pagination\Paginator + items(),
        // bukan Contracts\Pagination\AbstractPaginator (tidak ada).
        $semuaAspirasi = $aspirasi instanceof \Illuminate\Contracts\Pagination\Paginator
            ? collect($aspirasi->items())
            : collect($aspirasi);

        $keArray = static fn ($nilai): array => match (true) {
            is_array($nilai) => $nilai,
            is_object($nilai) && method_exists($nilai, 'toArray') => $nilai->toArray(),
            is_object($nilai) => get_object_vars($nilai),
            default => [],
        };

        $aspirasiTerbuka = null;
        if ($sekaliLihat) {
            $aspirasiDibuka = $semuaAspirasi->first(fn ($item) => data_get($item, 'uuid') === data_get($sekaliLihat, 'uuid'));
            $sumberTerbuka = $aspirasiDibuka
                ? array_merge($keArray($aspirasiDibuka), $keArray($sekaliLihat))
                : $keArray($sekaliLihat);
            $aspirasiTerbuka = array_merge($sumberTerbuka, [
                'sekali_lihat' => true,
                'sudah_dibuka' => true,
            ]);
        }
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 id="judul-beranda" class="font-judul text-[32px] font-bold tracking-tight text-tinta lg:text-[44px]">Beranda</h1>

        <nav aria-label="Aspirasi" class="segmen grid min-h-11 grid-cols-2">
            <a href="{{ request()->fullUrlWithQuery(['tab' => null, 'page' => null]) }}" @if ($tabAktif !== 'saya') aria-current="page" @endif
               @class(['segmen-item min-h-11 px-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'segmen-aktif' => $tabAktif !== 'saya'])>Semua</a>
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'saya', 'page' => null]) }}" @if ($tabAktif === 'saya') aria-current="page" @endif
               @class(['segmen-item min-h-11 px-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'segmen-aktif' => $tabAktif === 'saya'])>Milik saya</a>
        </nav>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_296px] lg:gap-12">
        <section aria-labelledby="judul-beranda" class="min-w-0">
            <nav aria-label="Kategori aspirasi" class="mb-4 flex flex-wrap gap-2.5 sm:mb-5">
                <a href="{{ request()->fullUrlWithQuery(['kategori' => null, 'page' => null]) }}" @if (! $kategoriAktif) aria-current="true" @endif
                   @class(['chip focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'chip-aktif' => ! $kategoriAktif])>Semua</a>
                @foreach ($kategori as $butirKategori)
                    @php
                        $slugKategori = data_get($butirKategori, 'slug');
                        $aktif = $kategoriAktif === $slugKategori;
                    @endphp
                    <a href="{{ request()->fullUrlWithQuery(['kategori' => $slugKategori, 'page' => null]) }}" @if ($aktif) aria-current="true" @endif
                       @class(['chip focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'chip-aktif' => $aktif])>{{ data_get($butirKategori, 'nama') }}</a>
                @endforeach
            </nav>

            <x-pesan />

            @if ($aspirasiTerbuka)
                <x-kartu-aspirasi :a="$aspirasiTerbuka" terbuka class="mb-4 ring-2 ring-ungu/30" />
            @endif

            @if ($semuaAspirasi->isEmpty() && ! $aspirasiTerbuka)
                <section class="kartu p-6 text-center sm:p-8" aria-labelledby="feed-kosong">
                    <h2 id="feed-kosong" class="font-judul text-xl font-bold text-tinta">Belum ada aspirasi</h2>
                    <a href="{{ route('tulis') }}" class="tombol tombol-utama mt-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Tulis aspirasi</a>
                </section>
            @else
                <div class="space-y-4">
                    @foreach ($semuaAspirasi as $butirAspirasi)
                        @continue($sekaliLihat && data_get($butirAspirasi, 'uuid') === data_get($sekaliLihat, 'uuid'))
                        <x-kartu-aspirasi :a="$butirAspirasi" />
                    @endforeach
                </div>

                @if ($aspirasi instanceof \Illuminate\Contracts\Pagination\Paginator && $aspirasi->hasPages())
                    <nav aria-label="Halaman aspirasi" class="mt-5 flex items-center gap-3">
                        @if ($aspirasi->previousPageUrl())
                            <a href="{{ $aspirasi->previousPageUrl() }}" rel="prev" class="tombol-garis focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Sebelumnya</a>
                        @endif
                        @if ($aspirasi->nextPageUrl())
                            <a href="{{ $aspirasi->nextPageUrl() }}" rel="next" class="tombol-garis ml-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Berikutnya</a>
                        @endif
                    </nav>
                @endif
            @endif
        </section>

        <aside class="latar-gelap hidden h-fit rounded-xl p-6 text-white lg:sticky lg:top-24 lg:block" aria-labelledby="promo-beranda">
            <p class="alis mb-4 text-ikon-terang">RUANG KAMPUS</p>
            <h2 id="promo-beranda" class="font-judul text-[30px] leading-tight font-semibold">Tulis dengan nama samaran.</h2>
            <p class="mt-4 text-sm leading-relaxed text-white/85">Tempat mahasiswa dan dosen menyampaikan aspirasi atau keluhan.</p>
        </aside>
    </div>
@endsection