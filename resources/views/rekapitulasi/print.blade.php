<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Rekapitulasi PPh 21 · {{ $periode }}</title>
    <link rel="icon" type="image/vnd.microsoft.icon" href="{{ asset('favicon.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@page { size: A4 landscape; margin: 12mm; }</style>
</head>
<body class="bg-bank-50 p-4 text-ink sm:p-6 print:bg-white print:p-0">
    <main class="mx-auto max-w-[1500px] space-y-4">
        <div class="flex flex-wrap gap-3 print:hidden">
            <x-button variant="secondary" :href="route('rekapitulasi.index', $filters)">Kembali</x-button>
            <x-button type="button" data-print>Cetak laporan</x-button>
            <x-button variant="secondary" :href="route('rekapitulasi.export-pdf', $filters)">Unduh PDF</x-button>
        </div>
        <header class="flex items-center gap-4 border-b-2 border-bank-500 pb-4">
            <img src="{{ asset('logo.jpeg') }}" alt="Logo SIA PPh 21" width="70" height="70" class="rounded-xl">
            <div><h1 class="text-2xl font-bold">Rekapitulasi PPh Pasal 21</h1><p>PT Bank Syariah Indonesia KCP Astana Anyar</p><p class="text-sm">{{ $periode }} · Tanggal cetak {{ now('Asia/Jakarta')->format('d/m/Y') }}</p></div>
        </header>
        <div class="overflow-x-auto print:overflow-visible">
            <table class="w-full rounded-xl bg-white text-left text-xs print:text-[7pt] [&_th]:bg-bank-100 [&_th]:p-2 [&_td]:border-b [&_td]:border-bank-200 [&_td]:p-2 print:[&_td]:p-1 print:[&_th]:p-1 print:[&_tr]:break-inside-avoid print:[&_tfoot]:table-row-group">
                @include('rekapitulasi._table')
            </table>
        </div>
        <p class="text-xs">{{ $summary->jumlah_input }} sudah input · {{ $summary->jumlah - $summary->jumlah_input }} belum input · {{ $summary->jumlah_terhitung }} terhitung. Tanda — menunjukkan nominal yang belum tersedia. Total gaji bersih mencakup penghasilan yang sudah dihitung.</p>
        <div class="ml-auto mt-6 w-56 break-inside-avoid text-center text-sm">Pimpinan KCP Astana Anyar<div class="mt-14 border-b border-ink"></div></div>
    </main>
</body>
</html>
