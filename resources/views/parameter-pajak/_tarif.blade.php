@php($prefix = 'parameter-pajak.'.($isTer ? 'tarif-ter' : 'tarif-pasal17').'.')
@if($isTer)
    <nav aria-label="Kategori TER" class="flex flex-wrap gap-2">
        @foreach(['A', 'B', 'C'] as $kategori)
            <x-button :variant="$kategoriTer === $kategori ? 'primary' : 'secondary'" :href="route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $kategori])">Kategori {{ $kategori }}</x-button>
        @endforeach
    </nav>
@endif
<x-card>
    <h2 class="text-lg font-bold">Tambah lapisan tarif</h2>
    <p class="mb-4 mt-1 text-sm text-ink/70">Kosongkan batas atas untuk lapisan terakhir.</p>
    <form method="post" action="{{ route($prefix.'store') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
        @csrf
        @if($isTer)<input type="hidden" name="kategori_ter" value="{{ $kategoriTer }}">@endif
        @include('parameter-pajak._tarif-fields', ['rate' => null])
        <x-button>Tambah tarif</x-button>
    </form>
</x-card>
<x-table>
    <thead><tr><th scope="col">Batas bawah</th><th scope="col">Batas atas</th><th scope="col">Tarif</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
        @forelse($rates as $rate)
            <tr><td><x-rupiah :value="$rate->batas_bawah" /></td><td>@if($rate->batas_atas === null)Tanpa batas @else<x-rupiah :value="$rate->batas_atas" />@endif</td><td>{{ number_format((float) $rate->tarif, 2, ',', '.') }}%</td>
                <td>
                    <details>
                        <summary class="cursor-pointer font-semibold text-bank-700">Edit tarif</summary>
                        <form method="post" action="{{ route($prefix.'update', $rate) }}" class="mt-3 grid gap-2">
                            @csrf @method('PUT')
                            @include('parameter-pajak._tarif-fields')
                            <x-button>Simpan</x-button>
                        </form>
                        <div class="mt-2"><x-delete-form :action="route($prefix.'destroy', $rate)" /></div>
                    </details>
                </td>
            </tr>
        @empty<tr><td colspan="4"><x-empty-state /></td></tr>@endforelse
    </tbody>
</x-table>
