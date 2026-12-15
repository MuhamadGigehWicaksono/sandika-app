@props(['a', 'terbuka' => false])

@php
    $nama = data_get($a, 'alias', data_get($a, 'nama', ''));
    $kategori = data_get($a, 'kategori.nama', data_get($a, 'kategori'));
    $waktu = data_get($a, 'waktu');
    $isi = data_get($a, 'isi');
    $foto = data_get($a, 'foto_url', data_get($a, 'foto'));
    $status = data_get($a, 'status');
    $sekali = (bool) data_get($a, 'sekali_lihat', false);
    $dibuka = (bool) data_get($a, 'sudah_dibuka', data_get($a, 'dibuka', false));
    $diri = (bool) data_get($a, 'milik_saya', data_get($a, 'diri', false));
    $uuid = data_get($a, 'uuid', data_get($a, 'id'));
@endphp

<article {{ $attributes->class(['kartu', 'space-y-4', 'p-4 sm:p-6']) }}>
    <header class="flex items-start gap-3">
        <x-avatar :nama="$nama" :diri="$diri" />

        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-bold text-tinta">{{ $nama }}</p>
            <p class="text-sm text-redup">{{ $kategori }} · {{ $waktu }}</p>
        </div>

        @if ($status && ! $sekali)
            <x-lencana :status="$status" />
        @endif
    </header>

    @if (! $sekali)
        <p class="text-base leading-relaxed text-tinta">{{ $isi }}</p>

        @if ($foto)
            <img src="{{ $foto }}" alt="Foto aspirasi" loading="lazy"
                 class="aspect-[8/5] w-full rounded-xl object-cover">
        @endif
    @elseif ($diri)
        <div class="rounded-[10px] bg-ungu-muda px-4 py-3">
            <p class="text-sm font-semibold text-ungu-tua">
                Pesan sekali lihatmu · {{ $dibuka ? 'sudah dibuka' : 'belum dibuka' }}
            </p>
        </div>
    @elseif ($terbuka)
        <p class="text-base leading-relaxed text-tinta">{{ $isi }}</p>
        @if ($foto)
            <img src="{{ $foto }}" alt="Foto aspirasi" loading="lazy"
                 class="aspect-[8/5] w-full rounded-xl object-cover">
        @endif
        <p class="text-[13px] text-redup">Pesan ini sudah dihapus dan tidak bisa dibuka lagi.</p>
    @elseif (! $dibuka)
        <div class="menu-aktif flex items-center gap-3 rounded-[10px] px-4 py-3">
            <x-ikon nama="kunci" class="h-5 w-5 text-ungu-tua" />
            <p class="flex-1 text-base font-bold text-ungu-tua">Pesan sekali lihat</p>
            @if ($uuid)
                <form action="{{ route('aspirasi.buka', $uuid) }}" method="post">
                    @csrf
                    <button type="submit" class="tombol-utama tombol-kecil min-h-11 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Buka</button>
                </form>
            @endif
        </div>
    @else
        <div class="rounded-[10px] bg-ungu-muda px-4 py-3">
            <p class="text-sm font-semibold text-ungu-tua">Pesan sudah dibuka</p>
        </div>
    @endif

    @if (! $sekali && ! $diri && $uuid && Route::has('aspirasi.laporkan') && auth()->check() && ! auth()->user()->adalahAdmin())
        <footer class="flex justify-end pt-1">
            <form action="{{ route('aspirasi.laporkan', $uuid) }}" method="post">
                @csrf
                <button type="submit" class="inline-flex min-h-9 cursor-pointer items-center rounded-sm px-2 text-[13px] font-semibold text-redup hover:text-merah focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">Laporkan</button>
            </form>
        </footer>
    @endif
</article>
