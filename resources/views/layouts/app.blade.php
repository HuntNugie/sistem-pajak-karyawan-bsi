<!DOCTYPE html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>@yield('title', 'Dashboard') · SIA PPh 21</title>
    <link rel="icon" type="image/vnd.microsoft.icon" href="{{ asset('favicon.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-bank-50 font-sans text-ink antialiased">
    <div class="mx-auto min-h-dvh max-w-[100rem] lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <div data-sidebar-close data-backdrop aria-hidden="true" class="fixed inset-0 z-30 hidden bg-ink/60 lg:hidden"></div>
        <aside id="navigation" data-sidebar aria-label="Navigasi aplikasi" class="invisible fixed inset-y-0 left-0 z-40 flex h-dvh w-72 max-w-[calc(100%_-_3rem)] -translate-x-full flex-col overflow-y-auto overscroll-contain bg-bank-900 px-4 py-5 text-white motion-safe:transition-transform lg:visible lg:sticky lg:top-0 lg:w-auto lg:max-w-none lg:translate-x-0">
            <div class="flex items-center justify-between gap-2 border-b border-white/15 pb-5">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold">
                    <img src="{{ asset('logo.jpeg') }}" alt="" width="44" height="44" class="size-11 shrink-0 rounded-lg bg-surface">
                    <span class="text-lg font-bold leading-tight">SIA PPh 21</span>
                </a>
                <button type="button" data-sidebar-close aria-label="Tutup navigasi" class="grid size-11 shrink-0 place-items-center rounded-lg text-xl hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-gold lg:hidden"><span aria-hidden="true">×</span></button>
            </div>
            <nav aria-label="Navigasi utama" class="mt-5 space-y-1">
                @php
                    $navigation = ['dashboard' => ['Dashboard', 'dashboard']];
                    if(auth()->user()->isAdmin()) {
                        $navigation += [
                            'karyawan.index' => ['Data Karyawan', 'users'],
                            'jabatan.index' => ['Master Jabatan', 'briefcase'],
                            'parameter-pajak.index' => ['Parameter Pajak', 'settings'],
                            'penghasilan.index' => ['Input Penghasilan', 'wallet'],
                            'pph21.index' => ['Monitoring PPh 21', 'calculator'],
                        ];
                    }
                    $navigation['rekapitulasi.index'] = ['Rekapitulasi', 'report'];
                @endphp
                @foreach($navigation as $routeName => [$label, $icon])
                    @php($active = request()->routeIs(strtok($routeName, '.').'*'))
                    <a href="{{ route($routeName) }}" @if($active) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg border-l-4 px-3 py-2.5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold motion-safe:transition-colors {{ $active ? 'border-gold bg-surface text-bank-900 hover:bg-bank-100' : 'border-transparent text-white/90 hover:bg-white/10' }}">
                        <x-icon :name="$icon" class="size-4 shrink-0" />{{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>
        <div data-sidebar-content class="min-w-0">
            <a href="#main" class="sr-only z-50 focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:rounded-lg focus:bg-surface focus:p-3">Lewati ke konten</a>
            <header class="flex min-h-16 items-center justify-between gap-3 border-b border-line bg-surface px-4 py-2 sm:px-6 xl:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <x-button type="button" variant="secondary" data-sidebar-open aria-label="Buka navigasi" aria-controls="navigation" aria-expanded="false" class="shrink-0 px-3! lg:hidden"><x-icon name="menu" class="size-5" /></x-button>
                    <span class="text-sm font-semibold text-bank-700">BSI KCP Astana Anyar</span>
                </div>
                <details class="relative">
                    <summary aria-label="Menu akun {{ auth()->user()->nama }}" class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg px-2 text-sm font-semibold hover:bg-bank-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus [&::-webkit-details-marker]:hidden">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-bank-100 text-bank-700">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
                        <span class="hidden max-w-40 truncate sm:inline">{{ auth()->user()->nama }}</span>
                        <span aria-hidden="true">⌄</span>
                    </summary>
                    <div class="absolute right-0 z-20 mt-2 w-52 rounded-xl border border-line bg-surface p-3 shadow-md">
                        <p class="wrap-break-word text-sm font-semibold sm:hidden">{{ auth()->user()->nama }}</p>
                        <p class="mb-3 text-sm capitalize text-ink/75">{{ auth()->user()->role }}</p>
                        <form method="post" action="{{ route('logout') }}">@csrf<x-button variant="secondary" class="w-full">Keluar</x-button></form>
                    </div>
                </details>
            </header>
            <main id="main" tabindex="-1" class="min-w-0 space-y-5 px-4 pt-5 pb-10 sm:px-6 sm:pt-7 xl:px-8">
                @if(session('success'))<x-alert>{{ session('success') }}</x-alert>@endif
                @if(session('error'))<x-alert tone="error">{{ session('error') }}</x-alert>@endif
                @if($errors->any())<x-alert tone="error"><ul class="list-disc pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>@endif
                @yield('content')
            </main>
        </div>
    </div>
    <x-modal />
</body>
</html>
