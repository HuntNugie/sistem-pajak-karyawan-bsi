<thead>
    <tr>
        <th scope="col">NIP</th><th scope="col">Nama karyawan</th><th scope="col">Jabatan</th><th scope="col">PTKP</th><th scope="col">Periode</th>
        @foreach(['Gaji pokok', 'Tunjangan', 'Bruto', 'Iuran pensiun', 'PPh 21', 'Gaji bersih'] as $label)
            <th scope="col" class="amount text-right">{{ $label }}</th>
        @endforeach
        <th scope="col">Metode</th><th scope="col">Kelengkapan</th>
    </tr>
</thead>
<tbody>
    @forelse($records as $person)
        @php
            $income = $person->penghasilan->first();
            $tax = $income?->pph21;
            $detail = $tax?->rincian_perhitungan ?? [];
            $name = $detail['nama_karyawan'] ?? $person->nama;
            $status = $tax
                ? ((float) $tax->pph_terutang < 0 ? 'Terhitung · Lebih potong' : 'Terhitung')
                : ($income ? 'Belum dihitung' : 'Belum Input');
        @endphp
        <tr>
            <td>{{ ($detail['nip'] ?? $person->nip) ?: '—' }}</td>
            <td>
                @if(($web ?? false) && $tax)
                    <a href="{{ route('rekapitulasi.show', $tax) }}" class="font-semibold text-bank-700 underline-offset-4 hover:underline">{{ $name }}</a>
                @else
                    {{ $name }}
                @endif
            </td>
            <td>{{ $detail['nama_jabatan'] ?? $person->jabatan->nama_jabatan }}</td>
            <td>{{ $detail['status_ptkp'] ?? $person->status_ptkp }}</td>
            <td class="whitespace-nowrap">{{ $periode }}</td>
            @foreach([$income?->gaji_pokok, $income?->tunjangan, $income?->penghasilan_bruto, $income?->iuran_pensiun, $tax?->pph_terutang, $income?->gaji_bersih] as $value)
                <td class="amount text-right"><x-rupiah :$value /></td>
            @endforeach
            <td>{{ $tax ? ($tax->jenis_perhitungan === 'TER' ? 'TER' : 'Pasal 17') : '—' }}</td>
            <td>@if($web ?? false)<x-badge :tone="$tax ? 'green' : ($income ? 'gold' : 'neutral')">{{ $status }}</x-badge>@else{{ $status }}@endif</td>
        </tr>
    @empty
        <tr><td colspan="13">
            @if($web ?? false)
                <x-empty-state message="Tidak ada karyawan yang cocok dengan filter ini." />
            @else
                Tidak ada karyawan yang cocok dengan filter ini.
            @endif
        </td></tr>
    @endforelse
</tbody>
<tfoot class="bg-bank-50 font-semibold">
    <tr>
        <td colspan="5">Total keseluruhan ({{ $summary->jumlah }} karyawan)</td>
        @foreach(['gaji_pokok', 'tunjangan', 'bruto', 'iuran', 'pajak', 'bersih'] as $key)
            <td class="amount text-right"><x-rupiah :value="$summary->$key" /></td>
        @endforeach
        <td colspan="2"></td>
    </tr>
</tfoot>
