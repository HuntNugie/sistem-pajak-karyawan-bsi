<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Models\Pph21;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RekapitulasiController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $baseQuery = $this->buildFilteredQuery($filters);

        $summary = [
            'jumlah_record' => (clone $baseQuery)->count(),
            'total_bruto' => (float) (clone $baseQuery)->sum('penghasilan_bruto'),
            'total_biaya_jabatan' => (float) (clone $baseQuery)->sum('biaya_jabatan'),
            'total_neto' => (float) (clone $baseQuery)->sum('penghasilan_neto'),
            'total_pph21' => (float) (clone $baseQuery)->sum('pph_terutang'),
        ];

        $rekapList = $baseQuery
            ->orderByDesc('pph21.id_pph21')
            ->paginate(15)
            ->withQueryString();

        $karyawanOptions = Karyawan::orderBy('nama')->get();
        $tahunOptions = Penghasilan::select('tahun_pajak')->distinct()->orderByDesc('tahun_pajak')->pluck('tahun_pajak');
        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([(int) date('Y')]);
        }

        return view('rekapitulasi.index', [
            'rekapList' => $rekapList,
            'summary' => $summary,
            'karyawanOptions' => $karyawanOptions,
            'tahunOptions' => $tahunOptions,
            'filters' => $filters,
        ]);
    }

    public function show(Pph21 $pph21): View
    {
        $pph21->load(['penghasilan.karyawan.jabatan', 'penghasilan.karyawan.ptkp']);

        return view('rekapitulasi.show', compact('pph21'));
    }

    public function print(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $records = $this->buildFilteredQuery($filters)->get();

        return view('rekapitulasi.print', [
            'records' => $records,
            'filters' => $filters,
            'totals' => $this->computeTotals($records),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $records = $this->buildFilteredQuery($filters)->get();

        $pdf = Pdf::loadView('rekapitulasi.pdf', [
            'records' => $records,
            'filters' => $filters,
            'totals' => $this->computeTotals($records),
        ])->setPaper('a4', 'landscape');

        $suffix = ($filters['bulan'] ?: 'semua') . '-' . ($filters['tahun'] ?: 'all');

        return $pdf->download("rekapitulasi-pph21-bsi-astana-anyar-{$suffix}.pdf");
    }

    public function exportExcel(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $records = $this->buildFilteredQuery($filters)->get();
        $totals = $this->computeTotals($records);

        $html = view('rekapitulasi.excel', compact('records', 'filters', 'totals'))->render();
        $suffix = ($filters['bulan'] ?: 'semua') . '-' . ($filters['tahun'] ?: 'all');

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"rekapitulasi-pph21-bsi-astana-anyar-{$suffix}.xls\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function extractFilters(Request $request): array
    {
        $latestYear = Penghasilan::max('tahun_pajak') ?? (int) date('Y');

        return [
            'bulan' => $request->has('bulan') ? (string) $request->input('bulan') : '12',
            'tahun' => $request->has('tahun') ? (string) $request->input('tahun') : (string) $latestYear,
            'id_karyawan' => (string) $request->input('id_karyawan', ''),
            'jenis_perhitungan' => (string) $request->input('jenis_perhitungan', ''),
            'q' => trim((string) $request->input('q', '')),
        ];
    }

    private function buildFilteredQuery(array $filters): Builder
    {
        return Pph21::query()
            ->with(['penghasilan.karyawan.jabatan', 'penghasilan.karyawan.ptkp'])
            ->whereHas('penghasilan', function ($q) use ($filters) {
                if ($filters['bulan'] !== '') {
                    $q->where('masa_pajak', (int) $filters['bulan']);
                }
                if ($filters['tahun'] !== '') {
                    $q->where('tahun_pajak', (int) $filters['tahun']);
                }
                if ($filters['id_karyawan'] !== '') {
                    $q->where('id_karyawan', (int) $filters['id_karyawan']);
                }
                if ($filters['q'] !== '') {
                    $search = $filters['q'];
                    $q->whereHas('karyawan', function ($k) use ($search) {
                        $k->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    });
                }
            })
            ->when($filters['jenis_perhitungan'] !== '', fn ($q) => $q->where('jenis_perhitungan', $filters['jenis_perhitungan']));
    }

    private function computeTotals($records): array
    {
        return [
            'bruto' => (float) $records->sum('penghasilan_bruto'),
            'biaya_jabatan' => (float) $records->sum('biaya_jabatan'),
            'neto' => (float) $records->sum('penghasilan_neto'),
            'pph21' => (float) $records->sum('pph_terutang'),
        ];
    }
}
