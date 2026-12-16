
@extends('layouts.app')

@section('title', 'Rekapitulasi PPh 21')
@section('page_title', 'Rekapitulasi PPh 21')

@section('content')
<style>
    .rekap-page { color: #26352d; }
    .rekap-page .summary-card {
        background: #fff;
        border: 1px solid #e5eee8;
        border-radius: 14px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 3px 12px rgba(20, 60, 35, .04);
    }
    .rekap-page .summary-label {
        color: #718078;
        font-size: 13px;
        margin-bottom: 9px;
    }
    .rekap-page .summary-value {
        color: #176b42;
        font-size: 22px;
        font-weight: 700;
        margin: 0;
    }
    .rekap-page .panel {
        background: #fff;
        border: 1px solid #e5eee8;
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .rekap-page .form-control,
    .rekap-page .form-select {
        border-radius: 9px;
        border-color: #dce7df;
        min-height: 40px;
    }
    .rekap-page .btn {
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
    }
    .rekap-page .btn-green {
        background: #176b42;
        color: white;
    }
    .rekap-page .btn-green:hover {
        background: #105633;
        color: white;
    }
    .rekap-page .table th {
        background: #f1f7f3;
        color: #456052;
        font-size: 12px;
        white-space: nowrap;
        padding: 13px 10px;
    }
    .rekap-page .table td {
        font-size: 13px;
        vertical-align: middle;
        padding: 13px 10px;
    }
    .rekap-page .table-responsive {
        border-radius: 10px;
    }
    .rekap-page .status-badge {
        background: #e8f5ed;
        color: #176b42;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
</style>

<div class="rekap-page">

    {{-- Judul dan tombol ekspor --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Rekapitulasi PPh Pasal 21</h4>
            <p class="text-muted mb-0 small">
                Ringkasan dan laporan perhitungan pajak penghasilan karyawan.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('rekapitulasi.print', request()->query()) }}"
               target="_blank" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i> Cetak
            </a>

            <a href="{{ route('rekapitulasi.export-excel', request()->query()) }}"
               class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Excel
            </a>

            <a href="{{ route('rekapitulasi.export-pdf', request()->query()) }}"
               class="btn btn-green">
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </a>
        </div>
    </div>

    {{-- Kartu ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl">
            <div class="summary-card">
                <div class="summary-label">Jumlah Data</div>
                <h4 class="summary-value">
                    {{ number_format($summary['jumlah_record'], 0, ',', '.') }}
                </h4>
                <small class="text-muted">Data perhitungan</small>
            </div>
        </div>

        <div class="col-md-6 col-xl">
            <div class="summary-card">
                <div class="summary-label">Total Penghasilan Bruto</div>
                <h4 class="summary-value">
                    Rp {{ number_format($summary['total_bruto'], 0, ',', '.') }}
                </h4>
                <small class="text-muted">Penghasilan kotor</small>
            </div>
        </div>

        <div class="col-md-6 col-xl">
            <div class="summary-card">
                <div class="summary-label">Total Biaya Jabatan</div>
                <h4 class="summary-value">
                    Rp {{ number_format($summary['total_biaya_jabatan'], 0, ',', '.') }}
                </h4>
                <small class="text-muted">Biaya jabatan</small>
            </div>
        </div>

        <div class="col-md-6 col-xl">
            <div class="summary-card">
                <div class="summary-label">Total Penghasilan Neto</div>
                <h4 class="summary-value">
                    Rp {{ number_format($summary['total_neto'], 0, ',', '.') }}
                </h4>
                <small class="text-muted">Penghasilan bersih</small>
            </div>
        </div>

        <div class="col-md-6 col-xl">
            <div class="summary-card">
                <div class="summary-label">Total PPh 21</div>
                <h4 class="summary-value">
                    Rp {{ number_format($summary['total_pph21'], 0, ',', '.') }}
                </h4>
                <small class="text-muted">Pajak terutang</small>
            </div>
        </div>
    </div>

    {{-- Filter data --}}
    <div class="panel">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-funnel text-success"></i>
            <h6 class="fw-bold mb-0">Filter Rekapitulasi</h6>
        </div>

        <form action="{{ route('rekapitulasi.index') }}" method="GET">
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Bulan</label>
                    <select name="bulan" class="form-select">
                        <option value="">Semua Bulan</option>
                        @foreach([
                            1=>'Januari', 2=>'Februari', 3=>'Maret',
                            4=>'April', 5=>'Mei', 6=>'Juni',
                            7=>'Juli', 8=>'Agustus', 9=>'September',
                            10=>'Oktober', 11=>'November', 12=>'Desember'
                        ] as $nomor => $nama)
                            <option value="{{ $nomor }}"
                                {{ (string)$filters['bulan'] === (string)$nomor ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tahun</label>
                    <select name="tahun" class="form-select">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunOptions as $tahun)
                            <option value="{{ $tahun }}"
                                {{ (string)$filters['tahun'] === (string)$tahun ? 'selected' : '' }}>
                                {{ $tahun }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Karyawan</label>
                    <select name="id_karyawan" class="form-select">
                        <option value="">Semua Karyawan</option>
                        @foreach($karyawanOptions as $karyawan)
                            <option value="{{ $karyawan->id_karyawan }}"
                                {{ (string)$filters['id_karyawan'] === (string)$karyawan->id_karyawan ? 'selected' : '' }}>
                                {{ $karyawan->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Cari Karyawan</label>
                    <input type="text" name="q" class="form-control"
                           value="{{ $filters['q'] }}"
                           placeholder="Nama atau NIP...">
                </div>

                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-green flex-grow-1">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                    <a href="{{ route('rekapitulasi.index') }}"
                       class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel rekapitulasi --}}
    <div class="panel">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-1">Data Rekapitulasi</h6>
                <small class="text-muted">
                    Menampilkan {{ $rekapList->count() }} dari
                    {{ $rekapList->total() }} data.
                </small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Karyawan</th>
                        <th>Periode</th>
                        <th>Penghasilan Bruto</th>
                        <th>Biaya Jabatan</th>
                        <th>Penghasilan Neto</th>
                        <th>PPh 21</th>
                        <th>Jenis Perhitungan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($rekapList as $index => $rekap)
                        @php
                            $penghasilan = $rekap->penghasilan;
                            $karyawan = $penghasilan?->karyawan;
                            $bulanNama = [
                                1=>'Januari', 2=>'Februari', 3=>'Maret',
                                4=>'April', 5=>'Mei', 6=>'Juni',
                                7=>'Juli', 8=>'Agustus', 9=>'September',
                                10=>'Oktober', 11=>'November', 12=>'Desember'
                            ];
                        @endphp

                        <tr>
                            <td>{{ $rekapList->firstItem() + $index }}</td>

                            <td>
                                <div class="fw-semibold">
                                    {{ $karyawan?->nama ?? '-' }}
                                </div>
                                <small class="text-muted">
                                    {{ $karyawan?->nip ?? '-' }}
                                </small>
                            </td>

                            <td>
                                {{ $bulanNama[$penghasilan?->masa_pajak] ?? '-' }}
                                {{ $penghasilan?->tahun_pajak ?? '' }}
                            </td>

                            <td>
                                Rp {{ number_format($rekap->penghasilan_bruto ?? 0, 0, ',', '.') }}
                            </td>

                            <td>
                                Rp {{ number_format($rekap->biaya_jabatan ?? 0, 0, ',', '.') }}
                            </td>

                            <td>
                                Rp {{ number_format($rekap->penghasilan_neto ?? 0, 0, ',', '.') }}
                            </td>

                            <td class="fw-bold text-success">
                                Rp {{ number_format($rekap->pph_terutang ?? 0, 0, ',', '.') }}
                            </td>

                            <td>
                                <span class="status-badge">
                                    {{ $rekap->jenis_perhitungan ?? '-' }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('rekapitulasi.show', $rekap->id_pph21) }}"
                                   class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <i class="bi bi-inbox fs-2 text-muted"></i>
                                <p class="fw-semibold mt-2 mb-1">Belum Ada Data Rekapitulasi</p>
                                <small class="text-muted">
                                    Data belum tersedia atau tidak sesuai dengan filter pencarian.
                                </small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $rekapList->links() }}
        </div>
    </div>

</div>
@endsection
