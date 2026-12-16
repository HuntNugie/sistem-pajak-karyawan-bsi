<thead>
    <tr><th scope="col">NIP</th><th scope="col">Nama karyawan</th><th scope="col">Jabatan</th><th scope="col">PTKP</th><th scope="col">Periode</th><th scope="col">Gaji pokok</th><th scope="col">Tunjangan</th><th scope="col">Bruto</th><th scope="col">Iuran pensiun</th><th scope="col">PPh 21</th><th scope="col">Gaji bersih</th><th scope="col">Metode</th><th scope="col">Kelengkapan</th></tr>
</thead>
<tbody>
    @forelse($records as $person)
        @php
            $income = $person->penghasilan->first();
            $tax = $income?->pph21;
            $status = $tax ? 'Terhitung' : ($income ? 'Memerlukan koreksi' : 'Belum input penghasilan');
        @endphp
        <tr>
            <td>{{ $person->nip ?: '—' }}</td>
            <td>
                @if(($web ?? false) && $tax)
                    <a href="{{ route('rekapitulasi.show', $tax) }}" class="font-semibold text-bank-700 underline-offset-4 hover:underline">{{ $person->nama }}</a>
                @else
                    {{ $person->nama }}
                @endif
            </td>
            <td>{{ $tax?->rincian_perhitungan['nama_jabatan'] ?? $person->jabatan->nama_jabatan }}</td>
            <td>{{ $tax?->rincian_perhitungan['status_ptkp'] ?? $person->status_ptkp }}</td>
            <td class="whitespace-nowrap">{{ \App\Models\Penghasilan::namaBulan($filters['bulan']) }} {{ $filters['tahun'] }}</td>
            @foreach([$income?->gaji_pokok, $income?->tunjangan, $income?->penghasilan_bruto, $income?->iuran_pensiun, $tax?->pph_terutang, $income?->gaji_bersih] as $value)
                <td class="amount"><x-rupiah :$value /></td>
            @endforeach
            <td>{{ $tax ? ($tax->jenis_perhitungan === 'TER' ? 'TER' : 'Pasal 17') : '—' }}</td>
            <td>@if($web ?? false)<x-badge :tone="$tax ? 'green' : ($income ? 'gold' : 'neutral')">{{ $status }}</x-badge>@else{{ $status }}@endif</td>
        </tr>
    @empty
        <tr><td colspan="13"><x-empty-state message="Tidak ada karyawan yang cocok dengan filter ini." /></td></tr>
    @endforelse
</tbody>
@if(!($web ?? false))
    <tfoot><tr><td colspan="5"><strong>Total keseluruhan ({{ $summary->jumlah }} karyawan)</strong></td>
        @foreach(['gaji_pokok', 'tunjangan', 'bruto', 'iuran', 'pajak', 'bersih'] as $key)<td class="amount"><x-rupiah :value="$summary->$key" /></td>@endforeach
        <td colspan="2"></td>
    </tr></tfoot>
@endif
