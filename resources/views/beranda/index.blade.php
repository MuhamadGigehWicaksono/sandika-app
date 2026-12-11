@extends('layouts.app')

@section('judul', 'Beranda')

@section('isi')
    @php
        $tabAktif = $tab ?? request()->query('tab', 'semua');
        $kategoriAktif = $kategoriAktif ?? request()->query('kategori');
        $sekaliLihat = session('sekali_lihat');
        $aspirasiDibuka = null;
        $semuaAspirasi = $aspirasi instanceof \Illuminate\Contracts\Pagination\AbstractPaginator ? $aspirasi->getCollection() : collect($aspirasi);
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 id="judul-beranda" class="font-judul text-[32px] font-bold tracking-tight text-tinta lg:text-[44px]">Beranda</h1>

        <nav aria-label="Aspirasi" class="segmen grid min-h-11 grid-cols-2">
            <a href="{{ request()->fullUrlWithQuery(['tab' => null]) }}" @if ($tabAktif !== 'saya') aria-current="page" @endif
               @class(['segmen-item min-h-11 px-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'bg-white text-ungu-tua shadow-sm' => $tabAktif !== 'saya'])>Semua</a>
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'saya']) }}" @if ($tabAktif === 'saya') aria-current="page" @endif
               @class(['segmen-item min-h-11 px-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'bg-white text-ungu-tua shadow-sm' => $tabAktif === 'saya'])>Milik saya</a>
        </nav>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_296px] lg:gap-12">
        <section aria-labelledby="judul-beranda" class="min-w-0">
            <nav aria-label="Kategori aspirasi" class="mb-4 flex flex-wrap gap-2.5 sm:mb-5">
                <a href="{{ request()->fullUrlWithQuery(['kategori' => null]) }}" @if (! $kategoriAktif) aria-current="true" @endif
                   @class(['chip focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'chip-aktif' => ! $kategoriAktif])>Semua</a>
                @foreach ($kategori as $butirKategori)
                    @php
                        $slugKategori = data_get($butirKategori, 'slug');
                        $aktif = $kategoriAktif === $slugKategori;
                    @endphp
                    <a href="{{ request()->fullUrlWithQuery(['kategori' => $slugKategori]) }}" @if ($aktif) aria-current="true" @endif
                       @class(['chip focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu', 'chip-aktif' => $aktif])>{{ data_get($butirKategori, 'nama') }}</a>
                @endforeach
            </nav>

            <x-pesan />

            @if ($sekaliLihat)
                @php
                    $aspirasiDibuka = $semuaAspirasi->first(fn ($item) => data_get($item, 'uuid') === data_get($sekaliLihat, 'uuid'));
                    $aspirasiTerbuka = $aspirasiDibuka ? array_merge(is_array($aspirasiDibuka) ? $aspirasiDibuka : $aspirasiDibuka->toArray(), ['isi' => data_get($sekaliLihat, 'isi'), 'sekali_lihat' => true, 'sudah_dibuka' => true]) : null;
                @endphp
                @if ($aspirasiTerbuka)
                    <x-kartu-aspirasi :a="$aspirasiTerbuka" terbuka class="mb-4 ring-2 ring-ungu/30" />
                @endif
            @endif

            @if ($semuaAspirasi->isEmpty() && ! $aspirasiDibuka)
                <section class="kartu p-6 text-center sm:p-8" aria-labelledby="feed-kosong">
                    <h2 id="feed-kosong" class="font-judul text-xl font-bold text-tinta">Belum ada aspirasi</h2>
                    <a href="{{ route('tulis') }}" class="tombol-utama mt-4 inline-flex min-h-11 items-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Tulis aspirasi</a>
                </section>
            @else
                <div class="space-y-4">
                    @foreach ($aspirasi as $butirAspirasi)
                        @continue($sekaliLihat && data_get($butirAspirasi, 'uuid') === data_get($sekaliLihat, 'uuid'))
                        @php
                            $kartu = [
                                'nama' => data_get($butirAspirasi, 'alias'),
                                'kategori' => data_get($butirAspirasi, 'kategori'),
                                'waktu' => data_get($butirAspirasi, 'waktu'),
                                'status' => data_get($butirAspirasi, 'status'),
                                'isi' => data_get($butirAspirasi, 'sekali_lihat') ? null : data_get($butirAspirasi, 'isi'),
                                'foto' => data_get($butirAspirasi, 'foto_url'),
                                'sekali_lihat' => data_get($butirAspirasi, 'sekali_lihat'),
                                'dibuka' => data_get($butirAspirasi, 'sudah_dibuka'),
                                'diri' => data_get($butirAspirasi, 'milik_saya'),
                                'id' => data_get($butirAspirasi, 'uuid'),
                            ];
                        @endphp
                        <x-kartu-aspirasi :a="$kartu" />
                    @endforeach
                </div>

                @if ($aspirasi instanceof \Illuminate\Contracts\Pagination\AbstractPaginator)
                    <div class="mt-5">{{ $aspirasi->links() }}</div>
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
