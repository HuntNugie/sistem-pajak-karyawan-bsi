<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Models\Pph21;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $availableYears = Penghasilan::query()
            ->select('tahun_pajak')
            ->distinct()
            ->orderByDesc('tahun_pajak')
            ->pluck('tahun_pajak');

        $defaultYear = $availableYears->first() ?? (int) date('Y');
        $tahun = (int) $request->input('tahun', $defaultYear);
        $bulan = $request->has('bulan') ? (int) $request->input('bulan') : 12;

        $totalKaryawan = Karyawan::count();
        $totalJabatan = Jabatan::count();

        $penghasilanQuery = Penghasilan::query()->where('tahun_pajak', $tahun);
        if ($bulan >= 1 && $bulan <= 12) {
            $penghasilanQuery->where('masa_pajak', $bulan);
        }

        $totalPenghasilan = (float) $penghasilanQuery->sum('penghasilan_bruto');
        $jumlahDataPenghasilan = (int) $penghasilanQuery->count();

        $pphQuery = Pph21::query()
            ->whereHas('penghasilan', function ($q) use ($tahun, $bulan) {
                $q->where('tahun_pajak', $tahun);
                if ($bulan >= 1 && $bulan <= 12) {
                    $q->where('masa_pajak', $bulan);
                }
            });

        $totalPph21 = (float) (clone $pphQuery)->sum('pph_terutang');
        $jumlahTerhitung = (int) (clone $pphQuery)->count();
        $jumlahTer = (int) (clone $pphQuery)->where('jenis_perhitungan', 'TER')->count();
        $jumlahPasal17 = (int) (clone $pphQuery)->where('jenis_perhitungan', 'PASAL_17')->count();

        // Data grafik Jan-Des untuk tahun terpilih
        $monthlyIncome = Penghasilan::query()
            ->selectRaw('masa_pajak, SUM(penghasilan_bruto) as total_bruto')
            ->where('tahun_pajak', $tahun)
            ->groupBy('masa_pajak')
            ->pluck('total_bruto', 'masa_pajak');

        $monthlyTax = Pph21::query()
            ->join('penghasilan', 'pph21.id_penghasilan', '=', 'penghasilan.id_penghasilan')
            ->selectRaw('penghasilan.masa_pajak as masa_pajak, SUM(pph21.pph_terutang) as total_pph')
            ->where('penghasilan.tahun_pajak', $tahun)
            ->groupBy('penghasilan.masa_pajak')
            ->pluck('total_pph', 'masa_pajak');

        $chartLabels = [];
        $chartBruto = [];
        $chartPph = [];

        for ($m = 1; $m <= 12; $m++) {
            $chartLabels[] = Penghasilan::namaBulan($m);
            $chartBruto[] = (float) ($monthlyIncome[$m] ?? 0);
            $chartPph[] = (float) ($monthlyTax[$m] ?? 0);
        }

        // Ringkasan perhitungan terbaru pada periode terpilih
        $ringkasanTerbaru = Pph21::query()
            ->with(['penghasilan.karyawan.jabatan', 'penghasilan.karyawan.ptkp'])
            ->whereHas('penghasilan', function ($q) use ($tahun, $bulan) {
                $q->where('tahun_pajak', $tahun);
                if ($bulan >= 1 && $bulan <= 12) {
                    $q->where('masa_pajak', $bulan);
                }
            })
            ->orderByDesc('pph_terutang')
            ->limit(6)
            ->get();

        // Distribusi Kategori TER
        $distribusiTer = Karyawan::query()
            ->join('ptkp', 'karyawan.status_ptkp', '=', 'ptkp.status_ptkp')
            ->selectRaw('ptkp.kategori_ter, COUNT(*) as total')
            ->groupBy('ptkp.kategori_ter')
            ->pluck('total', 'kategori_ter');

        return view('dashboard.index', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'availableYears' => $availableYears->isNotEmpty() ? $availableYears : collect([$defaultYear]),
            'totalKaryawan' => $totalKaryawan,
            'totalJabatan' => $totalJabatan,
            'totalPenghasilan' => $totalPenghasilan,
            'totalPph21' => $totalPph21,
            'jumlahDataPenghasilan' => $jumlahDataPenghasilan,
            'jumlahTerhitung' => $jumlahTerhitung,
            'jumlahTer' => $jumlahTer,
            'jumlahPasal17' => $jumlahPasal17,
            'chartLabels' => $chartLabels,
            'chartBruto' => $chartBruto,
            'chartPph' => $chartPph,
            'ringkasanTerbaru' => $ringkasanTerbaru,
            'distribusiTer' => $distribusiTer,
        ]);
    }
}
