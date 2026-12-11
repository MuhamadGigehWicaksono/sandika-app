<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="latar-halaman min-h-dvh font-sans text-tinta lg:grid lg:grid-cols-[43%_minmax(0,1fr)]">
    <header class="latar-gelap relative overflow-hidden px-5 py-5 text-white sm:px-8 lg:sticky lg:top-0 lg:grid lg:h-dvh lg:grid-rows-[auto_1fr_auto] lg:px-[10.5%] lg:py-12">
        <x-logo warna="putih" class="relative z-10 self-start justify-self-start" />

        <div class="relative z-10 mt-3 self-center lg:mt-0">
            <p class="alis mb-4 hidden text-ikon-terang lg:block">RUANG ASPIRASI KAMPUS</p>
            <p class="font-judul text-[26px] leading-[1.1] font-bold lg:text-[clamp(2.5rem,4.1vw,3.25rem)]">
                Suarakan, tanpa<br class="hidden lg:block"> menyebut nama.
            </p>
            <p class="mt-2 text-[13px] text-white/85 lg:mt-5 lg:text-lg">Aspirasi kampus untuk mahasiswa dan dosen.</p>
        </div>

        <div class="pointer-events-none absolute right-[10%] bottom-12 hidden opacity-[0.13] lg:block" aria-hidden="true">
            <x-logo warna="putih" :teks="false" class="[&>svg]:h-[min(34vh,280px)]" />
        </div>
        <p class="relative z-10 hidden text-sm text-white/75 lg:block">© 2026 SANDIKA</p>
    </header>

    <main class="flex justify-center px-5 py-5 sm:px-8 sm:py-8 lg:items-center">
        <div class="kartu w-full max-w-[544px] self-start p-5 lg:self-auto lg:p-10">
            <div class="garis-aksen mb-4 hidden lg:block" aria-hidden="true"></div>
            <h1 class="mb-5 font-judul text-[32px] leading-tight font-bold lg:text-[44px]">@yield('judul')</h1>
            @yield('isi')
        </div>
    </main>
</body>
</html>
