@extends('layouts.app')
@section('title', 'Monitoring PPh 21')

@section('content')
<x-page-header title="Monitoring PPh 21" description="Pantau hasil pajak otomatis dan jalankan hitung ulang saat koreksi.">
    <form method="post" action="{{ route('pph21.calculate-period') }}" data-confirm="Hitung ulang semua penghasilan untuk periode ini?">
        @csrf
        <input type="hidden" name="bulan" value="{{ $bulan }}"><input type="hidden" name="tahun" value="{{ $tahun }}">
        <x-button variant="secondary">Hitung ulang periode</x-button>
    </form>
</x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_auto] xl:items-end">
        <x-input name="q" label="Nama atau NIP" :value="$search" />
        <x-period-fields :$bulan :$tahun :years="$tahunOptions" />
        <x-select name="status" label="Status perhitungan">
            <option value="">Semua</option><option value="sudah" @selected($status === 'sudah')>Terhitung</option><option value="belum" @selected($status === 'belum')>Memerlukan koreksi</option>
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<div class="grid gap-3 sm:grid-cols-2">
    <x-card><p class="text-sm font-semibold text-ink/70">Penghasilan bruto periode</p><p class="mt-1 text-xl font-bold"><x-rupiah :value="$totalBrutoPeriode" /></p></x-card>
    <x-card><p class="text-sm font-semibold text-ink/70">PPh 21 periode</p><p class="mt-1 text-xl font-bold"><x-rupiah :value="$totalPphPeriode" /></p></x-card>
</div>
<x-table>
    <thead><tr><th scope="col">Karyawan</th><th scope="col">Jabatan</th><th scope="col">PTKP / TER</th><th scope="col">Periode</th><th scope="col">Bruto</th><th scope="col">Metode</th><th scope="col">PPh 21</th><th scope="col">Gaji bersih</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
        @forelse($penghasilanList as $row)
            @php($tax = $row->pph21)
            <tr><td class="font-semibold">{{ $row->karyawan->nama }}</td><td>{{ $row->karyawan->jabatan->nama_jabatan }}</td><td class="whitespace-nowrap">{{ $tax?->rincian_perhitungan['status_ptkp'] ?? $row->karyawan->status_ptkp }} / {{ $tax?->rincian_perhitungan['parameter_tahun']['kategori_ter'] ?? $tax?->rincian_perhitungan['kategori_ter'] ?? $row->karyawan->ptkp->kategori_ter }}</td><td class="whitespace-nowrap">{{ $row->nama_masa_pajak }} {{ $row->tahun_pajak }}</td><td><x-rupiah :value="$row->penghasilan_bruto" /></td>
                <td>{{ $tax ? ($tax->jenis_perhitungan === 'TER' ? 'TER' : 'Pasal 17') : '—' }}</td><td><x-rupiah :value="$tax?->pph_terutang" /></td><td><x-rupiah :value="$row->gaji_bersih" /></td><td><x-badge :tone="$tax ? 'green' : 'gold'">{{ $tax ? 'Terhitung' : 'Memerlukan koreksi' }}</x-badge></td>
                <td><div class="flex gap-2">
                    @if($tax)<x-button variant="secondary" :href="route('rekapitulasi.show', $tax)">Detail</x-button>@endif
                    <form method="post" action="{{ route('pph21.calculate-single', $row) }}" data-confirm="Hitung ulang PPh 21 karyawan untuk periode ini?">@csrf<x-button variant="secondary">Hitung ulang</x-button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="10"><x-empty-state message="Belum ada penghasilan pada periode ini." /></td></tr>@endforelse
    </tbody>
</x-table>
<x-pagination :paginator="$penghasilanList" />
@endsection
