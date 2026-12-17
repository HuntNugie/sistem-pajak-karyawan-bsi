@extends('layouts.app')
@section('title', 'Rekapitulasi PPh 21')

@section('content')
<x-page-header title="Rekapitulasi PPh 21" description="Tinjau penghasilan, pajak, dan kelengkapan data karyawan per periode.">
    <x-button variant="secondary" :href="route('rekapitulasi.print', $filters)">Pratinjau cetak</x-button>
    <x-button :href="route('rekapitulasi.export-pdf', $filters)">Unduh PDF</x-button>
</x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-[1.5fr_1fr_1fr_1fr_1.4fr_auto] xl:items-end">
        <x-input name="q" label="Nama atau NIP" :value="$filters['q'] ?? null" />
        <x-period-fields :bulan="$filters['bulan']" :tahun="$filters['tahun']" :years="$tahunOptions" />
        <x-select name="jenis_perhitungan" label="Metode">
            <option value="">Semua metode</option><option value="TER" @selected(($filters['jenis_perhitungan'] ?? null) === 'TER')>TER</option><option value="PASAL_17" @selected(($filters['jenis_perhitungan'] ?? null) === 'PASAL_17')>Pasal 17</option>
        </x-select>
        <x-select name="status" label="Kelengkapan">
            <option value="">Semua status</option>
            @foreach(['terhitung' => 'Terhitung', 'belum_input' => 'Belum input penghasilan', 'koreksi' => 'Belum dihitung'] as $key => $label)
                <option value="{{ $key }}" @selected(($filters['status'] ?? null) === $key)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <x-card><p class="text-sm font-semibold text-ink/70">Kelengkapan data</p><p class="mt-1 text-xl font-bold">{{ $summary->jumlah_terhitung }} / {{ $summary->jumlah }} terhitung</p><p class="mt-1 text-xs text-ink/70">{{ $summary->jumlah_input }} sudah input · {{ $summary->jumlah - $summary->jumlah_input }} belum input · {{ $summary->jumlah_input - $summary->jumlah_terhitung }} belum dihitung</p></x-card>
    @foreach(['bruto' => 'Penghasilan bruto', 'pajak' => 'PPh 21', 'bersih' => 'Gaji bersih'] as $field => $label)
        <x-card><p class="text-sm font-semibold text-ink/70">{{ $label }}</p><p class="mt-1 text-xl font-bold"><x-rupiah :value="$summary->$field" /></p></x-card>
    @endforeach
</div>
<x-table :label="'Rekapitulasi PPh 21 '.$periode">
    @include('rekapitulasi._table', ['records' => $rekapList, 'web' => true])
</x-table>
<p class="text-sm text-ink/70">Total mencakup semua halaman hasil filter. Total gaji bersih mencakup penghasilan yang sudah dihitung. Tanda — menunjukkan nominal yang belum tersedia.</p>
<x-pagination :paginator="$rekapList" />
@endsection
