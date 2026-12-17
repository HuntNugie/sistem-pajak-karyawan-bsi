@extends('layouts.app')
@section('title', 'Parameter Pajak')

@section('content')
<x-page-header title="Parameter Pajak" description="Kelola status PTKP, lapisan tarif, dan biaya jabatan." />
<nav aria-label="Bagian parameter pajak" class="flex flex-wrap gap-2">
    @foreach(['ptkp' => 'PTKP', 'ter' => 'Tarif TER', 'pasal17' => 'Tarif Pasal 17', 'biaya_jabatan' => 'Biaya Jabatan'] as $key => $label)
        <x-button :variant="$tab === $key ? 'primary' : 'secondary'" :href="route('parameter-pajak.index', ['tab' => $key])" :aria-current="$tab === $key ? 'page' : null">{{ $label }}</x-button>
    @endforeach
</nav>
@if($tab === 'ptkp')
    @php($available = array_filter(\App\StatusPtkp::cases(), fn ($status) => !$ptkpList->contains('status_ptkp', $status->value)))
    @if($editingPtkp || $available)
        <x-card>
            <h2 class="mb-4 text-lg font-bold">{{ $editingPtkp ? 'Edit status PTKP' : 'Tambah status PTKP' }}</h2>
            <form method="post"
                  action="{{ $editingPtkp ? route('parameter-pajak.ptkp.update', ['statusPtkp' => $editingPtkp->status_ptkp]) : route('parameter-pajak.ptkp.store') }}"
                  @unless($editingPtkp) data-tax-master @endunless
                  class="space-y-4">
                @csrf
                @if($editingPtkp)
                    @method('PUT')
                    @php($status = \App\StatusPtkp::from($editingPtkp->status_ptkp))
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="font-semibold">{{ $status->value }}</span>
                        <span>{{ $status->label() }}</span>
                        <x-badge tone="green">TER {{ $status->kategoriTer() }}</x-badge>
                    </div>
                @else
                    <div>
                        <x-select name="status_ptkp" label="Status PTKP" aria-describedby="master-ptkp-category" required>
                            <option value="">Pilih status</option>
                            @foreach($available as $status)
                                <option value="{{ $status->value }}" data-nominal="{{ $status->nominalDefault() }}" data-category="{{ $status->kategoriTer() }}" @selected(old('status_ptkp') === $status->value)>{{ $status->value }} — {{ $status->label() }}</option>
                            @endforeach
                        </x-select>
                        <p id="master-ptkp-category" data-master-category class="mt-2 text-sm font-semibold text-bank-700" aria-live="polite"></p>
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="nilai_ptkp" label="Nilai PTKP (Rp)" type="number" inputmode="decimal" min="0" step=".01" :value="$editingPtkp?->nilai_ptkp" required />
                    <x-input name="keterangan" label="Keterangan (opsional)" maxlength="150" :value="$editingPtkp?->keterangan" />
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-button data-loading="Menyimpan…">{{ $editingPtkp ? 'Simpan perubahan' : 'Tambah PTKP' }}</x-button>
                    @if($editingPtkp)
                        <x-button variant="secondary" :href="route('parameter-pajak.index', ['tab' => 'ptkp'])">Batal</x-button>
                    @endif
                </div>
            </form>
        </x-card>
    @else
        <x-alert tone="info">Seluruh delapan status PTKP sudah tersedia.</x-alert>
    @endif
    <x-table>
        <caption class="sr-only">Daftar master PTKP</caption>
        <thead>
            <tr>
                <th scope="col">Kode PTKP</th>
                <th scope="col">Status perkawinan</th>
                <th scope="col">Tanggungan</th>
                <th scope="col">Kategori TER</th>
                <th scope="col" class="text-right">Nilai PTKP</th>
                <th scope="col">Keterangan</th>
                <th scope="col" class="text-right">Karyawan</th>
                <th scope="col">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ptkpList as $ptkp)
                @php($status = \App\StatusPtkp::tryFrom($ptkp->status_ptkp))
                <tr>
                    <td class="font-semibold">{{ $ptkp->status_ptkp }}</td>
                    <td>{{ $status?->labelPerkawinan() ?? '—' }}</td>
                    <td class="tabular-nums">{{ $status?->tanggungan() ?? '—' }}</td>
                    <td>
                        <x-badge :tone="$status ? 'green' : 'neutral'">{{ $status?->kategoriTer() ?? $ptkp->kategori_ter }}</x-badge>
                        @if($status && $ptkp->kategori_ter !== $status->kategoriTer())
                            <p class="mt-1 text-xs text-amber-900">Kategori tersimpan {{ $ptkp->kategori_ter }}</p>
                        @elseif(!$status)
                            <p class="mt-1 text-xs text-amber-900">Kode di luar cakupan enum</p>
                        @endif
                    </td>
                    <td><x-rupiah :value="$ptkp->nilai_ptkp" /></td>
                    <td class="max-w-64 wrap-break-word">{{ $ptkp->keterangan ?: '—' }}</td>
                    <td class="text-right tabular-nums">{{ $ptkp->karyawan_count }}</td>
                    <td>
                        <div class="flex items-center gap-2">
                            @if($status)
                                <x-button variant="secondary" :href="route('parameter-pajak.index', ['tab' => 'ptkp', 'edit' => $ptkp->status_ptkp])">Edit</x-button>
                            @endif
                            @if($ptkp->karyawan_count)
                                <x-badge>Sedang digunakan</x-badge>
                            @else
                                <x-delete-form :action="route('parameter-pajak.ptkp.destroy', ['statusPtkp' => $ptkp->status_ptkp])" :message="'Hapus status PTKP '.$ptkp->status_ptkp.'?'" />
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty-state message="Belum ada status PTKP yang ditambahkan." /></td></tr>
            @endforelse
        </tbody>
    </x-table>
@elseif($tab === 'ter' || $tab === 'pasal17')
    @include('parameter-pajak._tarif')
@else
    <x-card class="max-w-3xl">
        <h2 class="mb-4 text-lg font-bold">Biaya jabatan pegawai tetap</h2>
        <form method="post" action="{{ route('parameter-pajak.biaya-jabatan.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="persentase" label="Persentase (%)" type="number" inputmode="decimal" min="0" max="100" step=".01" :value="$biayaJabatan->persentase" required />
                <x-input name="maksimal_bulanan" label="Batas bulanan (Rp)" type="number" inputmode="decimal" min="0" max="9999999999999.99" step=".01" :value="$biayaJabatan->maksimal_bulanan" required />
                <x-input name="maksimal_tahunan" label="Batas tahunan (Rp)" type="number" inputmode="decimal" min="0" max="9999999999999.99" step=".01" :value="$biayaJabatan->maksimal_tahunan" required />
            </div>
            <x-input name="keterangan" label="Keterangan (opsional)" :value="$biayaJabatan->keterangan" maxlength="500" />
            <x-button data-loading="Menyimpan…">Simpan biaya jabatan</x-button>
        </form>
    </x-card>
@endif
@endsection
