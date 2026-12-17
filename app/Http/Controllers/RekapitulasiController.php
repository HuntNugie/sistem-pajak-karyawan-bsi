<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Models\Pph21;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RekapitulasiController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = $this->reportQuery($filters);

        return view('rekapitulasi.index', [
            'filters' => $filters,
            'periode' => Penghasilan::namaBulan($filters['bulan']).' '.$filters['tahun'],
            'summary' => $this->summarize(clone $query),
            'rekapList' => $query->paginate(15)->appends($filters),
            'tahunOptions' => Penghasilan::distinct()->pluck('tahun_pajak')->push(now()->year, $filters['tahun'])->unique()->sortDesc(),
        ]);
    }

    public function show(Pph21 $pph21): View
    {
        $pph21->load('penghasilan.karyawan.jabatan', 'penghasilan.karyawan.ptkp');
        $pph21->penghasilan->setRelation('pph21', $pph21);

        return view('rekapitulasi.show', compact('pph21'));
    }

    public function print(Request $request): View
    {
        return view('rekapitulasi.print', $this->report($request));
    }

    public function exportPdf(Request $request): Response
    {
        $report = $this->report($request);
        $bulan = str_pad((string) $report['filters']['bulan'], 2, '0', STR_PAD_LEFT);
        $tahun = $report['filters']['tahun'];

        return Pdf::loadView('rekapitulasi.pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download("rekapitulasi-pph21-{$tahun}-{$bulan}.pdf");
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'jenis_perhitungan' => ['nullable', 'in:TER,PASAL_17'],
            'status' => ['nullable', 'in:terhitung,belum_input,koreksi'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $tahun = (int) ($data['tahun'] ?? Penghasilan::max('tahun_pajak') ?? now()->year);
        $bulan = (int) ($data['bulan'] ?? Penghasilan::where('tahun_pajak', $tahun)->max('masa_pajak') ?? now()->month);

        return ['tahun' => $tahun, 'bulan' => $bulan] + $data;
    }

    private function reportQuery(array $filters): Builder
    {
        $bulan = $filters['bulan'];
        $tahun = $filters['tahun'];

        return Karyawan::query()
            ->select('karyawan.*')
            ->leftJoin('penghasilan', function (JoinClause $join) use ($bulan, $tahun) {
                $join->on('penghasilan.id_karyawan', '=', 'karyawan.id_karyawan')
                    ->where('penghasilan.masa_pajak', $bulan)
                    ->where('penghasilan.tahun_pajak', $tahun);
            })
            ->leftJoin('pph21', 'pph21.id_penghasilan', '=', 'penghasilan.id_penghasilan')
            ->with(['jabatan', 'penghasilan' => fn ($query) => $query
                ->where('masa_pajak', $bulan)->where('tahun_pajak', $tahun)->with('pph21')])
            ->where(fn (Builder $query) => $query->eligibleForPeriod($bulan, $tahun)->orWhereNotNull('penghasilan.id_penghasilan'))
            ->when($filters['jenis_perhitungan'] ?? null, fn (Builder $query, $type) => $query->where('pph21.jenis_perhitungan', $type))
            ->when(($filters['q'] ?? '') !== '', function (Builder $query) use ($filters): void {
                $pattern = '%'.$filters['q'].'%';
                $query->where(fn (Builder $rows) => $rows->where('karyawan.nama', 'like', $pattern)
                    ->orWhere('karyawan.nip', 'like', $pattern)
                    ->orWhere('pph21.rincian_perhitungan->nama_karyawan', 'like', $pattern)
                    ->orWhere('pph21.rincian_perhitungan->nip', 'like', $pattern));
            })
            ->when(($filters['status'] ?? '') === 'terhitung', fn (Builder $query) => $query->whereNotNull('pph21.id_pph21'))
            ->when(($filters['status'] ?? '') === 'belum_input', fn (Builder $query) => $query->whereNull('penghasilan.id_penghasilan'))
            ->when(($filters['status'] ?? '') === 'koreksi', fn (Builder $query) => $query->whereNotNull('penghasilan.id_penghasilan')->whereNull('pph21.id_pph21'))
            ->orderBy('karyawan.nama')->orderBy('karyawan.id_karyawan');
    }

    private function summarize(Builder $query): Karyawan
    {
        return $query->withoutEagerLoads()->reorder()->select([])->selectRaw(
            'COUNT(*) AS jumlah, COUNT(penghasilan.id_penghasilan) AS jumlah_input, COUNT(pph21.id_pph21) AS jumlah_terhitung,
            SUM(penghasilan.gaji_pokok) AS gaji_pokok, SUM(penghasilan.tunjangan) AS tunjangan,
            SUM(penghasilan.penghasilan_bruto) AS bruto, SUM(penghasilan.iuran_pensiun) AS iuran,
            SUM(pph21.pph_terutang) AS pajak,
            SUM(penghasilan.penghasilan_bruto - penghasilan.iuran_pensiun - pph21.pph_terutang) AS bersih'
        )->firstOrFail();
    }

    private function report(Request $request): array
    {
        $filters = $this->filters($request);
        $query = $this->reportQuery($filters);

        return [
            'filters' => $filters,
            'periode' => Penghasilan::namaBulan($filters['bulan']).' '.$filters['tahun'],
            'records' => $query->get(),
            'summary' => $this->summarize(clone $query),
        ];
    }
}
