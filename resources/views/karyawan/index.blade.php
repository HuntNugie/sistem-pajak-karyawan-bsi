
@extends('layouts.app')

@section('title', 'Data Karyawan')
@section('page_title', 'Data Karyawan')
@section('page_subtitle', 'Kelola data karyawan PT Bank Syariah Indonesia KCP Astana Anyar')

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Daftar Karyawan</h2>
            <p class="text-sm text-gray-500">Data identitas dan status perpajakan karyawan.</p>
        </div>

        <a href="{{ route('karyawan.create') }}"
           class="rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800">
            + Tambah Karyawan
        </a>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('karyawan.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium">Cari Karyawan</label>
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Nama atau NIP"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Jabatan</label>
                <select name="id_jabatan" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    <option value="">Semua Jabatan</option>
                    @foreach($jabatanOptions as $jabatan)
                        <option value="{{ $jabatan->id_jabatan }}"
                            @selected($idJabatan == $jabatan->id_jabatan)>
                            {{ $jabatan->nama_jabatan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Status PTKP</label>
                <select name="status_ptkp" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    <option value="">Semua Status</option>
                    @foreach($ptkpOptions as $ptkp)
                        <option value="{{ $ptkp->status_ptkp }}"
                            @selected($statusPtkp == $ptkp->status_ptkp)>
                            {{ $ptkp->status_ptkp }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Kategori TER</label>
                <select name="kategori_ter" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    <option value="">Semua Kategori</option>
                    @foreach(['A', 'B', 'C'] as $kategori)
                        <option value="{{ $kategori }}"
                            @selected($kategoriTer == $kategori)>
                            Kategori {{ $kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2 md:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white">
                    Cari Data
                </button>
                <a href="{{ route('karyawan.index') }}"
                   class="rounded-lg border border-gray-300 px-5 py-2 text-sm">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-emerald-50 text-emerald-900">
                    <tr>
                        <th class="px-4 py-4">No.</th>
                        <th class="px-4 py-4">NIP</th>
                        <th class="px-4 py-4">Nama Karyawan</th>
                        <th class="px-4 py-4">Jabatan</th>
                        <th class="px-4 py-4">Status PTKP</th>
                        <th class="px-4 py-4">Status Kerja</th>
                        <th class="px-4 py-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($karyawanList as $index => $karyawan)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                {{ $karyawanList->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-3">{{ $karyawan->nip ?: '-' }}</td>
                            <td class="px-4 py-3 font-medium">{{ $karyawan->nama }}</td>
                            <td class="px-4 py-3">{{ $karyawan->jabatan->nama_jabatan ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $karyawan->status_ptkp }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-3 py-1 text-xs font-medium
                                    {{ $karyawan->status_kerja === 'aktif'
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-red-100 text-red-700' }}">
                                    {{ ucfirst($karyawan->status_kerja) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('karyawan.show', $karyawan->id_karyawan) }}"
                                   class="font-medium text-blue-600">Detail</a>
                                <a href="{{ route('karyawan.edit', $karyawan->id_karyawan) }}"
                                   class="ml-2 font-medium text-emerald-700">Edit</a>
                                <form action="{{ route('karyawan.destroy', $karyawan->id_karyawan) }}"
                                      method="POST" class="ml-2 inline"
                                      onsubmit="return confirm('Yakin ingin menghapus data karyawan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-medium text-red-600">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-gray-500">
                                Belum ada data karyawan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-100 p-4">
            {{ $karyawanList->links() }}
        </div>
    </div>
</div>
@endsection
