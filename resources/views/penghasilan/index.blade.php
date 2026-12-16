@extends('layouts.app')
@section('title', 'Input Penghasilan')

@section('content')
<x-page-header title="Input Penghasilan" description="Catat penghasilan bulanan. PPh 21 dan gaji bersih dihitung saat data disimpan.">
    <x-button :href="route('penghasilan.create')">Tambah penghasilan</x-button>
</x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[1.25fr_1fr_1fr_1.5fr_1fr_auto] xl:items-end">
        <x-input name="q" label="Nama atau NIP" :value="$search" />
        <x-period-fields :$bulan :$tahun :years="$tahunOptions->push($tahun)->unique()->sortDesc()" all-months />
        <x-select name="id_karyawan" label="Karyawan">
            <option value="">Semua karyawan</option>
            @foreach($karyawanOptions as $person)<option value="{{ $person->id_karyawan }}" @selected((int) $idKaryawan === $person->id_karyawan)>{{ $person->nama }}</option>@endforeach
        </x-select>
        <x-select name="status" label="Status perhitungan">
            <option value="">Semua</option><option value="terhitung" @selected(request('status') === 'terhitung')>Terhitung</option><option value="koreksi" @selected(request('status') === 'koreksi')>Memerlukan koreksi</option>
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<x-table>
    <thead><tr><th scope="col">Karyawan</th><th scope="col">Periode</th><th scope="col">Gaji pokok</th><th scope="col">Tunjangan</th><th scope="col">Bruto</th><th scope="col">Iuran pensiun</th><th scope="col">PPh 21</th><th scope="col">Gaji bersih</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
        @forelse($penghasilanList as $row)
            <tr><td class="font-semibold">{{ $row->karyawan->nama }}</td><td class="whitespace-nowrap">{{ $row->nama_masa_pajak }} {{ $row->tahun_pajak }}</td>
                @foreach([$row->gaji_pokok, $row->tunjangan, $row->penghasilan_bruto, $row->iuran_pensiun, $row->pph21?->pph_terutang, $row->gaji_bersih] as $value)<td><x-rupiah :$value /></td>@endforeach
                <td><x-badge :tone="$row->pph21 ? 'green' : 'gold'">{{ $row->pph21 ? 'Terhitung' : 'Memerlukan koreksi' }}</x-badge></td>
                <td><div class="flex gap-2"><x-button variant="secondary" :href="route('penghasilan.edit', $row)">Edit</x-button><x-delete-form :action="route('penghasilan.destroy', $row)" message="Hapus penghasilan ini dan perbarui hasil pajak yang terdampak?" /></div></td>
            </tr>
        @empty<tr><td colspan="10"><x-empty-state message="Penghasilan tidak ditemukan." /></td></tr>@endforelse
    </tbody>
</x-table>
<x-pagination :paginator="$penghasilanList" />
@endsection
