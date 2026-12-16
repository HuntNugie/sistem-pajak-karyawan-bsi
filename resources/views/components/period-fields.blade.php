@props(['bulan', 'tahun', 'years', 'allMonths' => false])
<x-select name="bulan" label="Bulan pajak">
    @if($allMonths)<option value="">Semua bulan</option>@endif
    @foreach(range(1, 12) as $month)
        <option value="{{ $month }}" @selected((int) $bulan === $month)>{{ \App\Models\Penghasilan::namaBulan($month) }}</option>
    @endforeach
</x-select>
<x-select name="tahun" label="Tahun pajak">
    @foreach($years as $year)
        <option value="{{ $year }}" @selected((int) $tahun === (int) $year)>{{ $year }}</option>
    @endforeach
</x-select>
