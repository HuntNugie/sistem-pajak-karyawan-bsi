@php
    $navigation = ['dashboard' => ['Dashboard', 'dashboard']];
    if (auth()->user()->isAdmin()) {
        $navigation += [
            'karyawan.index' => ['Data Karyawan', 'users'],
            'jabatan.index' => ['Master Jabatan', 'briefcase'],
            'parameter-pajak.index' => ['Parameter Pajak', 'settings'],
            'penghasilan.index' => ['Input Penghasilan', 'wallet'],
        ];
    }
    $navigation['rekapitulasi.index'] = ['Rekapitulasi', 'report'];
@endphp
<aside id="navigation" data-sidebar aria-label="Navigasi aplikasi"
       class="invisible fixed inset-y-3 left-3 z-50 w-72 max-w-[calc(100%_-_1.5rem)] min-w-0 -translate-x-[calc(100%_+_1rem)] overflow-auto overscroll-contain rounded-2xl border border-line bg-surface shadow-[0_14px_36px_-23px_#003c2670] group-data-[drawer-open=true]/workspace:visible group-data-[drawer-open=true]/workspace:translate-x-0 motion-safe:transition-transform motion-safe:duration-200 lg:visible lg:sticky lg:inset-auto lg:top-[6.5rem] lg:z-auto lg:max-h-[calc(100dvh_-_7.5rem)] lg:w-full lg:max-w-none lg:translate-x-0 lg:self-start lg:group-data-[desktop-expanded=false]/workspace:invisible">
    <div class="min-w-0 p-3">
        <div class="mb-2 flex items-center justify-between gap-2 border-b border-line px-2 pb-2 lg:pb-3">
            <p class="truncate text-xs font-semibold text-ink/70">Navigasi</p>
            <button type="button" data-sidebar-close aria-label="Tutup navigasi" class="grid size-11 shrink-0 place-items-center rounded-lg text-bank-700 hover:bg-bank-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus lg:hidden">
                <x-icon name="close" class="size-5" />
            </button>
        </div>
        <nav aria-label="Navigasi utama" class="space-y-1">
            @foreach($navigation as $routeName => [$label, $icon])
                @php($active = request()->routeIs(strtok($routeName, '.').'*'))
                <a href="{{ route($routeName) }}" @if($active) aria-current="page" @endif
                   class="flex min-h-11 min-w-0 items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus motion-safe:transition-colors {{ $active ? 'bg-bank-500 text-white hover:bg-bank-700' : 'text-ink hover:bg-bank-50' }}">
                    <x-icon :name="$icon" class="size-[1.1rem] shrink-0 {{ $active ? '' : 'text-bank-700' }}" />
                    <span class="truncate">{{ $label }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</aside>
