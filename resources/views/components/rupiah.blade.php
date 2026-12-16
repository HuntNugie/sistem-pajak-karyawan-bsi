@props(['value' => null])
<span class="whitespace-nowrap tabular-nums">{{ $value === null ? '—' : ((float) $value < 0 ? '-' : '').'Rp '.number_format(abs((float) $value), (float) $value === floor((float) $value) ? 0 : 2, ',', '.') }}</span>
