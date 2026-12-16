
@extends('layouts.app')

@section('title', 'Data Jabatan')
@section('page_title', 'Data Jabatan')
@section('page_subtitle', 'Kelola data jabatan dan tunjangan karyawan')

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg bg-red-100 p-4 text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Daftar Jabatan</h2>
            <p class="text-sm text-gray-500">
                Informasi jabatan dan tunjangan karyawan.
            </p>
        </div>

        <a href="{{ route('jabatan.create') }}"
           class="rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800">
            + Tambah Jabatan
        </a>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('jabatan.index') }}"
              class="flex flex-wrap items-end gap-4">

            <div class="min-w-52 flex-1">
                <label class="mb-1 block text-sm font-medium">Cari Jabatan</label>
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Masukkan nama jabatan"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
            </div>

            <div class="min-w-48">
                <label class="mb-1 block text-sm font-medium">Filter Tunjangan</label>
                <select name="tunjangan"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    <option value="">Semua Tunjangan</option>
                    <option value="ada" @selected($tunjanganFilter === 'ada')>
                        Memiliki Tunjangan
                    </option>
                    <option value="nol" @selected($tunjanganFilter === 'nol')>
                        Tanpa Tunjangan
                    </option>
                </select>
            </div>

            <button type="submit"
                    class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white">
                Cari
            </button>

            <a href="{{ route('jabatan.index') }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm">
                Reset
            </a>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-emerald-50 text-emerald-900">
                    <tr>
                        <th class="px-5 py-4">No.</th>
                        <th class="px-5 py-4">Nama Jabatan</th>
                        <th class="px-5 py-4">Tunjangan Jabatan</th>
                        <th class="px-5 py-4">Jumlah Karyawan</th>
                        <th class="px-5 py-4">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($jabatanList as $index => $jabatan)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4">
                                {{ $jabatanList->firstItem() + $index }}
                            </td>

                            <td class="px-5 py-4 font-medium text-gray-800">
                                {{ $jabatan->nama_jabatan }}
                            </td>

                            <td class="px-5 py-4">
                                Rp {{ number_format((float) $jabatan->tunjangan_jabatan, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $jabatan->karyawan_count }} orang
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('jabatan.edit', $jabatan->id_jabatan) }}"
                                   class="font-medium text-emerald-700">
                                    Edit
                                </a>

                                <form action="{{ route('jabatan.destroy', $jabatan->id_jabatan) }}"
                                      method="POST" class="ml-3 inline"
                                      onsubmit="return confirm('Yakin ingin menghapus jabatan ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="font-medium text-red-600">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"
                                class="px-5 py-10 text-center text-gray-500">
                                Belum ada data jabatan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-100 p-4">
            {{ $jabatanList->links() }}
        </div>
    </div>
</div>
@endsection
