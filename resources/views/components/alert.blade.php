@props(['tone' => 'success'])
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" {{ $attributes->class('flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm '.($tone === 'error' ? 'border-red-200 bg-red-50 text-red-800' : 'border-bank-200 bg-bank-100 text-bank-900')) }}>
    <div>{{ $slot }}</div>
    <button type="button" aria-label="Tutup pemberitahuan" data-dismiss class="rounded px-2 font-bold">×</button>
</div>
