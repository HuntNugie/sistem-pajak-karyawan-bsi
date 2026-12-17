<x-card class="max-w-2xl">
    <form method="post" action="{{ isset($jabatan) ? route('jabatan.update', $jabatan) : route('jabatan.store') }}" class="space-y-5">
        @csrf
        @isset($jabatan) @method('PUT') @endisset
        <x-input name="nama_jabatan" label="Nama jabatan" :value="$jabatan->nama_jabatan ?? ''" maxlength="100" required />
        <x-input name="tunjangan_jabatan" label="Tunjangan default per bulan (Rp)" type="number" inputmode="decimal" min="0" step="0.01" :value="$jabatan->tunjangan_jabatan ?? 0" aria-describedby="tunjangan-jabatan-description" />
        <p id="tunjangan-jabatan-description" class="text-sm text-ink/75">Kosongkan untuk Rp0. Nominal ini menjadi nilai awal saat memasukkan penghasilan baru.</p>
        <div class="flex flex-wrap gap-2 border-t border-line pt-4">
            <x-button data-loading="Menyimpan…">{{ isset($jabatan) ? 'Simpan perubahan' : 'Tambah jabatan' }}</x-button>
            <x-button variant="secondary" :href="route('jabatan.index')">Batal</x-button>
        </div>
    </form>
</x-card>
