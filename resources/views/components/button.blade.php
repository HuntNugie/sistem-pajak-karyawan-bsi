@props(['href' => null, 'variant' => 'primary', 'type' => 'submit'])
@php
    $color = match ($variant) {
        'secondary' => 'border-bank-200 bg-white text-bank-700 hover:bg-bank-50',
        'danger' => 'border-red-200 bg-white text-red-700 hover:bg-red-50',
        default => 'border-transparent bg-bank-500 text-white hover:bg-bank-700',
    };
    $classes = 'inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bank-500 active:scale-[.98] disabled:opacity-60 '.$color;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
