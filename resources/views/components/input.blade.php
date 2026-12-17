@props(['name', 'label', 'value' => null, 'type' => 'text'])
@php
    $error = $errors->first($name);
    $errorId = $error ? ($attributes->get('id') ?? (string) \Illuminate\Support\Str::uuid()).'-error' : null;
    $fieldAttributes = $error
        ? $attributes->except(['aria-describedby', 'aria-invalid'])
        : $attributes;
    $border = $error ? 'border-red-600' : 'border-control';
@endphp
<div class="min-w-0">
    <label class="block min-w-0 text-sm font-semibold">
        {{ $label }}
        <input name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @if($error) aria-invalid="true" aria-describedby="{{ trim(($attributes->get('aria-describedby') ?? '').' '.$errorId) }}" @endif {{ $fieldAttributes->class('mt-1.5 block min-h-11 w-full rounded-lg border bg-surface px-3 py-2 font-normal text-ink focus:border-focus focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus read-only:bg-bank-50 disabled:cursor-not-allowed disabled:border-line disabled:bg-slate-100 disabled:text-slate-600 '.$border) }}>
    </label>
    @if($error)<span id="{{ $errorId }}" class="mt-1.5 block text-sm font-normal text-red-700">{{ $error }}</span>@endif
</div>
