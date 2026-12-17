<!DOCTYPE html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Halaman masuk SIA PPh 21 BSI KCP Astana Anyar.">
    <meta name="theme-color" content="#C8E8FA">
    <title>Masuk · SIA PPh 21</title>
    <link rel="icon" type="image/vnd.microsoft.icon" href="{{ asset('favicon.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-login-page class="relative isolate flex min-h-dvh flex-col bg-linear-to-b from-[#c8e8fa] to-[#f1f9fd] font-sans text-ink antialiased">
    <a href="#login-form" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-20 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-3 focus:outline-2 focus:outline-focus">Lewati ke formulir masuk</a>

    <div data-login-sky aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden text-white">
        <svg data-login-cloud viewBox="0 0 360 124" class="absolute -left-14 top-[17%] h-auto w-56 opacity-80 sm:left-[7%] sm:w-80">
            <path fill="currentColor" d="M41 110C18 110 4 98 4 82c0-17 15-30 34-31 8-22 30-35 54-32 16-10 38-10 55 0 12-13 29-19 47-19 30 0 56 17 66 42 19-1 37 6 46 20 26-3 49 9 49 27 0 17-16 24-37 24H41Z"/>
        </svg>
        <svg data-login-cloud viewBox="0 0 350 119" class="absolute top-[27%] left-[73%] h-auto w-48 opacity-90 md:left-[76%] md:w-72">
            <path fill="currentColor" d="M40 108C17 108 3 97 3 82c0-17 16-30 38-32C49 27 70 14 96 16c11 0 21 3 29 8C140 8 157 2 179 2c29 0 52 14 64 38 22-3 40 3 52 19 28-2 52 9 52 27 0 14-17 22-39 22H40Z"/>
        </svg>
        <svg data-login-cloud viewBox="0 0 416 123" class="absolute -left-24 top-[63%] h-auto w-72 opacity-65 sm:-left-6 sm:w-[25rem]">
            <path fill="currentColor" d="M52 113C23 113 4 103 4 86c0-15 16-28 38-31 8-19 26-30 49-31 17-13 39-15 59-6C164 6 180 2 198 2c28 0 53 13 66 33 26-5 51 4 64 22 19-1 33 3 44 13 23-1 40 8 40 21 0 15-19 22-44 22H52Z"/>
        </svg>
        <svg data-login-cloud viewBox="0 0 388 120" class="absolute top-[74%] left-[67%] h-auto w-60 opacity-75 sm:left-[69%] sm:w-[24rem]">
            <path fill="currentColor" d="M46 112C20 112 3 102 3 86c0-17 19-30 44-31 8-20 26-31 48-31 9 0 17 1 24 4C134 11 153 3 176 3c30 0 55 16 66 39 23-4 44 3 57 19 26-2 43 4 54 15 17 1 31 8 31 18 0 12-17 18-39 18H46Z"/>
        </svg>
    </div>

    <header class="mx-auto h-20 w-60 max-w-[calc(100%_-_2rem)] shrink-0 sm:h-24 sm:w-[19rem]">
        <div class="relative aspect-[320/78]">
            <svg aria-hidden="true" viewBox="0 0 320 78" class="pointer-events-none absolute inset-0 size-full">
                <path fill="#007844" d="M0 0H320C296 0 281 9 273 26L265 44C257 62 246 69 224 69H96C74 69 63 62 55 44L47 26C39 9 24 0 0 0Z"/>
                <path fill="none" stroke="#F2B313" stroke-width="1.5" vector-effect="non-scaling-stroke" d="M0 0C24 0 39 9 47 26L55 44C63 62 74 69 96 69H224C246 69 257 62 265 44L273 26C281 9 296 0 320 0"/>
            </svg>
            @php
                $wibClock = now('Asia/Jakarta')->format('H:i:s');
            @endphp
            <div class="absolute inset-x-0 top-[16%] flex flex-col items-center">
                <time data-login-clock datetime="{{ $wibClock }}" class="text-[1.4rem] leading-none font-semibold tracking-[0.075em] text-white tabular-nums sm:text-[1.7rem]">{{ $wibClock }}</time>
                <span class="mt-0.5 text-[0.65rem] leading-3 font-semibold tracking-[0.2em] text-gold sm:mt-1">WIB</span>
            </div>
        </div>
    </header>

    <button type="button" hidden data-login-cloud-toggle data-paused="false" aria-label="Jeda animasi awan" title="Jeda animasi awan"
            class="group absolute top-7 right-2 grid size-11 place-items-center rounded-lg text-bank-700 hover:bg-white/55 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus sm:right-5">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="size-[1.1rem]">
            <path d="M9 6v12m6-12v12" class="group-data-[paused=true]:hidden"/>
            <path d="m9 6 10 6-10 6Z" class="hidden group-data-[paused=true]:block"/>
        </svg>
    </button>

    <main class="grid flex-1 place-items-center px-4 py-7 sm:px-6 sm:py-10">
        <section data-login-card aria-labelledby="login-title" class="relative w-full min-w-0 max-w-[27.5rem] rounded-[1.75rem] border border-bank-100 bg-surface px-6 pt-8 pb-7 shadow-[0_20px_60px_-28px_#005a3452] sm:px-9 sm:pt-10 sm:pb-9">
            <svg aria-hidden="true" viewBox="0 0 440 52" preserveAspectRatio="none" class="pointer-events-none absolute inset-x-0 top-0 h-11 w-full rounded-t-[1.7rem] sm:h-12">
                <path fill="#007844" d="M0 0H440V20C388 35 346 30 302 19S223 12 182 26 102 46 66 37 22 25 0 26Z"/>
                <path fill="none" stroke="#f2b313" stroke-width="1.4" vector-effect="non-scaling-stroke" d="M0 26C22 25 42 31 66 37 102 46 141 40 182 26S258 8 302 19 388 35 440 20"/>
            </svg>
            <div class="relative text-center">
                <img src="{{ asset('logo.jpeg') }}" alt="Logo SIA" width="88" height="88" class="mx-auto size-[5.5rem] rounded-2xl object-contain sm:size-24">
                <h1 id="login-title" class="text-[2rem] leading-tight font-semibold tracking-[-0.045em] sm:text-4xl">SIA PPh 21</h1>
                <p class="mx-auto mt-1 max-w-[19rem] text-sm leading-5 text-ink/75">Sistem Informasi Akuntansi Pajak PPh 21</p>
            </div>

            @if(session('success'))
                <x-alert class="mt-5">{{ session('success') }}</x-alert>
            @endif

            <form id="login-form" tabindex="-1" action="{{ route('login.attempt') }}" method="post" class="mt-6 space-y-4 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus">
                @csrf
                <x-input name="username" label="Nama pengguna" autocomplete="username" class="min-h-12 text-base" required />
                <x-input name="password" label="Kata sandi" id="password" type="password" autocomplete="current-password" class="min-h-12 text-base" required />
                <div class="flex flex-wrap items-center justify-between gap-x-4">
                    <label class="flex min-h-11 w-fit cursor-pointer items-center gap-2 text-sm">
                        <input type="checkbox" name="remember" value="1" class="size-4 accent-bank-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"> Ingat saya
                    </label>
                    <button type="button" data-password="password" aria-controls="password" aria-pressed="false" class="min-h-11 rounded-md text-sm font-semibold text-bank-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">Tampilkan kata sandi</button>
                </div>
                <x-button class="min-h-12 w-full text-base motion-safe:enabled:hover:-translate-y-px motion-safe:enabled:active:translate-y-px motion-safe:transition-[background-color,translate]" data-loading="Memproses…">Masuk</x-button>
            </form>
        </section>
    </main>
    <footer class="shrink-0 px-4 pt-1 pb-5 text-center text-sm text-bank-700/85 sm:pb-6">SIA — BSI KCP Astana Anyar</footer>
</body>
</html>
