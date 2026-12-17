<x-card class="max-w-2xl">
    <form method="post" action="{{ isset($jabatan) ? route('jabatan.update', $jabatan) : route('jabatan.store') }}" class="space-y-5" data-jabatan-form>
        @csrf
        @isset($jabatan) @method('PUT') @endisset
        <x-input name="nama_jabatan" label="Nama jabatan" :value="$jabatan->nama_jabatan ?? ''" maxlength="100" required />
        <div class="space-y-2">
            <x-input name="gaji_pokok_default" label="Gaji pokok default per bulan (Rp)" inputmode="decimal" :data-nominal-max="\App\Models\Jabatan::MAX_GAJI_POKOK_DEFAULT" :value="$jabatan->gaji_pokok_default ?? null" aria-describedby="gaji-pokok-default-help" />
            <p id="gaji-pokok-default-help" class="text-sm text-ink/75">Opsional. Nilai ini mengisi gaji pokok saat karyawan dipilih di form tambah penghasilan.</p>
        </div>
        <div class="space-y-2">
            <x-input name="tunjangan_jabatan" label="Tunjangan default per bulan (Rp)" inputmode="decimal" :data-nominal-max="\App\Models\Jabatan::MAX_TUNJANGAN" :value="$jabatan->tunjangan_jabatan ?? 0" aria-describedby="tunjangan-jabatan-description" />
            <p id="tunjangan-jabatan-description" class="text-sm text-ink/75">Kosongkan untuk Rp0.</p>
        </div>
        <div class="flex flex-wrap gap-2 border-t border-line pt-4">
            <x-button data-loading="Menyimpan…">{{ isset($jabatan) ? 'Simpan perubahan' : 'Tambah jabatan' }}</x-button>
            <x-button variant="secondary" :href="route('jabatan.index')">Batal</x-button>
        </div>
    </form>
</x-card>
