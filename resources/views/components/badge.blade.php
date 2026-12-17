@props(['tone' => 'neutral'])
<span {{ $attributes->class('inline-flex items-center whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs leading-5 font-semibold '.match ($tone) {
    'green' => 'border-line bg-bank-100 text-bank-900',
    'gold' => 'border-amber-200 bg-amber-50 text-amber-950',
    'red' => 'border-red-200 bg-red-50 text-red-800',
    default => 'border-slate-200 bg-slate-50 text-slate-700',
}) }}>{{ $slot }}</span>
