@extends('layouts.app')
@section('title', 'Master Jabatan')

@section('content')
<x-page-header title="Master Jabatan" description="Kelola jabatan dan tunjangan default karyawan.">
    <x-button :href="route('jabatan.create')">Tambah jabatan</x-button>
</x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-[2fr_1fr_auto] sm:items-end">
        <x-input name="q" label="Cari jabatan" :value="$search" />
        <x-select name="tunjangan" label="Tunjangan">
            <option value="">Semua</option><option value="ada" @selected($tunjanganFilter === 'ada')>Ada tunjangan</option><option value="nol" @selected($tunjanganFilter === 'nol')>Tanpa tunjangan</option>
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<x-table>
    <thead><tr><th scope="col">Kode</th><th scope="col">Jabatan</th><th scope="col">Tunjangan</th><th scope="col">Karyawan</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
        @forelse($jabatanList as $jabatan)
            <tr><td>{{ $jabatan->kode_jabatan }}</td><td class="font-semibold">{{ $jabatan->nama_jabatan }}</td><td><x-rupiah :value="$jabatan->tunjangan_jabatan" /></td><td>{{ $jabatan->karyawan_count }}</td><td><div class="flex gap-2"><x-button variant="secondary" :href="route('jabatan.edit', $jabatan)">Edit</x-button>@if(!$jabatan->karyawan_count)<x-delete-form :action="route('jabatan.destroy', $jabatan)" />@endif</div></td></tr>
        @empty<tr><td colspan="5"><x-empty-state message="Jabatan tidak ditemukan." /></td></tr>@endforelse
    </tbody>
</x-table>
<x-pagination :paginator="$jabatanList" />
@endsection
