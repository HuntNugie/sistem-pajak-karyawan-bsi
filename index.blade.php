
@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 p-6">

    <div class="mb-8">
        <h1 class="text-3xl font-bold text-emerald-900">
            Dashboard
        </h1>
        <p class="text-gray-500 mt-2">
            Sistem Informasi Akuntansi Perhitungan PPh Pasal 21
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500">Total Karyawan</p>
            <h2 class="text-3xl font-bold text-emerald-700">
                {{ $totalKaryawan ?? 0 }}
            </h2>
        </div>

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500">Total Jabatan</p>
            <h2 class="text-3xl font-bold text-emerald-700">
                {{ $totalJabatan ?? 0 }}
            </h2>
        </div>

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500">Total Penghasilan</p>
            <h2 class="text-3xl font-bold text-emerald-700">
                {{ $totalPenghasilan ?? 0 }}
            </h2>
        </div>

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500">Total PPh 21</p>
            <h2 class="text-xl font-bold text-emerald-700">
                Rp {{ number_format((float) ($totalPph21 ?? 0), 0, ',', '.') }}
            </h2>
        </div>

    </div>

    <div class="mt-8 bg-white p-6 rounded-xl shadow">
        <h2 class="text-xl font-bold text-emerald-900 mb-3">
            Selamat Datang!
        </h2>
        <p class="text-gray-600">
            Sistem Informasi Akuntansi Perhitungan dan
            Rekapitulasi PPh Pasal 21 PT Bank Syariah
            Indonesia KCP Astana Anyar.
        </p>
    </div>

</div>
@endsection
