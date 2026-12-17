@extends('layouts.app')
@section('title', 'Input Penghasilan')

@section('content')
<x-page-header title="Input Penghasilan" description="Catat penghasilan bulanan. PPh 21 dan gaji bersih dihitung saat data disimpan.">
    @if($bulan !== '')
        <form method="post" action="{{ route('pph21.calculate-period') }}"
              data-confirm="Hitung ulang PPh 21 seluruh penghasilan periode {{ \App\Models\Penghasilan::namaBulan((int) $bulan) }} {{ $tahun }}?">
            @csrf
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <x-button variant="secondary" data-loading="Menghitung ulang…">Hitung ulang periode</x-button>
        </form>
    @endif
    <x-button :href="route('penghasilan.create')">Tambah penghasilan</x-button>
</x-page-header>
<x-card>
    <form method="get" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[1.25fr_1fr_1fr_1.5fr_1fr_auto] xl:items-end">
        <x-input name="q" label="Nama atau NIP" :value="$search" />
        <x-period-fields :$bulan :$tahun :years="$tahunOptions->push($tahun)->unique()->sortDesc()" all-months />
        <x-select name="id_karyawan" label="Karyawan">
            <option value="">Semua karyawan</option>
            @foreach($karyawanOptions as $person)<option value="{{ $person->id_karyawan }}" @selected((int) $idKaryawan === $person->id_karyawan)>{{ $person->nama }}</option>@endforeach
        </x-select>
        <x-select name="status" label="Status perhitungan">
            <option value="">Semua</option><option value="terhitung" @selected($status === 'terhitung')>Terhitung</option><option value="koreksi" @selected($status === 'koreksi')>Belum dihitung</option>
        </x-select>
        <x-button>Filter</x-button>
    </form>
</x-card>
<x-table>
    <thead><tr><th scope="col">Karyawan</th><th scope="col">Periode</th><th scope="col">Gaji pokok</th><th scope="col">Tunjangan</th><th scope="col">Bruto</th><th scope="col">Iuran pensiun</th><th scope="col">PPh 21</th><th scope="col">Gaji bersih</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
        @forelse($penghasilanList as $row)
            <tr><td class="font-semibold">{{ $row->karyawan->nama }}</td><td class="whitespace-nowrap">{{ $row->nama_masa_pajak }} {{ $row->tahun_pajak }}</td>
                @foreach([$row->gaji_pokok, $row->tunjangan, $row->penghasilan_bruto, $row->iuran_pensiun] as $value)<td><x-rupiah :$value /></td>@endforeach
                <td class="text-right">
                    @if($row->pph21)
                        <a href="{{ route('rekapitulasi.show', $row->pph21) }}" aria-label="Detail PPh 21 {{ $row->karyawan->nama }}, {{ $row->nama_masa_pajak }} {{ $row->tahun_pajak }}" class="font-semibold text-bank-700 underline underline-offset-2">
                            <x-rupiah :value="$row->pph21->pph_terutang" />
                        </a>
                    @else
                        <x-rupiah />
                    @endif
                </td>
                <td><x-rupiah :value="$row->gaji_bersih" /></td>
                <td><x-badge :tone="$row->pph21 ? 'green' : 'gold'">{{ $row->pph21 ? ((float) $row->pph21->pph_terutang < 0 ? 'Terhitung · Lebih potong' : 'Terhitung') : 'Belum dihitung' }}</x-badge></td>
                <td>
                    <div class="flex gap-2">
                        <x-button variant="secondary" :href="route('penghasilan.edit', $row)">Edit</x-button>
                        <form method="post" action="{{ route('pph21.calculate-single', $row) }}"
                              data-confirm="Hitung ulang PPh 21 {{ $row->karyawan->nama }} periode {{ $row->nama_masa_pajak }} {{ $row->tahun_pajak }}?">
                            @csrf
                            <x-button variant="secondary" data-loading="Menghitung…">Hitung ulang</x-button>
                        </form>
                        <x-delete-form :action="route('penghasilan.destroy', $row)" message="Hapus penghasilan ini dan perbarui hasil pajak yang terdampak? Jika seluruh hasil satu tahun terhapus, input ulang dapat memakai parameter pajak terkini." />
                    </div>
                </td>
            </tr>
        @empty<tr><td colspan="10"><x-empty-state message="Penghasilan tidak ditemukan." /></td></tr>@endforelse
    </tbody>
</x-table>
<x-pagination :paginator="$penghasilanList" />
@endsection
