<x-card class="max-w-4xl">
    @if($karyawanOptions->isEmpty())
        <x-alert tone="warning" class="mb-4">Tambahkan karyawan sebelum mencatat penghasilan.</x-alert>
    @endif
    <form method="post" action="{{ isset($penghasilan) ? route('penghasilan.update', $penghasilan) : route('penghasilan.store') }}"
          class="space-y-5" data-income-form data-preview-url="{{ route('penghasilan.preview') }}" data-income-id="{{ $penghasilan->id_penghasilan ?? '' }}">
        @csrf @isset($penghasilan) @method('PUT') @endisset
        @isset($penghasilan)
            <x-select name="id_karyawan" label="Karyawan" required>
                <option value="">Pilih karyawan</option>
                @foreach($karyawanOptions as $person)
                    <option value="{{ $person->id_karyawan }}" data-job="{{ $person->jabatan->nama_jabatan }}" data-allowance="{{ $person->jabatan->tunjangan_jabatan }}" data-ptkp="{{ $person->status_ptkp }}" data-category="{{ $person->kategori_ter }}" @selected((int) old('id_karyawan', $penghasilan->id_karyawan) === $person->id_karyawan)>{{ $person->nama }}{{ $person->nip ? ' · '.$person->nip : '' }}</option>
                @endforeach
            </x-select>
        @else
            @php($chosen = $karyawanOptions->firstWhere('id_karyawan', (int) old('id_karyawan', 0)))
            <div class="space-y-2">
                <input type="hidden" name="id_karyawan" value="{{ $chosen?->id_karyawan }}">
                <x-input name="cari_karyawan" label="Cari karyawan" type="search" placeholder="Ketik nama atau NIP"
                         autocomplete="off" maxlength="153" data-income-search aria-describedby="income-search-status"
                         :disabled="$karyawanOptions->isEmpty()" />
                <p id="income-search-status" data-income-search-status role="status" class="text-sm text-ink/70"></p>
                @error('id_karyawan')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <ul hidden data-income-search-results aria-label="Hasil pencarian karyawan" class="max-h-60 divide-y divide-line overflow-y-auto rounded-lg border border-line">
                    @foreach($karyawanOptions as $person)
                        <li hidden>
                            <button type="button" class="block min-h-11 w-full px-3 py-2 text-left text-sm hover:bg-bank-50 focus-visible:bg-bank-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                                    data-income-option="{{ $person->id_karyawan }}" data-job="{{ $person->jabatan->nama_jabatan }}" data-allowance="{{ $person->jabatan->tunjangan_jabatan }}"
                                    data-default-salary="{{ $person->jabatan->gaji_pokok_default }}"
                                    data-ptkp="{{ $person->status_ptkp }}" data-category="{{ $person->kategori_ter }}">{{ $person->nama }}{{ $person->nip ? ' · '.$person->nip : '' }}</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endisset
        <p data-income-employee class="rounded-xl bg-bank-50 p-3 text-sm" aria-live="polite">Pilih karyawan untuk melihat jabatan, PTKP, dan tunjangan default.</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select name="masa_pajak" label="Bulan pajak" required>
                @foreach(range(1,12) as $month)<option value="{{ $month }}" @selected((int)old('masa_pajak', $penghasilan->masa_pajak ?? now()->month) === $month)>{{ \App\Models\Penghasilan::namaBulan($month) }}</option>@endforeach
            </x-select>
            <x-input name="tahun_pajak" label="Tahun pajak" type="number" min="2020" max="2100" :value="$penghasilan->tahun_pajak ?? now()->year" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-input name="gaji_pokok" label="Gaji pokok (Rp)" inputmode="decimal" :data-nominal-max="\App\Models\Penghasilan::MAX_NOMINAL" :value="$penghasilan->gaji_pokok ?? null" required />
            <x-input name="tunjangan" label="Tunjangan (Rp)" inputmode="decimal" :data-nominal-max="\App\Models\Penghasilan::MAX_NOMINAL" :value="$penghasilan->tunjangan ?? 0" />
            <x-input name="iuran_pensiun" label="Iuran pensiun (Rp)" inputmode="decimal" :data-nominal-max="\App\Models\Penghasilan::MAX_NOMINAL" :value="$penghasilan->iuran_pensiun ?? 0" />
        </div>
        <div class="rounded-xl bg-bank-50 p-4">
            <h2 class="font-semibold">Pratinjau penghasilan dan PPh 21</h2>
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                @foreach(['salary' => 'Gaji pokok', 'allowance' => 'Tunjangan', 'gross' => 'Penghasilan bruto', 'pension' => 'Iuran pensiun', 'tax' => 'PPh 21 periode', 'net' => 'Penghasilan bersih'] as $key => $label)
                    <div><dt class="text-ink/70">{{ $label }}</dt><dd class="mt-1 font-semibold tabular-nums"><output data-preview-value="{{ $key }}">—</output></dd></div>
                @endforeach
            </dl>
            <p class="mt-3 text-sm" data-preview-status role="status">Lengkapi data untuk melihat pratinjau.</p>
            <ul class="mt-2 list-disc pl-5 text-sm text-amber-950 empty:hidden" data-preview-warnings></ul>
            <noscript><p class="mt-2 text-sm">Aktifkan JavaScript untuk memuat pratinjau sebelum menyimpan.</p></noscript>
        </div>
        <div class="flex flex-wrap gap-2"><x-button disabled data-preview-submit data-loading="Menyimpan dan menghitung…">Simpan dan hitung pajak</x-button><x-button variant="secondary" :href="route('penghasilan.index')">Batal</x-button></div>
    </form>
</x-card>
