 
@extends('layouts.app')

@section('title', 'Parameter Pajak')
@section('page_title', 'Parameter Pajak')
@section('page_subtitle', 'Pengelolaan data PTKP, tarif TER, tarif Pasal 17, dan biaya jabatan.')

@section('content')

<style>
    .pp-wrap { color: #263b32; }
    .pp-card { background: #fff; border: 1px solid #e5eee8; border-radius: 14px; padding: 20px; margin-bottom: 20px; }
    .pp-heading { font-size: 17px; font-weight: 700; margin-bottom: 5px; color: #174c35; }
    .pp-muted { color: #718078; font-size: 13px; }
    .pp-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
    .pp-tab { padding: 10px 16px; border-radius: 9px; background: #f0f5f1; color: #476454; text-decoration: none; font-size: 13px; font-weight: 600; }
    .pp-tab.active { background: #176b45; color: white; }
    .pp-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(180px,1fr)); gap: 14px; }
    .pp-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #40594a; }
    .pp-field input, .pp-field select, .pp-field textarea { width: 100%; border: 1px solid #dce7df; border-radius: 8px; padding: 10px 12px; font-size: 13px; background: white; color: #263b32; }
    .pp-field textarea { min-height: 75px; }
    .pp-btn { display: inline-block; border: 0; border-radius: 8px; padding: 9px 14px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
    .pp-primary { background: #176b45; color: white; }
    .pp-danger { background: #fff0ef; color: #bd3939; }
    .pp-light { background: #edf4ef; color: #176b45; }
    .pp-table-wrap { overflow-x: auto; }
    .pp-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 650px; }
    .pp-table th { background: #f3f7f4; color: #42604e; text-align: left; padding: 12px; font-weight: 700; white-space: nowrap; }
    .pp-table td { border-bottom: 1px solid #edf1ee; padding: 12px; vertical-align: middle; }
    .pp-table input, .pp-table select { width: 100%; min-width: 90px; padding: 8px; border: 1px solid #dce7df; border-radius: 7px; font-size: 12px; }
    .pp-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .pp-alert { border-radius: 9px; padding: 12px 15px; margin-bottom: 16px; font-size: 13px; }
    .pp-success { background: #eaf7ef; color: #176b45; }
    .pp-error { background: #fff0ef; color: #a83232; }
    .pp-badge { display: inline-block; background: #eaf5ed; color: #176b45; padding: 4px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    @media(max-width:600px) { .pp-card { padding: 14px; } }
</style>

<div class="pp-wrap">

    @if(session('success'))
        <div class="pp-alert pp-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="pp-alert pp-error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="pp-alert pp-error">
            <strong>Periksa kembali data yang dimasukkan:</strong>
            <ul style="margin:7px 0 0 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="pp-tabs">
        <a class="pp-tab {{ $tab === 'ptkp' ? 'active' : '' }}" href="{{ route('parameter-pajak.index', ['tab' => 'ptkp']) }}">PTKP</a>
        <a class="pp-tab {{ $tab === 'ter' ? 'active' : '' }}" href="{{ route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $kategoriTer]) }}">Tarif TER</a>
        <a class="pp-tab {{ $tab === 'pasal17' ? 'active' : '' }}" href="{{ route('parameter-pajak.index', ['tab' => 'pasal17']) }}">Tarif Pasal 17</a>
        <a class="pp-tab {{ $tab === 'biaya_jabatan' ? 'active' : '' }}" href="{{ route('parameter-pajak.index', ['tab' => 'biaya_jabatan']) }}">Biaya Jabatan</a>
    </div>

    {{-- TAB PTKP --}}
    @if($tab === 'ptkp')
        <div class="pp-card">
            <div class="pp-heading">Tambah Data PTKP</div>
            <p class="pp-muted">Tambahkan status PTKP beserta kategori TER dan nilai penghasilan tidak kena pajak.</p>

            <form action="{{ route('parameter-pajak.ptkp.store') }}" method="POST">
                @csrf
                <div class="pp-grid" style="margin-top:16px;">
                    <div class="pp-field">
                        <label>Status PTKP</label>
                        <input type="text" name="status_ptkp" placeholder="Contoh: TK/0" value="{{ old('status_ptkp') }}" required>
                    </div>
                    <div class="pp-field">
                        <label>Kategori TER</label>
                        <select name="kategori_ter" required>
                            <option value="">Pilih kategori</option>
                            @foreach(['A','B','C'] as $kategori)
                                <option value="{{ $kategori }}" @selected(old('kategori_ter') === $kategori)>{{ $kategori }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pp-field">
                        <label>Nilai PTKP (Rp)</label>
                        <input type="number" name="nilai_ptkp" min="0" step="0.01" placeholder="Contoh: 54000000" value="{{ old('nilai_ptkp') }}" required>
                    </div>
                    <div class="pp-field">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" maxlength="150" placeholder="Keterangan (opsional)" value="{{ old('keterangan') }}">
                    </div>
                </div>
                <button type="submit" class="pp-btn pp-primary" style="margin-top:14px;">+ Tambah PTKP</button>
            </form>
        </div>

        <div class="pp-card">
            <div class="pp-heading">Daftar Data PTKP</div>
            <p class="pp-muted">Ubah data melalui kolom pada tabel, kemudian tekan Simpan.</p>

            <div class="pp-table-wrap" style="margin-top:15px;">
                <table class="pp-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Kategori TER</th>
                            <th>Nilai PTKP (Rp)</th>
                            <th>Keterangan</th>
                            <th>Jumlah Karyawan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ptkpList as $ptkp)
                            <tr>
                                <form id="ptkp-{{ $loop->index }}" action="{{ route('parameter-pajak.ptkp.update', $ptkp->status_ptkp) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <td><strong>{{ $ptkp->status_ptkp }}</strong></td>
                                    <td>
                                        <select name="kategori_ter" required>
                                            @foreach(['A','B','C'] as $kategori)
                                                <option value="{{ $kategori }}" @selected($ptkp->kategori_ter === $kategori)>{{ $kategori }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" name="nilai_ptkp" min="0" step="0.01" value="{{ $ptkp->nilai_ptkp }}" required></td>
                                    <td><input type="text" name="keterangan" maxlength="150" value="{{ $ptkp->keterangan }}"></td>
                                    <td><span class="pp-badge">{{ $ptkp->karyawan_count }} karyawan</span></td>
                                    <td>
                                        <div class="pp-actions">
                                            <button type="submit" form="ptkp-{{ $loop->index }}" class="pp-btn pp-light">Simpan</button>
                                </form>
                                            <form action="{{ route('parameter-pajak.ptkp.destroy', $ptkp->status_ptkp) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus status PTKP ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pp-btn pp-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center;color:#718078;">Belum ada data PTKP.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB TARIF TER --}}
    @if($tab === 'ter')
        <div class="pp-card">
            <div class="pp-heading">Pengaturan Tarif TER</div>
            <p class="pp-muted">Pilih kategori TER untuk melihat dan mengelola lapisan tarifnya.</p>

            <div class="pp-tabs" style="margin-top:16px;margin-bottom:0;">
                @foreach(['A','B','C'] as $kategori)
                    <a class="pp-tab {{ $kategoriTer === $kategori ? 'active' : '' }}" href="{{ route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $kategori]) }}">Kategori {{ $kategori }}</a>
                @endforeach
            </div>
        </div>

        <div class="pp-card">
            <div class="pp-heading">Tambah Lapisan Tarif TER {{ $kategoriTer }}</div>
            <form action="{{ route('parameter-pajak.tarif-ter.store') }}" method="POST">
                @csrf
                <input type="hidden" name="kategori_ter" value="{{ $kategoriTer }}">
                <div class="pp-grid" style="margin-top:16px;">
                    <div class="pp-field">
                        <label>Batas Bawah (Rp)</label>
                        <input type="number" name="batas_bawah" min="0" step="0.01" required>
                    </div>
                    <div class="pp-field">
                        <label>Batas Atas (Rp)</label>
                        <input type="number" name="batas_atas" min="0" step="0.01" placeholder="Kosongkan jika tidak terbatas">
                    </div>
                    <div class="pp-field">
                        <label>Tarif (%)</label>
                        <input type="number" name="tarif" min="0" max="100" step="0.01" required>
                    </div>
                </div>
                <button type="submit" class="pp-btn pp-primary" style="margin-top:14px;">+ Tambah Tarif TER</button>
            </form>
        </div>

        <div class="pp-card">
            <div class="pp-heading">Daftar Tarif TER Kategori {{ $kategoriTer }}</div>
            <div class="pp-table-wrap" style="margin-top:15px;">
                <table class="pp-table">
                    <thead>
                        <tr><th>Batas Bawah (Rp)</th><th>Batas Atas (Rp)</th><th>Tarif (%)</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($tarifTerList as $tarif)
                            <tr>
                                <form id="ter-{{ $tarif->id_tarif_ter }}" action="{{ route('parameter-pajak.tarif-ter.update', $tarif->id_tarif_ter) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <td><input type="number" name="batas_bawah" min="0" step="0.01" value="{{ $tarif->batas_bawah }}" required></td>
                                    <td><input type="number" name="batas_atas" min="0" step="0.01" value="{{ $tarif->batas_atas }}" placeholder="Tidak terbatas"></td>
                                    <td><input type="number" name="tarif" min="0" max="100" step="0.01" value="{{ $tarif->tarif }}" required></td>
                                    <td>
                                        <div class="pp-actions">
                                            <button type="submit" form="ter-{{ $tarif->id_tarif_ter }}" class="pp-btn pp-light">Simpan</button>
                                </form>
                                            <form action="{{ route('parameter-pajak.tarif-ter.destroy', $tarif->id_tarif_ter) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus lapisan tarif ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="pp-btn pp-danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:#718078;">Belum ada tarif untuk kategori ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB TARIF PASAL 17 --}}
    @if($tab === 'pasal17')
        <div class="pp-card">
            <div class="pp-heading">Tambah Lapisan Tarif Pasal 17</div>
            <p class="pp-muted">Masukkan rentang penghasilan kena pajak dan tarif yang berlaku.</p>

            <form action="{{ route('parameter-pajak.tarif-pasal17.store') }}" method="POST">
                @csrf
                <div class="pp-grid" style="margin-top:16px;">
                    <div class="pp-field">
                        <label>Batas Bawah (Rp)</label>
                        <input type="number" name="batas_bawah" min="0" step="0.01" required>
                    </div>
                    <div class="pp-field">
                        <label>Batas Atas (Rp)</label>
                        <input type="number" name="batas_atas" min="0" step="0.01" placeholder="Kosongkan jika tidak terbatas">
                    </div>
                    <div class="pp-field">
                        <label>Tarif (%)</label>
                        <input type="number" name="tarif" min="0" max="100" step="0.01" required>
                    </div>
                </div>
                <button type="submit" class="pp-btn pp-primary" style="margin-top:14px;">+ Tambah Tarif Pasal 17</button>
            </form>
        </div>

        <div class="pp-card">
            <div class="pp-heading">Daftar Tarif Pasal 17</div>
            <div class="pp-table-wrap" style="margin-top:15px;">
                <table class="pp-table">
                    <thead>
                        <tr><th>Batas Bawah (Rp)</th><th>Batas Atas (Rp)</th><th>Tarif (%)</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($tarifPasal17List as $tarif)
                            <tr>
                                <form id="pasal17-{{ $tarif->id_tarif }}" action="{{ route('parameter-pajak.tarif-pasal17.update', $tarif->id_tarif) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <td><input type="number" name="batas_bawah" min="0" step="0.01" value="{{ $tarif->batas_bawah }}" required></td>
                                    <td><input type="number" name="batas_atas" min="0" step="0.01" value="{{ $tarif->batas_atas }}" placeholder="Tidak terbatas"></td>
                                    <td><input type="number" name="tarif" min="0" max="100" step="0.01" value="{{ $tarif->tarif }}" required></td>
                                    <td>
                                        <div class="pp-actions">
                                            <button type="submit" form="pasal17-{{ $tarif->id_tarif }}" class="pp-btn pp-light">Simpan</button>
                                </form>
                                            <form action="{{ route('parameter-pajak.tarif-pasal17.destroy', $tarif->id_tarif) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus tarif ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pp-btn pp-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:#718078;">Belum ada tarif Pasal 17.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB BIAYA JABATAN --}}
    @if($tab === 'biaya_jabatan')
        <div class="pp-card">
            <div class="pp-heading">Pengaturan Biaya Jabatan</div>
            <p class="pp-muted">Atur persentase biaya jabatan serta batas maksimal pengurang penghasilan bruto pegawai tetap.</p>

            <form action="{{ route('parameter-pajak.biaya-jabatan.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="pp-grid" style="margin-top:18px;">
                    <div class="pp-field">
                        <label>Persentase (%)</label>
                        <input type="number" name="persentase" min="0" max="100" step="0.01" value="{{ old('persentase', $biayaJabatan->persentase) }}" required>
                    </div>
                    <div class="pp-field">
                        <label>Maksimal Bulanan (Rp)</label>
                        <input type="number" name="maksimal_bulanan" min="0" step="0.01" value="{{ old('maksimal_bulanan', $biayaJabatan->maksimal_bulanan) }}" required>
                    </div>
                    <div class="pp-field">
                        <label>Maksimal Tahunan (Rp)</label>
                        <input type="number" name="maksimal_tahunan" min="0" step="0.01" value="{{ old('maksimal_tahunan', $biayaJabatan->maksimal_tahunan) }}" required>
                    </div>
                </div>

                <div class="pp-field" style="margin-top:15px;">
                    <label>Keterangan</label>
                    <textarea name="keterangan" maxlength="500" placeholder="Masukkan keterangan jika diperlukan">{{ old('keterangan', $biayaJabatan->keterangan) }}</textarea>
                </div>

                <button type="submit" class="pp-btn pp-primary" style="margin-top:16px;">Simpan Pengaturan</button>
            </form>
        </div>

        <div class="pp-card">
            <div class="pp-heading">Ringkasan Pengaturan</div>
            <div class="pp-grid" style="margin-top:15px;">
                <div style="background:#f1f7f3;padding:16px;border-radius:10px;">
                    <div class="pp-muted">Persentase Biaya Jabatan</div>
                    <div style="font-size:23px;font-weight:700;color:#176b45;margin-top:5px;">{{ number_format((float)$biayaJabatan->persentase, 2, ',', '.') }}%</div>
                </div>
                <div style="background:#f1f7f3;padding:16px;border-radius:10px;">
                    <div class="pp-muted">Maksimal Bulanan</div>
                    <div style="font-size:20px;font-weight:700;color:#176b45;margin-top:5px;">Rp {{ number_format((float)$biayaJabatan->maksimal_bulanan, 0, ',', '.') }}</div>
                </div>
                <div style="background:#f1f7f3;padding:16px;border-radius:10px;">
                    <div class="pp-muted">Maksimal Tahunan</div>
                    <div style="font-size:20px;font-weight:700;color:#176b45;margin-top:5px;">Rp {{ number_format((float)$biayaJabatan->maksimal_tahunan, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection