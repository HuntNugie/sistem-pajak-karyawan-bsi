@props(['name', 'label', 'value' => null, 'type' => 'text'])
<label class="block min-w-0 text-sm font-semibold">
    {{ $label }}
    <input name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes->class('mt-1.5 block min-h-11 w-full rounded-xl border border-bank-200 bg-white px-3 py-2 font-normal focus:border-bank-500 focus:outline-2 focus:outline-bank-200') }}>
    @error($name)<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
</label>
