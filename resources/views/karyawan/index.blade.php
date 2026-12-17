@extends('layouts.app')
@section('title', 'Data Karyawan')

@section('content')
<x-page-header title="Data Karyawan" description="Kelola identitas, jabatan, dan status PTKP karyawan."><x-button :href="route('karyawan.create')">Tambah karyawan</x-button></x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1.5fr_1fr_1fr_1fr_auto] xl:items-end">
        <x-input name="q" label="Nama atau NIP" :value="$search" />
        <x-select name="id_jabatan" label="Jabatan">
            <option value="">Semua jabatan</option>
            @foreach($jabatanOptions as $job)<option value="{{ $job->id_jabatan }}" @selected((int)$idJabatan === $job->id_jabatan)>{{ $job->nama_jabatan }}</option>@endforeach
        </x-select>
        <x-select name="status_ptkp" label="PTKP">
            <option value="">Semua PTKP</option>
            @foreach($ptkpOptions as $ptkp)<option value="{{ $ptkp->status_ptkp }}" @selected($statusPtkp === $ptkp->status_ptkp)>{{ $ptkp->status_ptkp }}</option>@endforeach
        </x-select>
        <x-select name="kategori_ter" label="Kategori TER">
            <option value="">Semua kategori</option>
            @foreach(['A', 'B', 'C'] as $category)<option value="{{ $category }}" @selected($kategoriTer === $category)>{{ $category }}</option>@endforeach
        </x-select>
        <x-select name="status_kerja" label="Status kerja">
            <option value="">Semua status</option>
            <option value="aktif" @selected($statusKerja === 'aktif')>Aktif</option>
            <option value="berhenti" @selected($statusKerja === 'berhenti')>Berhenti</option>
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<x-table>
    <thead><tr><th scope="col">NIP</th><th scope="col">Nama</th><th scope="col">Jabatan</th><th scope="col">PTKP</th><th scope="col">TER</th><th scope="col">Status kerja</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
        @forelse($karyawanList as $row)
            <tr><td>{{ $row->nip ?: '—' }}</td><td><a class="font-semibold text-bank-700 hover:underline" href="{{ route('karyawan.show', $row) }}">{{ $row->nama }}</a></td><td>{{ $row->jabatan->nama_jabatan }}</td><td>{{ $row->status_ptkp }}</td><td>{{ $row->kategori_ter }}</td><td><x-badge :tone="$row->status_kerja === 'aktif' ? 'green' : 'neutral'">{{ ucfirst($row->status_kerja) }}</x-badge></td>
                <td><div class="flex items-center gap-2"><x-button variant="secondary" :href="route('karyawan.show', $row)">Detail</x-button><x-button variant="secondary" :href="route('karyawan.edit', $row)">Edit</x-button>@if(!$row->penghasilan_count)<x-delete-form :action="route('karyawan.destroy', $row)" :message="'Hapus data karyawan '.$row->nama.'?'" />@else<x-badge>Memiliki riwayat</x-badge>@endif</div></td></tr>
        @empty<tr><td colspan="7"><x-empty-state message="Karyawan tidak ditemukan." /></td></tr>@endforelse
    </tbody>
</x-table>
<x-pagination :paginator="$karyawanList" />
@endsection
