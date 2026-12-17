@props(['href' => null, 'variant' => 'primary', 'type' => 'submit'])
@php
    $color = match ($variant) {
        'secondary' => 'border-control bg-surface text-bank-700 hover:bg-bank-50 active:bg-bank-100',
        'danger' => 'border-red-700 bg-surface text-red-700 hover:bg-red-50 active:bg-red-100',
        default => 'border-transparent bg-bank-500 text-white hover:bg-bank-700 active:bg-bank-900',
    };
    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold motion-safe:transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus disabled:cursor-not-allowed disabled:opacity-60 '.$color;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
