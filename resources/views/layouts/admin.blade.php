@php
    $menu = [
        'ringkasan' => 'Ringkasan',
        'aspirasi' => 'Aspirasi',
        'moderasi' => 'Moderasi',
        'pengguna' => 'Pengguna',
        'pengaturan' => 'Pengaturan',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="latar-halaman min-h-dvh font-sans text-tinta lg:grid lg:grid-cols-[232px_minmax(0,1fr)]">
    <a href="#isi-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-40 focus:rounded-lg focus:bg-white focus:p-3">Lewati ke isi</a>

    <header class="latar-gelap grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-y-2 px-4 pt-3 pb-2 text-white lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col lg:items-stretch lg:gap-6 lg:overflow-y-auto lg:pt-9 lg:pb-6">
        <div class="lg:px-2">
            <x-logo warna="putih" />
            <p class="mt-2 hidden text-xs text-white/75 lg:block">Panel admin</p>
        </div>

        <nav aria-label="Menu admin" class="col-span-2 row-start-2 flex min-w-0 gap-1 overflow-x-auto p-1 [scrollbar-width:none] lg:-mx-1 lg:flex-col lg:overflow-visible">
            @foreach ($menu as $ikon => $label)
                @php($rute = 'admin.'.$ikon)
                @php($aktif = request()->routeIs($rute, $rute.'.*'))
                <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                    @class([
                        'flex min-h-11 shrink-0 items-center gap-3 rounded-lg px-3 text-sm font-semibold whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ikon-terang',
                        'bg-[linear-gradient(90deg,rgba(124,96,224,.38),rgba(14,120,112,.55))]' => $aktif,
                        'hover:bg-white/10' => ! $aktif,
                    ])>
                    <x-ikon :nama="$ikon" class="size-[18px]! text-ikon-terang" />
                    {{ $label }}

                    @if ($ikon === 'moderasi' && $jumlahModerasi > 0)
                        <span class="relative ml-auto grid h-[22px] min-w-[22px] shrink-0 place-items-center rounded-full bg-[#5B3FB3] px-1 text-xs font-bold text-white">
                            {{ $jumlahModerasi }}<span class="sr-only"> dalam antrean</span>
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="col-start-2 row-start-1 lg:mt-auto lg:border-t lg:border-white/25 lg:px-2.5 lg:pt-4">
            <p class="mb-2 hidden text-sm break-all lg:block">{{ $admin }}</p>
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="min-h-11 w-full cursor-pointer rounded-[10px] border border-white/35 px-4 text-sm font-semibold hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ikon-terang">Keluar</button>
            </form>
        </div>
    </header>

    <main id="isi-utama" tabindex="-1" class="min-w-0 p-4 sm:p-6 lg:p-10">
        <div class="mb-6 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 border-b border-[#E2D8F0] pb-4">
            <h1 class="min-w-0 font-judul text-[32px] leading-tight font-bold break-words lg:text-[44px]">@yield('judul')</h1>
            @hasSection('kanan-judul')
                <div class="text-sm text-redup">@yield('kanan-judul')</div>
            @endif
        </div>

        @yield('isi')
    </main>
</body>
</html>
