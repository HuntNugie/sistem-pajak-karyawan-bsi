
@extends('layouts.app')

@section('title', 'Perhitungan PPh 21')
@section('page_title', 'Perhitungan PPh Pasal 21')
@section('page_subtitle', 'Perhitungan dan rekapitulasi pajak penghasilan karyawan.')

@section('content')

@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $formatRupiah = fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
@endphp

<div class="space-y-6">

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <p class="text-sm text-gray-500">Total Penghasilan Bruto</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-2">
                {{ $formatRupiah($totalBrutoPeriode) }}
            </h3>
            <p class="text-xs text-gray-400 mt-2">
                {{ $namaBulan[$bulan] ?? '-' }} {{ $tahun }}
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <p class="text-sm text-gray-500">Total PPh Pasal 21 Terutang</p>
            <h3 class="text-2xl font-bold text-emerald-700 mt-2">
                {{ $formatRupiah($totalPphPeriode) }}
            </h3>
            <p class="text-xs text-gray-400 mt-2">
                {{ $namaBulan[$bulan] ?? '-' }} {{ $tahun }}
            </p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 text-lg mb-1">Daftar Perhitungan PPh 21</h3>
        <p class="text-sm text-gray-500 mb-5">Pilih periode dan cari data karyawan.</p>

        <form method="GET" action="{{ route('pph21.index') }}"
              class="grid grid-cols-1 md:grid-cols-5 gap-3">

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Bulan</label>
                <select name="bulan" class="w-full rounded-lg border-gray-300 text-sm">
                    @foreach($namaBulan as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected((int)$bulan === $nomor)>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Tahun</label>
                <select name="tahun" class="w-full rounded-lg border-gray-300 text-sm">
                    @foreach($tahunOptions as $opsiTahun)
                        <option value="{{ $opsiTahun }}" @selected((int)$tahun === (int)$opsiTahun)>
                            {{ $opsiTahun }}
                        </option>
                    @endforeach
                    @if(!$tahunOptions->contains((int)$tahun))
                        <option value="{{ $tahun }}" selected>{{ $tahun }}</option>
                    @endif
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Status</option>
                    <option value="sudah" @selected($status === 'sudah')>Sudah dihitung</option>
                    <option value="belum" @selected($status === 'belum')>Belum dihitung</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Cari Karyawan</label>
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Nama atau NIP..."
                       class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">
                    Cari
                </button>
                <a href="{{ route('pph21.index') }}"
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg px-4 py-2 text-sm">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Hitung Periode --}}
    <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h3 class="font-bold text-emerald-900">Perhitungan Otomatis Satu Periode</h3>
                <p class="text-sm text-emerald-700 mt-1">
                    Hitung PPh Pasal 21 seluruh karyawan pada periode yang dipilih.
                </p>
            </div>

            <form action="{{ route('pph21.calculate-period') }}" method="POST"
                  onsubmit="return confirm('Yakin ingin menghitung PPh 21 seluruh karyawan pada periode ini?')">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">

                <button type="submit"
                        class="bg-emerald-700 hover:bg-emerald-800 text-white px-5 py-3 rounded-xl font-semibold text-sm">
                    Hitung Semua PPh 21
                </button>
            </form>
        </div>
    </div>

    {{-- Tabel Data --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100">
            <h3 class="font-bold text-gray-800">Rincian Perhitungan Karyawan</h3>
            <p class="text-sm text-gray-500 mt-1">
                {{ $namaBulan[$bulan] ?? '-' }} {{ $tahun }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-4">No.</th>
                        <th class="px-5 py-4">Karyawan</th>
                        <th class="px-5 py-4">Jabatan</th>
                        <th class="px-5 py-4">Status PTKP</th>
                        <th class="px-5 py-4 text-right">Penghasilan Bruto</th>
                        <th class="px-5 py-4 text-right">PPh 21 Terutang</th>
                        <th class="px-5 py-4 text-center">Status</th>
                        <th class="px-5 py-4 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($penghasilanList as $index => $penghasilan)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4 text-gray-500">
                                {{ $penghasilanList->firstItem() + $index }}
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-gray-800">
                                    {{ $penghasilan->karyawan->nama ?? '-' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    NIP: {{ $penghasilan->karyawan->nip ?? '-' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ $penghasilan->karyawan->jabatan->nama_jabatan ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ $penghasilan->karyawan->ptkp->status_ptkp ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium">
                                {{ $formatRupiah($penghasilan->penghasilan_bruto) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-emerald-700">
                                @if($penghasilan->pph21)
                                    {{ $formatRupiah($penghasilan->pph21->pph_terutang) }}
                                @else
                                    -
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($penghasilan->pph21)
                                    <span class="rounded-full bg-green-100 text-green-700 px-3 py-1 text-xs font-semibold">
                                        Sudah dihitung
                                    </span>
                                @else
                                    <span class="rounded-full bg-yellow-100 text-yellow-700 px-3 py-1 text-xs font-semibold">
                                        Belum dihitung
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center">
                                <form action="{{ route('pph21.calculate-single', $penghasilan) }}"
                                      method="POST"
                                      onsubmit="return confirm('Hitung PPh 21 untuk karyawan ini?')">
                                    @csrf
                                    <button type="submit"
                                            class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg text-xs font-semibold">
                                        {{ $penghasilan->pph21 ? 'Hitung Ulang' : 'Hitung PPh' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <p class="font-semibold text-gray-600">Belum ada data penghasilan.</p>
                                <p class="text-sm text-gray-400 mt-1">
                                    Tidak ditemukan data karyawan pada periode yang dipilih.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5 border-t border-gray-100">
            {{ $penghasilanList->links() }}
        </div>
    </div>

</div>

@endsection
