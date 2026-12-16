
@extends('layouts.app')

@section('title', 'Data Penghasilan')
@section('page_title', 'Data Penghasilan')
@section('page_subtitle', 'Pengelolaan penghasilan karyawan sebagai dasar perhitungan PPh Pasal 21.')

@section('content')

<style>
    .ph-wrap { color:#263b32; }
    .ph-card { background:#fff; border:1px solid #e5eee8; border-radius:14px; padding:20px; margin-bottom:20px; }
    .ph-title { font-size:17px; font-weight:700; color:#174c35; margin-bottom:5px; }
    .ph-muted { font-size:13px; color:#718078; }
    .ph-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:12px; align-items:end; }
    .ph-field label { display:block; font-size:13px; font-weight:600; margin-bottom:6px; color:#40594a; }
    .ph-field input,.ph-field select { width:100%; padding:10px 12px; border:1px solid #dce7df; border-radius:8px; background:white; font-size:13px; }
    .ph-btn { display:inline-block; border:0; border-radius:8px; padding:9px 14px; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; }
    .ph-primary { background:#176b45; color:white; }
    .ph-light { background:#edf4ef; color:#176b45; }
    .ph-danger { background:#fff0ef; color:#bd3939; }
    .ph-table-wrap { overflow-x:auto; margin-top:15px; }
    .ph-table { width:100%; border-collapse:collapse; min-width:950px; font-size:13px; }
    .ph-table th { background:#f3f7f4; color:#42604e; text-align:left; padding:12px; white-space:nowrap; }
    .ph-table td { border-bottom:1px solid #edf1ee; padding:12px; vertical-align:middle; }
    .ph-badge { display:inline-block; padding:5px 9px; border-radius:20px; font-size:11px; font-weight:700; }
    .ph-done { background:#eaf7ef; color:#176b45; }
    .ph-pending { background:#fff5df; color:#986b13; }
    .ph-actions { display:flex; gap:6px; align-items:center; }
    .ph-alert { padding:12px 15px; border-radius:9px; margin-bottom:16px; font-size:13px; }
    .ph-success { background:#eaf7ef; color:#176b45; }
    .ph-error { background:#fff0ef; color:#a83232; }
    .ph-summary { background:#f1f7f3; padding:15px; border-radius:10px; }
    @media(max-width:600px) { .ph-card { padding:14px; } }
</style>

<div class="ph-wrap">

    @if(session('success'))
        <div class="ph-alert ph-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="ph-alert ph-error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="ph-alert ph-error">
            <strong>Terjadi kesalahan:</strong>
            <ul style="margin:7px 0 0 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ph-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
                <div class="ph-title">Data Penghasilan Karyawan</div>
                <div class="ph-muted">Kelola data gaji dan penghasilan bulanan karyawan.</div>
            </div>
            <a href="{{ route('penghasilan.create') }}" class="ph-btn ph-primary">+ Tambah Penghasilan</a>
        </div>
    </div>

    <div class="ph-card">
        <div class="ph-title">Filter Data</div>
        <p class="ph-muted">Cari dan sesuaikan data berdasarkan karyawan dan masa pajak.</p>

        <form action="{{ route('penghasilan.index') }}" method="GET" style="margin-top:16px;">
            <div class="ph-grid">
                <div class="ph-field">
                    <label>Nama atau NIP Karyawan</label>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Masukkan nama atau NIP...">
                </div>

                <div class="ph-field">
                    <label>Bulan Pajak</label>
                    <select name="bulan">
                        <option value="">Semua Bulan</option>
                        @foreach(range(1,12) as $angka)
                            <option value="{{ $angka }}" @selected((string)$bulan === (string)$angka)>
                                {{ \App\Models\Penghasilan::namaBulan($angka) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ph-field">
                    <label>Tahun Pajak</label>
                    <select name="tahun">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunOptions as $tahunOption)
                            <option value="{{ $tahunOption }}" @selected((string)$tahun === (string)$tahunOption)>
                                {{ $tahunOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ph-field">
                    <label>Karyawan</label>
                    <select name="id_karyawan">
                        <option value="">Semua Karyawan</option>
                        @foreach($karyawanOptions as $karyawan)
                            <option value="{{ $karyawan->id_karyawan }}" @selected((string)$idKaryawan === (string)$karyawan->id_karyawan)>
                                {{ $karyawan->nama }} ({{ $karyawan->nip ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ph-actions">
                    <button type="submit" class="ph-btn ph-primary">Terapkan Filter</button>
                    <a href="{{ route('penghasilan.index') }}" class="ph-btn ph-light">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <div class="ph-card">
        <div class="ph-title">Daftar Penghasilan</div>
        <p class="ph-muted">
            Menampilkan {{ $penghasilanList->firstItem() ?? 0 }}
            sampai {{ $penghasilanList->lastItem() ?? 0 }}
            dari {{ $penghasilanList->total() }} data.
        </p>

        <div class="ph-table-wrap">
            <table class="ph-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Karyawan</th>
                        <th>NIP</th>
                        <th>Masa Pajak</th>
                        <th>Gaji Pokok</th>
                        <th>Tunjangan</th>
                        <th>Penghasilan Bruto</th>
                        <th>Iuran Pensiun</th>
                        <th>Status PPh 21</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penghasilanList as $penghasilan)
                        <tr>
                            <td>{{ $penghasilanList->firstItem() + $loop->index }}</td>

                            <td>
                                <strong>{{ $penghasilan->karyawan->nama ?? '-' }}</strong>
                                <div class="ph-muted">
                                    {{ $penghasilan->karyawan->jabatan->nama_jabatan ?? '-' }}
                                </div>
                            </td>

                            <td>{{ $penghasilan->karyawan->nip ?? '-' }}</td>

                            <td>
                                {{ $penghasilan->nama_masa_pajak }}
                                {{ $penghasilan->tahun_pajak }}
                            </td>

                            <td>Rp {{ number_format((float)$penghasilan->gaji_pokok, 0, ',', '.') }}</td>

                            <td>Rp {{ number_format((float)$penghasilan->tunjangan, 0, ',', '.') }}</td>

                            <td>
                                <strong>Rp {{ number_format((float)$penghasilan->penghasilan_bruto, 0, ',', '.') }}</strong>
                            </td>

                            <td>Rp {{ number_format((float)$penghasilan->iuran_pensiun, 0, ',', '.') }}</td>

                            <td>
                                @if($penghasilan->pph21)
                                    <span class="ph-badge ph-done">Sudah Dihitung</span>
                                @else
                                    <span class="ph-badge ph-pending">Belum Dihitung</span>
                                @endif
                            </td>

                            <td>
                                <div class="ph-actions">
                                    <a href="{{ route('penghasilan.edit', $penghasilan) }}" class="ph-btn ph-light">Edit</a>

                                    <form action="{{ route('penghasilan.destroy', $penghasilan) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus data penghasilan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ph-btn ph-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align:center;padding:25px;color:#718078;">
                                Belum ada data penghasilan. Silakan tambahkan data terlebih dahulu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:18px;">
            {{ $penghasilanList->links() }}
        </div>
    </div>

</div>
@endsection
