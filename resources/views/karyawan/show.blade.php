@extends('layouts.app')
@section('title', 'Detail Karyawan')

@section('content')
@php($status = \App\StatusPtkp::tryFrom($karyawan->status_ptkp))
<x-page-header :title="$karyawan->nama" :description="$karyawan->jabatan->nama_jabatan">
    <x-button variant="secondary" :href="route('karyawan.index')">Kembali</x-button>
    <x-button :href="route('karyawan.edit', $karyawan)">Edit karyawan</x-button>
</x-page-header>
<x-card>
    <dl class="grid gap-5 text-sm sm:grid-cols-2 xl:grid-cols-3">
        @foreach([
            'NIP' => $karyawan->nip ?: '—',
            'Jabatan' => $karyawan->jabatan->nama_jabatan,
            'Status perkawinan' => $status ? ($status->statusPerkawinan() === 'TK' ? 'Tidak kawin' : 'Kawin') : '—',
            'Jumlah tanggungan' => $status?->tanggungan() ?? '—',
            'PTKP / TER' => $karyawan->status_ptkp.' / '.$karyawan->ptkp->kategori_ter,
            'Status kerja' => $karyawan->status_kerja === 'aktif' ? 'Aktif' : 'Berhenti · '.\App\Models\Penghasilan::namaBulan($karyawan->bulan_berhenti).' '.$karyawan->tahun_berhenti,
        ] as $label => $value)
            <div><dt class="text-ink/70">{{ $label }}</dt><dd class="mt-1 font-semibold">{{ $value }}</dd></div>
        @endforeach
    </dl>
</x-card>
<h2 class="text-lg font-bold">Riwayat penghasilan</h2>
<x-table>
    <thead><tr><th scope="col">Periode</th><th scope="col">Gaji pokok</th><th scope="col">Tunjangan</th><th scope="col">Bruto</th><th scope="col">Iuran pensiun</th><th scope="col">PPh 21</th><th scope="col">Gaji bersih</th></tr></thead>
    <tbody>
        @forelse($karyawan->penghasilan as $row)
            <tr>
                <td class="whitespace-nowrap">{{ $row->nama_masa_pajak }} {{ $row->tahun_pajak }}</td>
                @foreach([$row->gaji_pokok, $row->tunjangan, $row->penghasilan_bruto, $row->iuran_pensiun, $row->pph21?->pph_terutang, $row->gaji_bersih] as $value)<td><x-rupiah :$value /></td>@endforeach
            </tr>
        @empty<tr><td colspan="7"><x-empty-state message="Belum ada riwayat penghasilan." /></td></tr>@endforelse
    </tbody>
</x-table>
@endsection
