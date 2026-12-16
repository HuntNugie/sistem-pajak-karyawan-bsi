<x-card class="max-w-2xl">
    <form method="post" action="{{ isset($jabatan) ? route('jabatan.update', $jabatan) : route('jabatan.store') }}" class="space-y-5">
        @csrf
        @isset($jabatan) @method('PUT') @endisset
        <x-input name="nama_jabatan" label="Nama jabatan" :value="$jabatan->nama_jabatan ?? ''" maxlength="100" required />
        <x-input name="tunjangan_jabatan" label="Tunjangan bulanan (Rp)" type="number" min="0" step="0.01" :value="$jabatan->tunjangan_jabatan ?? 0" required />
        <p class="text-sm text-ink/70">Perubahan tunjangan berlaku sebagai nilai awal untuk input penghasilan berikutnya.</p>
        <div class="flex gap-2"><x-button>Simpan jabatan</x-button><x-button variant="secondary" :href="route('jabatan.index')">Batal</x-button></div>
    </form>
</x-card>
