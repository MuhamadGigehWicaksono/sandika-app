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

    <header class="latar-gelap grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-y-2 px-4 pt-[max(12px,env(safe-area-inset-top))] pb-2 text-white lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col lg:items-stretch lg:gap-6 lg:overflow-y-auto lg:pt-9 lg:pb-6">
        <div class="lg:px-2">
            <a href="{{ route('admin.ringkasan') }}" aria-label="SANDIKA — Ringkasan admin"
               class="inline-flex min-h-11 items-center rounded-lg align-middle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ikon-terang">
                <x-logo warna="putih" />
            </a>
            <p class="mt-1 text-xs text-white/75 max-lg:hidden">Panel admin</p>
        </div>

        <nav aria-label="Menu admin" data-menu-admin
             class="relative col-span-2 row-start-2 -mx-4 flex min-w-0 gap-1 overflow-x-auto overscroll-x-contain px-4 py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:-mx-1 lg:flex-col lg:overflow-visible lg:p-1">
            @foreach ($menu as $ikon => $label)
                @php($rute = 'admin.'.$ikon)
                @php($aktif = request()->routeIs($rute, $rute.'.*'))
                <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                    @class([
                        'flex min-h-11 shrink-0 items-center gap-2 rounded-lg px-3 text-sm font-semibold whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ikon-terang lg:gap-3',
                        'bg-[linear-gradient(90deg,rgba(124,96,224,.38),rgba(14,120,112,.55))]' => $aktif,
                        'hover:bg-white/10' => ! $aktif,
                    ])>
                    <x-ikon :nama="$ikon" class="size-[18px]! text-ikon-terang" />
                    {{ $label }}

                    @if ($ikon === 'moderasi' && $jumlahModerasi > 0)
                        <span class="relative ml-auto grid h-[22px] min-w-[22px] shrink-0 place-items-center rounded-full bg-[#5B3FB3] px-1 text-xs font-bold text-white">
                            <span aria-hidden="true">{{ $jumlahModerasi > 99 ? '99+' : $jumlahModerasi }}</span>
                            <span class="sr-only">{{ $jumlahModerasi }} dalam antrean</span>
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="col-start-2 row-start-1 lg:mt-auto lg:border-t lg:border-white/25 lg:px-2.5 lg:pt-4">
            <p class="mb-2 text-sm break-all max-lg:hidden">{{ $admin }}</p>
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
