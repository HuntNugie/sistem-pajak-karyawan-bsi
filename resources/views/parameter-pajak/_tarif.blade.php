@php
    $isTer = $tab === 'ter';
    $prefix = 'parameter-pajak.'.($isTer ? 'tarif-ter' : 'tarif-pasal17').'.';
    $scheduleParams = $isTer ? ['tab' => $tab, 'kategori_ter' => $kategoriTer] : ['tab' => $tab];
    $scheduleLabel = $isTer ? 'TER kategori '.$kategoriTer : 'Pasal 17';
@endphp
@if($isTer)
    <nav aria-label="Kategori TER" class="flex flex-wrap gap-2">
        @foreach(['A', 'B', 'C'] as $kategori)
            <x-button :variant="$kategoriTer === $kategori ? 'primary' : 'secondary'"
                      :href="route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $kategori])"
                      :aria-current="$kategoriTer === $kategori ? 'page' : null">Kategori {{ $kategori }}</x-button>
        @endforeach
    </nav>
@endif

@if($scheduleIssue !== null)
    <x-alert tone="warning">
        <p class="font-semibold">Jadwal {{ $scheduleLabel }} belum valid.</p>
        <p>{{ $scheduleIssue }} Perubahan hanya dapat disimpan jika jadwal hasilnya lengkap.</p>
    </x-alert>
@else
    <x-alert tone="info">
        Jadwal {{ $scheduleLabel }} lengkap. Menambah atau menghapus satu lapisan akan menimbulkan tumpang tindih, celah, atau jadwal yang tidak lengkap.
    </x-alert>
@endif

@if($editingRate || $scheduleIssue !== null)
    <x-card>
        <h2 class="text-lg font-bold">{{ $editingRate ? 'Edit lapisan tarif' : 'Tambah lapisan tarif' }} {{ $scheduleLabel }}</h2>
        <p id="tariff-bounds-help" class="mb-4 mt-1 text-sm text-ink/70">Mulai dari Rp 0. Sambungkan batas bawah lapisan berikutnya ke batas atas sebelumnya. Kosongkan batas atas hanya untuk lapisan terakhir.</p>
        <form method="post" action="{{ $editingRate ? route($prefix.'update', $editingRate) : route($prefix.'store') }}" class="space-y-4">
            @csrf
            @if($editingRate)
                @method('PUT')
            @elseif($isTer)
                <input type="hidden" name="kategori_ter" value="{{ $kategoriTer }}">
            @endif
            <div class="grid gap-4 sm:grid-cols-3">
                @include('parameter-pajak._tarif-fields', ['rate' => $editingRate])
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button data-loading="Menyimpan…">{{ $editingRate ? 'Simpan perubahan' : 'Tambah tarif' }}</x-button>
                @if($editingRate)
                    <x-button variant="secondary" :href="route('parameter-pajak.index', $scheduleParams)">Batal</x-button>
                @endif
            </div>
        </form>
    </x-card>
@endif

<x-table :label="'Lapisan tarif '.$scheduleLabel">
    <caption class="sr-only">Lapisan tarif {{ $scheduleLabel }}</caption>
    <thead>
        <tr>
            <th scope="col" class="text-right">Batas bawah</th>
            <th scope="col" class="text-right">Batas atas</th>
            <th scope="col" class="text-right">Tarif</th>
            <th scope="col">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rates as $rate)
            <tr>
                <td><x-rupiah :value="$rate->batas_bawah" /></td>
                <td class="text-right">
                    @if($rate->batas_atas === null)
                        Tanpa batas
                    @else
                        <x-rupiah :value="$rate->batas_atas" />
                    @endif
                </td>
                <td class="text-right tabular-nums">{{ number_format((float) $rate->tarif, 2, ',', '.') }}%</td>
                <td>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button variant="secondary" :href="route('parameter-pajak.index', $scheduleParams + ['edit_tarif' => $rate->getKey()])">Edit tarif</x-button>
                        @if($scheduleIssue !== null)
                            <x-delete-form :action="route($prefix.'destroy', $rate)"
                                           :message="'Hapus lapisan tarif '.$scheduleLabel.' ini? Penghapusan hanya disimpan jika jadwal hasilnya lengkap.'" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><x-empty-state :message="'Belum ada lapisan '.$scheduleLabel.'. Jadwal tanpa lapisan tidak dapat digunakan untuk perhitungan baru.'" /></td></tr>
        @endforelse
    </tbody>
</x-table>
