<x-card class="max-w-4xl">
    <form method="post" action="{{ isset($penghasilan) ? route('penghasilan.update', $penghasilan) : route('penghasilan.store') }}" class="space-y-5" data-income-form>
        @csrf @isset($penghasilan) @method('PUT') @endisset
        <x-select name="id_karyawan" label="Karyawan" required>
            <option value="">Pilih karyawan</option>
            @foreach($karyawanOptions as $person)
                <option value="{{ $person->id_karyawan }}" data-job="{{ $person->jabatan->nama_jabatan }}" data-allowance="{{ $person->jabatan->tunjangan_jabatan }}" data-ptkp="{{ $person->status_ptkp }}" data-category="{{ $person->ptkp->kategori_ter }}" @selected((int)old('id_karyawan', $penghasilan->id_karyawan ?? 0) === $person->id_karyawan)>{{ $person->nama }}{{ $person->nip ? ' · '.$person->nip : '' }}</option>
            @endforeach
        </x-select>
        <p data-income-employee class="rounded-xl bg-bank-50 p-3 text-sm" aria-live="polite">Pilih karyawan untuk melihat jabatan, PTKP, dan tunjangan default.</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select name="masa_pajak" label="Bulan pajak" required>
                @foreach(range(1,12) as $month)<option value="{{ $month }}" @selected((int)old('masa_pajak', $penghasilan->masa_pajak ?? now()->month) === $month)>{{ \App\Models\Penghasilan::namaBulan($month) }}</option>@endforeach
            </x-select>
            <x-input name="tahun_pajak" label="Tahun pajak" type="number" min="2020" max="2100" :value="$penghasilan->tahun_pajak ?? now()->year" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-input name="gaji_pokok" label="Gaji pokok (Rp)" type="number" min="0" step=".01" :value="$penghasilan->gaji_pokok ?? null" required />
            <x-input name="tunjangan" label="Tunjangan (Rp)" type="number" min="0" step=".01" :value="$penghasilan->tunjangan ?? 0" />
            <x-input name="iuran_pensiun" label="Iuran pensiun (Rp)" type="number" min="0" step=".01" :value="$penghasilan->iuran_pensiun ?? 0" />
        </div>
        <div class="rounded-xl bg-bank-50 p-4"><p class="text-sm font-semibold">Preview penghasilan bruto</p><output data-gross class="mt-1 block text-xl font-bold text-bank-700" aria-live="polite"><x-rupiah :value="$penghasilan->penghasilan_bruto ?? 0" /></output></div>
        <div class="flex flex-wrap gap-2"><x-button data-loading="Menyimpan dan menghitung…">Simpan dan hitung pajak</x-button><x-button variant="secondary" :href="route('penghasilan.index')">Batal</x-button></div>
    </form>
</x-card>
