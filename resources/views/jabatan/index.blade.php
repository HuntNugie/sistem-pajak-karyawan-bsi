@extends('layouts.app')
@section('title', 'Master Jabatan')

@section('content')
<x-page-header title="Master Jabatan" description="Kelola jabatan serta nilai awal gaji pokok dan tunjangan.">
    <x-button :href="route('jabatan.create')">Tambah jabatan</x-button>
</x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] sm:items-end">
        <x-input name="q" label="Cari jabatan" :value="$search" />
        <x-select name="tunjangan" label="Tunjangan">
            <option value="">Semua</option>
            <option value="ada" @selected($tunjanganFilter === 'ada')>Ada tunjangan</option>
            <option value="nol" @selected($tunjanganFilter === 'nol')>Tanpa tunjangan</option>
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<x-table>
    <caption class="sr-only">Daftar master jabatan</caption>
    <thead>
        <tr>
            <th scope="col">Kode</th>
            <th scope="col">Jabatan</th>
            <th scope="col" class="text-right">Gaji pokok default</th>
            <th scope="col" class="text-right">Tunjangan default</th>
            <th scope="col" class="text-right">Jumlah karyawan</th>
            <th scope="col">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($jabatanList as $jabatan)
            <tr>
                <td class="whitespace-nowrap tabular-nums">{{ $jabatan->kode_jabatan }}</td>
                <td class="max-w-64 wrap-break-word font-semibold">{{ $jabatan->nama_jabatan }}</td>
                <td><x-rupiah :value="$jabatan->gaji_pokok_default" /></td>
                <td><x-rupiah :value="$jabatan->tunjangan_jabatan" /></td>
                <td class="text-right tabular-nums">{{ $jabatan->karyawan_count }}</td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-button variant="secondary" :href="route('jabatan.edit', $jabatan)">Edit</x-button>
                        @if($jabatan->karyawan_count)
                            <x-badge tone="neutral">Sedang digunakan</x-badge>
                        @else
                            <x-delete-form :action="route('jabatan.destroy', $jabatan)" :message="'Hapus jabatan '.$jabatan->nama_jabatan.'?'" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state :message="$search !== '' || $tunjanganFilter !== '' ? 'Tidak ada jabatan yang cocok dengan filter.' : 'Belum ada jabatan yang ditambahkan.'" /></td></tr>
        @endforelse
    </tbody>
</x-table>
<x-pagination :paginator="$jabatanList" />
@endsection
