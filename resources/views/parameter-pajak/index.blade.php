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
    @if($available)
        <x-card>
            <h2 class="mb-4 text-lg font-bold">Tambah status PTKP</h2>
            <form method="post" action="{{ route('parameter-pajak.ptkp.store') }}" data-tax-master class="grid gap-3 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
                @csrf
                <x-select name="status_ptkp" label="Status PTKP" required>
                    <option value="">Pilih status</option>
                    @foreach($available as $status)<option value="{{ $status->value }}" data-nominal="{{ $status->nominalDefault() }}" data-category="{{ $status->kategoriTer() }}" @selected(old('status_ptkp') === $status->value)>{{ $status->value }} · {{ $status->label() }}</option>@endforeach
                </x-select>
                <x-input name="nilai_ptkp" label="Nilai (Rp)" type="number" min="0" step=".01" required />
                <x-input name="keterangan" label="Keterangan" maxlength="150" />
                <x-button>Tambah PTKP</x-button>
                <p data-master-category class="text-sm text-bank-700 lg:col-span-full" aria-live="polite"></p>
            </form>
        </x-card>
    @endif
    <x-table>
        <thead><tr><th scope="col">Status PTKP</th><th scope="col">TER</th><th scope="col">Nilai PTKP</th><th scope="col">Keterangan</th><th scope="col">Karyawan</th><th scope="col">Aksi</th></tr></thead>
        <tbody>
            @forelse($ptkpList as $ptkp)
                <tr><td class="font-semibold">{{ $ptkp->status_ptkp }}</td><td><x-badge>{{ $ptkp->kategori_ter }}</x-badge></td><td><x-rupiah :value="$ptkp->nilai_ptkp" /></td><td>{{ $ptkp->keterangan ?: '—' }}</td><td>{{ $ptkp->karyawan_count }}</td>
                    <td>
                        <details class="min-w-24">
                            <summary class="cursor-pointer font-semibold text-bank-700">Edit PTKP</summary>
                            <form method="post" action="{{ route('parameter-pajak.ptkp.update', $ptkp->status_ptkp) }}" class="mt-3 grid gap-2">
                                @csrf @method('PUT')
                                <x-input name="nilai_ptkp" label="Nilai (Rp)" type="number" :value="$ptkp->nilai_ptkp" min="0" step=".01" required />
                                <x-input name="keterangan" label="Keterangan" :value="$ptkp->keterangan" maxlength="150" />
                                <x-button>Simpan</x-button>
                            </form>
                            @if(!$ptkp->karyawan_count)<div class="mt-2"><x-delete-form :action="route('parameter-pajak.ptkp.destroy', $ptkp->status_ptkp)" /></div>@endif
                        </details>
                    </td>
                </tr>
            @empty<tr><td colspan="6"><x-empty-state /></td></tr>@endforelse
        </tbody>
    </x-table>
@elseif($tab === 'ter' || $tab === 'pasal17')
    @include('parameter-pajak._tarif', ['isTer' => $tab === 'ter', 'rates' => $tab === 'ter' ? $tarifTerList : $tarifPasal17List])
@else
    <x-card class="max-w-3xl">
        <h2 class="mb-4 text-lg font-bold">Biaya jabatan pegawai tetap</h2>
        <form method="post" action="{{ route('parameter-pajak.biaya-jabatan.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="persentase" label="Persentase (%)" type="number" min="0" max="100" step=".01" :value="$biayaJabatan->persentase" required />
                <x-input name="maksimal_bulanan" label="Batas bulanan (Rp)" type="number" min="0" step=".01" :value="$biayaJabatan->maksimal_bulanan" required />
                <x-input name="maksimal_tahunan" label="Batas tahunan (Rp)" type="number" min="0" step=".01" :value="$biayaJabatan->maksimal_tahunan" required />
            </div>
            <x-input name="keterangan" label="Keterangan" :value="$biayaJabatan->keterangan" maxlength="500" />
            <x-button>Simpan biaya jabatan</x-button>
        </form>
    </x-card>
@endif
@endsection
