@php
    $menu = ['beranda' => 'Beranda', 'tulis' => 'Tulis', 'akun' => 'Akun'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="latar-halaman min-h-dvh font-sans text-tinta">
    <a href="#isi-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-40 focus:rounded-lg focus:bg-white focus:p-3">Lewati ke isi</a>

    <header class="sticky top-0 z-30">
        <div class="pointer-events-none absolute inset-0 border-b border-[#EFEAF7] bg-white/85 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="relative mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-[72px]">
            <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu">
                <x-logo />
            </a>

            <nav aria-label="Menu utama" class="fixed inset-x-0 bottom-0 grid grid-cols-3 gap-1 border-t border-[#EFEAF7] bg-white/95 px-2 pt-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))] lg:static lg:ml-auto lg:flex lg:items-center lg:border-0 lg:bg-transparent lg:p-0">
                @foreach ($menu as $rute => $label)
                    @php($aktif = request()->routeIs($rute, $rute.'.*'))
                    <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                        @class([
                            'flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-3 text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ungu lg:min-h-11 lg:text-sm',
                            'menu-aktif' => $aktif,
                            'hover:bg-lavender' => ! $aktif,
                        ])>
                        <x-ikon :nama="$rute" class="text-ungu-tua lg:hidden" />
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="shrink-0" title="{{ $saya->alias }}">
                <x-avatar :nama="$saya->alias" :diri="true" class="size-9 lg:size-10" />
                <span class="sr-only">{{ $saya->alias }}</span>
            </div>
        </div>
    </header>

    <main id="isi-utama" tabindex="-1" class="mx-auto max-w-6xl px-4 pt-6 pb-[calc(112px+env(safe-area-inset-bottom))] sm:px-6 lg:pt-10 lg:pb-10">
        @yield('isi')
    </main>
</body>
</html>
