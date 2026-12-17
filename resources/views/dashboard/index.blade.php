@extends('layouts.app')

@section('content')
@php
    $periode = \App\Models\Penghasilan::namaBulan($bulan).' '.$tahun;
    $jumlahBelumDihitung = $jumlahInput - $jumlahTerhitung;
    $jumlahDalamCakupan = $jumlahInput + $jumlahBelumInput;
    $kelengkapan = [
        ['Terhitung', $jumlahTerhitung, 'bg-bank-500'],
        ['Sudah input, belum dihitung', $jumlahBelumDihitung, 'bg-gold'],
        ['Belum input', $jumlahBelumInput, 'bg-slate-300'],
    ];
@endphp

<x-page-header title="Dashboard" description="Ringkasan penghasilan dan PPh 21 karyawan.">
    <form method="get" action="{{ route('dashboard') }}" class="grid w-full grid-cols-2 items-end gap-2 sm:w-auto sm:grid-cols-[minmax(7.5rem,1fr)_minmax(5.5rem,1fr)_auto]">
        <x-period-fields :$bulan :$tahun :years="$tahunOptions" />
        <x-button variant="secondary" class="col-span-2 sm:col-span-1">Terapkan</x-button>
    </form>
</x-page-header>

<div class="grid gap-3 @md/workspace:grid-cols-2 @3xl/workspace:grid-cols-4 @6xl/workspace:grid-cols-6">
    <x-card class="flex min-h-40 flex-col justify-between gap-5 border-bank-700! bg-linear-to-br from-bank-500 to-bank-900 text-white shadow-[0_12px_28px_-20px_#003c2673] @md/workspace:col-span-2 @3xl/workspace:row-span-2 @6xl/workspace:row-span-1">
        <div>
            <span aria-hidden="true" class="mb-3 block h-0.5 w-8 bg-gold"></span>
            <h2 class="text-sm font-semibold">Total PPh 21</h2>
        </div>
        <div>
            <p class="text-[clamp(1.85rem,4.5cqi,3rem)] leading-tight font-semibold tracking-tight [overflow-wrap:anywhere] [&>span]:whitespace-normal">
                <x-rupiah :value="$totalPph21" />
            </p>
            <p class="mt-1 text-sm text-white/85">{{ $periode }}</p>
        </div>
    </x-card>

    @foreach([['Penghasilan bruto', $totalPenghasilan], ['Gaji bersih terhitung', $totalGajiBersih]] as [$label, $value])
        <x-card class="flex flex-col justify-between gap-3 shadow-[0_6px_18px_-14px_#003c2659]">
            <h2 class="text-sm font-semibold text-ink/75">{{ $label }}</h2>
            <p class="text-[clamp(1.25rem,2.4cqi,1.65rem)] leading-tight font-semibold tracking-tight [overflow-wrap:anywhere] [&>span]:whitespace-normal">
                <x-rupiah :value="$value" />
            </p>
        </x-card>
    @endforeach

    <x-card class="flex flex-col justify-between gap-3 shadow-[0_6px_18px_-14px_#003c2659]">
        <h2 class="text-sm font-semibold text-ink/75">Total karyawan</h2>
        <div>
            <p class="text-[clamp(1.25rem,2.4cqi,1.65rem)] leading-tight font-semibold tabular-nums">{{ $totalKaryawan }}</p>
            <p class="mt-1 text-sm text-ink/70">{{ $totalJabatan }} jabatan</p>
        </div>
    </x-card>

    <x-card class="flex flex-col justify-between gap-3 shadow-[0_6px_18px_-14px_#003c2659]">
        <h2 class="text-sm font-semibold text-ink/75">Input penghasilan</h2>
        <dl class="space-y-1.5 text-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-x-2"><dt>Sudah input</dt><dd class="font-semibold tabular-nums">{{ $jumlahInput }}</dd></div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-2"><dt>Belum input</dt><dd class="font-semibold tabular-nums">{{ $jumlahBelumInput }}</dd></div>
        </dl>
    </x-card>
</div>

<x-card aria-labelledby="calculation-progress" class="space-y-4 shadow-[0_6px_18px_-14px_#003c2659]">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <h2 id="calculation-progress" class="text-lg font-semibold tracking-tight">Kelengkapan perhitungan</h2>
        @if($jumlahDalamCakupan > 0 && $jumlahBelumDihitung >= 0)
            <p class="text-sm font-semibold text-bank-700">{{ $jumlahTerhitung }} dari {{ $jumlahDalamCakupan }} karyawan terhitung</p>
        @endif
    </div>

    @if($jumlahDalamCakupan > 0 && $jumlahBelumDihitung >= 0)
        <div aria-hidden="true" class="flex h-2 overflow-hidden rounded-full bg-bank-50">
            @foreach($kelengkapan as [$label, $jumlah, $warna])
                <span class="basis-0 {{ $warna }}" style="flex-grow: {{ $jumlah }}"></span>
            @endforeach
        </div>
        <dl class="grid gap-2 @lg/workspace:grid-cols-3">
            @foreach($kelengkapan as [$label, $jumlah, $warna])
                <div class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-sm">
                    <dt class="flex min-w-0 items-center gap-2"><span aria-hidden="true" class="size-2 shrink-0 rounded-full {{ $warna }}"></span>{{ $label }}</dt>
                    <dd class="font-semibold tabular-nums">{{ $jumlah }}</dd>
                </div>
            @endforeach
        </dl>
    @else
        <x-empty-state message="Ringkasan perhitungan belum tersedia untuk periode ini." />
    @endif
</x-card>

<section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold tracking-tight">Penghasilan terhitung terbaru</h2>
        <x-button variant="secondary" :href="route('rekapitulasi.index', compact('bulan', 'tahun'))">Buka rekapitulasi</x-button>
    </div>
    <x-table label="Penghasilan terhitung terbaru">
        <thead>
            <tr>
                <th scope="col">Karyawan</th><th scope="col">Jabatan</th><th scope="col">Metode</th>
                <th scope="col" class="text-right">Bruto</th><th scope="col" class="text-right">PPh 21</th><th scope="col" class="text-right">Gaji bersih</th>
            </tr>
        </thead>
        <tbody>
            @forelse($terbaru as $row)
                <tr>
                    <td class="font-semibold">{{ $row->karyawan->nama }}</td>
                    <td>{{ $row->karyawan->jabatan->nama_jabatan }}</td>
                    <td><x-badge tone="green">{{ $row->pph21->jenis_perhitungan === 'TER' ? 'TER' : 'Pasal 17' }}</x-badge></td>
                    <td><x-rupiah :value="$row->penghasilan_bruto" /></td>
                    <td><x-rupiah :value="$row->pph21->pph_terutang" /></td>
                    <td><x-rupiah :value="$row->gaji_bersih" /></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state message="Belum ada hasil pajak pada periode ini." /></td></tr>
            @endforelse
        </tbody>
    </x-table>
</section>
@endsection
