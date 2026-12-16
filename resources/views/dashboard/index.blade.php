@extends('layouts.app')

@section('content')
<x-page-header title="Dashboard" description="Ringkasan penghasilan dan pajak karyawan pada periode terpilih." />
<x-card class="border-0! bg-bank-700! text-white">
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div><span class="mb-3 block h-1 w-8 rounded-full bg-gold"></span><h2 class="text-2xl font-bold">{{ \App\Models\Penghasilan::namaBulan($bulan) }} {{ $tahun }}</h2><p class="mt-1 text-sm text-white/80">{{ $jumlahTerhitung }} dari {{ $jumlahInput }} penghasilan sudah dihitung.</p></div>
        <form method="get" class="grid w-full gap-3 rounded-2xl bg-white p-3 text-ink sm:w-auto sm:grid-cols-[minmax(8rem,1fr)_minmax(6rem,1fr)_auto] sm:items-end">
            <x-period-fields :$bulan :$tahun :years="$tahunOptions" /><x-button>Filter</x-button>
        </form>
    </div>
</x-card>
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
    @foreach([
        ['Penghasilan bruto', $totalPenghasilan, true],
        ['PPh 21 terhitung', $totalPph21, true],
        ['Gaji bersih terhitung', $totalGajiBersih, true],
        ['Karyawan dengan penghasilan', $jumlahInput, false],
        ['Karyawan belum input', $jumlahBelumInput, false],
        ['Total karyawan / jabatan', $totalKaryawan.' / '.$totalJabatan, false],
    ] as [$label, $value, $money])
        <x-card><p class="text-sm font-semibold text-ink/70">{{ $label }}</p><p class="mt-2 break-words text-2xl font-bold tracking-tight">@if($money)<x-rupiah :value="$value" />@else{{ $value }}@endif</p></x-card>
    @endforeach
</div>
<section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-bold">Ringkasan hasil pajak</h2><x-button variant="secondary" :href="route('rekapitulasi.index', compact('bulan', 'tahun'))">Buka rekapitulasi</x-button></div>
    <x-table>
        <thead><tr><th scope="col">Karyawan</th><th scope="col">Jabatan</th><th scope="col">Metode</th><th scope="col">PPh 21</th><th scope="col">Gaji bersih</th></tr></thead>
        <tbody>
            @forelse($terbaru as $row)
                <tr><td class="font-semibold">{{ $row->karyawan->nama }}</td><td>{{ $row->karyawan->jabatan->nama_jabatan }}</td><td><x-badge tone="green">{{ $row->pph21->jenis_perhitungan === 'TER' ? 'TER' : 'Pasal 17' }}</x-badge></td><td><x-rupiah :value="$row->pph21->pph_terutang" /></td><td><x-rupiah :value="$row->gaji_bersih" /></td></tr>
            @empty<tr><td colspan="5"><x-empty-state message="Belum ada hasil pajak pada periode ini." /></td></tr>@endforelse
        </tbody>
    </x-table>
</section>
@endsection
