@props(['tone' => 'neutral'])
<span {{ $attributes->class('inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold '.match ($tone) {
    'green' => 'bg-bank-100 text-bank-700',
    'gold' => 'bg-amber-100 text-amber-900',
    'red' => 'bg-red-100 text-red-800',
    default => 'bg-slate-100 text-slate-700',
}) }}>{{ $slot }}</span>
