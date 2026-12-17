<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi PPh Pasal 21 · {{ $periode }}</title>
    <style>
        @page { margin: 28pt 24pt; }
        body { font-family: Helvetica, sans-serif; font-size: 8.5pt; color: #192c24; }
        header { border-bottom: 2pt solid #007844; margin-bottom: 12pt; padding-bottom: 8pt; }
        header img { width: 50pt; height: 50pt; float: left; margin-right: 12pt; }
        h1 { font-size: 17pt; color: #005a34; margin: 0 0 4pt; }
        header p { margin: 2pt 0; }
        table { width: 100%; border-collapse: collapse; font-size: 7pt; table-layout: fixed; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; background: #f3f7f5; font-weight: bold; }
        tr { page-break-inside: avoid; }
        th, td { padding: 4pt 3pt; border-bottom: .5pt solid #d6e8dd; vertical-align: top; word-wrap: break-word; }
        th { text-align: left; background: #e6f2ec; color: #005a34; }
        th.amount, td.amount { text-align: right; }
        .note { font-size: 7pt; }
        .signature { width: 145pt; margin: 18pt 0 0 auto; text-align: center; page-break-inside: avoid; }
        .signature div { margin-top: 34pt; border-bottom: .5pt solid #192c24; }
    </style>
</head>
<body>
    <header>
        <img src="{{ public_path('logo.jpeg') }}" alt="Logo SIA PPh 21">
        <h1>Rekapitulasi PPh Pasal 21</h1>
        <p>PT Bank Syariah Indonesia KCP Astana Anyar</p>
        <p>Periode {{ $periode }} · Tanggal cetak {{ now('Asia/Jakarta')->format('d/m/Y') }}</p>
    </header>
    <table>
        <colgroup>
            @foreach([6.5, 14.5, 12, 4, 6, 7.5, 7, 7.5, 6, 7, 8, 5, 9] as $width)
                <col width="{{ $width }}%">
            @endforeach
        </colgroup>
        @include('rekapitulasi._table')
    </table>
    <p class="note">{{ $summary->jumlah_input }} sudah input · {{ $summary->jumlah - $summary->jumlah_input }} belum input · {{ $summary->jumlah_terhitung }} terhitung. Tanda — menunjukkan nominal yang belum tersedia. Total gaji bersih mencakup penghasilan yang sudah dihitung.</p>
    <div class="signature">Pimpinan KCP Astana Anyar<div></div></div>
</body>
</html>
