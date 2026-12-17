@php
    $account = auth()->user();
    $wibClock = now('Asia/Jakarta')->format('H:i:s');
@endphp
<header data-sidebar-background class="sticky top-3 z-30 rounded-[1.4rem] border border-bank-200 bg-bank-100 p-1 shadow-[0_8px_24px_-16px_#003c2666] sm:top-4">
    <a href="#main" class="sr-only z-50 focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-3 focus:outline-2 focus:outline-focus">Lewati ke konten</a>
    <div class="flex min-h-14 min-w-0 items-center justify-between gap-2 rounded-[1.1rem] border-b border-gold/90 bg-linear-to-r from-bank-700 to-bank-900 px-2 py-1.5 text-white sm:min-h-16 sm:gap-5 sm:px-3">
        <div class="flex min-w-0 items-center gap-1.5 sm:gap-3">
            <button type="button" data-sidebar-toggle data-expanded="false" aria-label="Tampilkan navigasi" aria-controls="navigation" aria-expanded="false"
                    class="group/toggle grid size-11 shrink-0 place-items-center rounded-lg hover:bg-white/12 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold motion-safe:transition-colors">
                <x-icon name="panel-left-open" class="size-5 group-data-[expanded=true]/toggle:hidden" />
                <x-icon name="panel-left-close" class="hidden size-5 group-data-[expanded=true]/toggle:block" />
            </button>
            <a href="{{ route('dashboard') }}" aria-label="Dasbor SIA PPh 21" class="flex min-h-11 min-w-0 items-center gap-2 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                <img src="{{ asset('logo.jpeg') }}" alt="" width="40" height="40" class="size-8 shrink-0 rounded-lg bg-surface sm:size-10">
                <div class="hidden min-w-0 min-[380px]:block">
                    <p class="truncate text-sm leading-tight font-semibold sm:text-base">SIA PPh 21</p>
                    <p class="hidden truncate text-xs leading-5 text-white/80 sm:block">BSI KCP Astana Anyar</p>
                </div>
            </a>
        </div>

        <div class="flex min-w-0 items-center gap-1.5 sm:gap-3">
            <div class="flex shrink-0 flex-col items-end border-r border-white/20 pr-2.5 sm:pr-4">
                <time data-app-clock datetime="{{ $wibClock }}" class="text-[0.95rem] leading-tight font-semibold tracking-wide tabular-nums sm:text-lg">{{ $wibClock }}</time>
                <span class="text-[0.65rem] leading-none font-semibold text-gold">WIB</span>
            </div>

            <details data-app-account class="group/account relative min-w-0">
                <summary aria-label="Menu akun {{ $account->nama }}" class="flex min-h-11 min-w-11 cursor-pointer list-none items-center justify-center gap-2 rounded-lg px-1.5 hover:bg-white/12 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold motion-safe:transition-colors sm:justify-start sm:px-2 [&::-webkit-details-marker]:hidden">
                    <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-lg bg-white/15 text-sm font-semibold">{{ mb_strtoupper(mb_substr($account->nama, 0, 1)) }}</span>
                    <span class="hidden min-w-0 max-w-36 truncate text-sm font-semibold md:block">{{ $account->nama }}</span>
                    <x-icon name="chevron-down" class="hidden size-4 shrink-0 motion-safe:transition-transform md:block group-open/account:rotate-180" />
                </summary>
                <div class="absolute top-full right-0 z-50 mt-2 w-52 rounded-xl border border-line bg-surface p-3 text-ink shadow-lg">
                    <p class="wrap-break-word text-sm font-semibold">{{ $account->nama }}</p>
                    <p class="mt-1 mb-3 text-sm capitalize text-ink/75">{{ $account->role }}</p>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <x-button variant="secondary" class="w-full">Keluar</x-button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
