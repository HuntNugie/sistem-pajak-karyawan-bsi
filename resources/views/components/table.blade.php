<div class="overflow-x-auto rounded-2xl border border-line bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" tabindex="0" role="region" aria-label="{{ $label ?? 'Tabel data' }}">
    <table {{ $attributes->class('w-full min-w-max border-collapse text-left text-sm [&_th]:whitespace-nowrap [&_th]:bg-bank-50 [&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:text-bank-700 [&_td]:border-t [&_td]:border-line [&_td:has(>.tabular-nums)]:text-right [&_td]:px-4 [&_td]:py-3 [&_tbody_tr:hover]:bg-bank-50/60') }}>{{ $slot }}</table>
</div>
