<!DOCTYPE html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>@yield('title', 'Dashboard') · SIA PPh 21</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-bank-50 text-ink antialiased">
    <a href="#main" class="sr-only z-50 focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:rounded focus:bg-white focus:p-3">Lewati ke konten</a>
    <div class="mx-auto min-h-screen max-w-[1680px] lg:grid lg:grid-cols-[242px_minmax(0,1fr)] lg:gap-7 lg:p-5">
        <button type="button" data-sidebar-close data-backdrop aria-label="Tutup navigasi" class="fixed inset-0 z-30 hidden bg-ink/55 lg:hidden"></button>
        <aside id="navigation" data-sidebar class="fixed inset-y-3 left-3 z-40 flex w-60 -translate-x-[110%] flex-col overflow-y-auto rounded-3xl bg-bank-700 p-4 text-white shadow-lg transition-transform motion-reduce:transition-none lg:sticky lg:top-5 lg:left-auto lg:h-[calc(100dvh-2.5rem)] lg:w-auto lg:translate-x-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-2 py-3">
                <img src="{{ asset('logo.jpeg') }}" alt="Logo SIA PPh 21" width="44" height="44" class="size-11 rounded-xl bg-white">
                <span><strong class="block text-lg leading-tight">SIA PPh 21</strong><span class="text-xs text-white/75">BSI KCP Astana Anyar</span></span>
            </a>
            <nav aria-label="Navigasi utama" class="mt-7 space-y-1">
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
                    <a href="{{ route($routeName) }}" @if($active) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-xl border-l-4 px-3 py-2.5 text-sm font-semibold transition {{ $active ? 'border-gold bg-white text-bank-700' : 'border-transparent text-white/90 hover:bg-white/10' }}">
                        <x-icon :name="$icon" class="size-4 shrink-0" />{{ $label }}
                    </a>
                @endforeach
            </nav>
            <div class="mt-auto pt-8 text-xs text-white/75">Administrasi pajak karyawan</div>
        </aside>
        <div class="min-w-0 px-4 pb-10 sm:px-6 lg:px-0">
            <header class="mb-6 flex min-h-16 items-center justify-between gap-4 border-b border-bank-200">
                <div class="flex items-center gap-3">
                    <x-button type="button" variant="secondary" data-sidebar-open aria-label="Buka navigasi" aria-controls="navigation" aria-expanded="false" class="lg:hidden"><x-icon name="menu" class="size-5" /></x-button>
                    <span class="text-sm font-semibold text-bank-700">BSI KCP Astana Anyar</span>
                </div>
                <details class="relative">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl px-2 text-sm font-semibold hover:bg-white">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-bank-100 text-bank-700">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
                        <span class="hidden sm:inline">{{ auth()->user()->nama }}</span>
                        <span aria-hidden="true">⌄</span>
                    </summary>
                    <div class="absolute right-0 z-20 mt-1 w-48 rounded-xl border border-bank-200 bg-white p-3 shadow-md">
                        <p class="mb-2 text-xs font-semibold capitalize text-ink/70">{{ auth()->user()->role }}</p>
                        <form method="post" action="{{ route('logout') }}">@csrf<x-button variant="secondary" class="w-full">Keluar</x-button></form>
                    </div>
                </details>
            </header>
            <main id="main" class="space-y-5">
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
