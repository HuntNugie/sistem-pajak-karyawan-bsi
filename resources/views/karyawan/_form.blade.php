@php($status = \App\StatusPtkp::tryFrom($karyawan->status_ptkp ?? ''))
@php($selected = old('status_perkawinan', $status?->statusPerkawinan() ?? 'TK').'/'.old('jumlah_tanggungan', $status?->tanggungan() ?? 0))
@php($selectedPtkp = $ptkpOptions->firstWhere('status_ptkp', $selected))
<x-card class="max-w-4xl">
    <form method="post" action="{{ isset($karyawan) ? route('karyawan.update', $karyawan) : route('karyawan.store') }}" class="space-y-6" data-employee-form>
        @csrf @isset($karyawan) @method('PUT') @endisset
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-semibold">
                NIP
                <input type="text" name="nip" value="{{ $karyawan->nip ?? '' }}" placeholder="Dibuat otomatis saat disimpan" disabled class="mt-1.5 block min-h-11 w-full rounded-xl border border-bank-200 bg-bank-50 px-3 py-2 font-normal text-ink/70 disabled:cursor-not-allowed">
            </label>
            <x-input name="nama" label="Nama karyawan" :value="$karyawan->nama ?? ''" maxlength="120" required />
            <x-select name="id_jabatan" label="Jabatan" required>
                <option value="">Pilih jabatan</option>
                @foreach($jabatanOptions as $job)
                    <option value="{{ $job->id_jabatan }}" data-allowance="{{ $job->tunjangan_jabatan }}" @selected((int)old('id_jabatan', $karyawan->id_jabatan ?? 0) === $job->id_jabatan)>{{ $job->nama_jabatan }}</option>
                @endforeach
            </x-select>
            <p class="self-end rounded-xl bg-bank-50 p-3 text-sm" data-job-allowance aria-live="polite">Pilih jabatan untuk melihat tunjangan.</p>
            <x-select name="status_perkawinan" label="Status perkawinan" required>
                <option value="TK" @selected(old('status_perkawinan', $status?->statusPerkawinan()) !== 'K')>Tidak kawin</option>
                <option value="K" @selected(old('status_perkawinan', $status?->statusPerkawinan()) === 'K')>Kawin</option>
            </x-select>
            <x-select name="jumlah_tanggungan" label="Jumlah tanggungan" required>
                @foreach(range(0,3) as $count)<option value="{{ $count }}" @selected((int)old('jumlah_tanggungan', $status?->tanggungan() ?? 0) === $count)>{{ $count }} orang</option>@endforeach
            </x-select>
        </div>
        <div class="rounded-xl bg-bank-50 p-4 text-sm">
            <span class="font-semibold">Status PTKP otomatis</span>
            <p data-ptkp-preview aria-live="polite" class="mt-1">{{ $selected }} @if($selectedPtkp) · TER {{ \App\StatusPtkp::tryFrom($selected)?->kategoriTer() }} · <x-rupiah :value="$selectedPtkp->nilai_ptkp" /> @else · Belum tersedia di master PTKP @endif</p>
            @foreach($ptkpOptions as $ptkp)
                <span hidden data-ptkp="{{ $ptkp->status_ptkp }}" data-category="{{ \App\StatusPtkp::tryFrom($ptkp->status_ptkp)?->kategoriTer() }}" data-nominal="{{ $ptkp->nilai_ptkp }}"></span>
            @endforeach
        </div>
        <x-select name="status_kerja" label="Status kerja" required>
            <option value="aktif" @selected(old('status_kerja', $karyawan->status_kerja ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="berhenti" @selected(old('status_kerja', $karyawan->status_kerja ?? 'aktif') === 'berhenti')>Berhenti</option>
        </x-select>
        <div class="grid gap-3 sm:grid-cols-2" data-stopped-fields>
            <x-select name="bulan_berhenti" label="Bulan berhenti">
                <option value="">Pilih bulan</option>
                @foreach(range(1,12) as $month)<option value="{{ $month }}" @selected((int)old('bulan_berhenti', $karyawan->bulan_berhenti ?? 0) === $month)>{{ \App\Models\Penghasilan::namaBulan($month) }}</option>@endforeach
            </x-select>
            <x-input name="tahun_berhenti" label="Tahun berhenti" type="number" min="2020" max="2100" :value="$karyawan->tahun_berhenti ?? null" />
        </div>
        <div class="flex gap-2"><x-button>Simpan karyawan</x-button><x-button variant="secondary" :href="route('karyawan.index')">Batal</x-button></div>
    </form>
</x-card>
