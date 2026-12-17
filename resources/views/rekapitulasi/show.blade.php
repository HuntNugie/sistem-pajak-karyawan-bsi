@extends('layouts.app')
@section('title', 'Detail PPh 21')

@section('content')
@php
    $income = $pph21->penghasilan;
    $person = $income->karyawan;
    $detail = $pph21->rincian_perhitungan ?? [];
@endphp
<x-page-header title="Detail PPh 21" :description="($detail['nama_karyawan'] ?? $person->nama).' · '.$income->nama_masa_pajak.' '.$income->tahun_pajak">
    <x-button variant="secondary" :href="route('rekapitulasi.index', ['bulan' => $income->masa_pajak, 'tahun' => $income->tahun_pajak])">Kembali ke rekapitulasi</x-button>
</x-page-header>
<x-card>
    <h2 class="text-lg font-bold">Penghasilan dan potongan periode</h2>
    <dl class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach(['Gaji pokok' => $income->gaji_pokok, 'Tunjangan' => $income->tunjangan, 'Bruto bulanan' => $income->penghasilan_bruto, 'Iuran pensiun' => $income->iuran_pensiun, 'PPh 21' => $pph21->pph_terutang, 'Gaji bersih' => $income->gaji_bersih] as $label => $value)
            <div class="rounded-xl bg-bank-50 p-3"><dt class="text-sm text-ink/70">{{ $label }}</dt><dd class="mt-1 font-bold"><x-rupiah :$value /></dd></div>
        @endforeach
    </dl>
</x-card>
<x-card>
    <h2 class="text-lg font-bold">Rincian perhitungan pajak</h2>
    <p class="mt-1 text-sm">{{ $detail['metode'] ?? $pph21->jenis_perhitungan }} · PTKP {{ $detail['status_ptkp'] ?? $person->status_ptkp }} · {{ $detail['nama_jabatan'] ?? $person->jabatan->nama_jabatan }}</p>
    @foreach($detail['peringatan'] ?? [] as $message)
        <p class="mt-2 text-sm text-amber-950">{{ $message }}</p>
    @endforeach
    @if($pph21->jenis_perhitungan === 'TER')
        <p class="mt-3 text-sm">Tarif {{ number_format((float) $pph21->tarif_ter, 2, ',', '.') }}% dari bruto bulanan.</p>
    @else
        <dl class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach(['Bruto akumulasi' => $pph21->penghasilan_bruto, 'Biaya jabatan' => $pph21->biaya_jabatan, 'Iuran pensiun akumulasi' => $pph21->iuran_pensiun, 'Penghasilan neto fiskal' => $pph21->penghasilan_neto, 'Nilai PTKP' => $pph21->ptkp_nilai, 'PKP' => $pph21->pkp, 'PPh setahun' => $pph21->pph_setahun, 'PPh masa sebelumnya' => $pph21->pph_jan_nov] as $label => $value)
                <div><dt class="text-sm text-ink/70">{{ $label }}</dt><dd class="mt-1 font-bold"><x-rupiah :$value /></dd></div>
            @endforeach
        </dl>
        @if($detail['lapisan_pasal17'] ?? [])
            <div class="mt-5"><x-table>
                <thead><tr><th scope="col">Tarif progresif</th><th scope="col">PKP lapisan</th><th scope="col">PPh lapisan</th></tr></thead>
                <tbody>@foreach($detail['lapisan_pasal17'] as $lapisan)<tr><td>{{ $lapisan['tarif_persen'] }}%</td><td><x-rupiah :value="$lapisan['pkp_lapisan']" /></td><td><x-rupiah :value="$lapisan['pph_lapisan']" /></td></tr>@endforeach</tbody>
            </x-table></div>
        @endif
    @endif
    <p class="mt-4 text-xs text-ink/70">Dihitung pada {{ $pph21->calculated_at?->format('d/m/Y H:i') ?? '—' }}.</p>
</x-card>
@endsection
