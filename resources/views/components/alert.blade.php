@props(['tone' => 'success'])
@php
    $state = match ($tone) {
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-950',
        'info' => 'border-line bg-bank-50 text-bank-900',
        default => 'border-line bg-bank-100 text-bank-900',
    };
@endphp
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" {{ $attributes->class('flex items-start justify-between gap-3 rounded-lg border px-4 py-3 text-sm '.$state) }}>
    <div class="min-w-0 wrap-break-word">{{ $slot }}</div>
    <button type="button" aria-label="Tutup pemberitahuan" data-dismiss class="grid size-8 shrink-0 place-items-center rounded-md text-lg leading-none hover:bg-ink/10 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-current"><span aria-hidden="true">×</span></button>
</div>
