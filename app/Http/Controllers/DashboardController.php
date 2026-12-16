<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Penghasilan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['bulan' => ['nullable', 'integer', 'between:1,12'], 'tahun' => ['nullable', 'integer', 'between:2020,2100']]);
        $tahunOptions = Penghasilan::distinct()->orderByDesc('tahun_pajak')->pluck('tahun_pajak');
        $tahun = $request->integer('tahun', $tahunOptions->first() ?? now()->year);
        $bulan = $request->integer('bulan', (int) (Penghasilan::where('tahun_pajak', $tahun)->max('masa_pajak') ?? now()->month));
        $tahunOptions = $tahunOptions->push(now()->year, $tahun)->unique()->sortDesc();

        $penghasilan = Penghasilan::query()->where('tahun_pajak', $tahun)->where('masa_pajak', $bulan);
        $jumlahInput = (clone $penghasilan)->count();
        $jumlahEligible = Karyawan::eligibleForPeriod($bulan, $tahun)
            ->whereDoesntHave('penghasilan', fn ($query) => $query->where('tahun_pajak', $tahun)->where('masa_pajak', $bulan))
            ->count();

        $hasil = (clone $penghasilan)->join('pph21', 'pph21.id_penghasilan', '=', 'penghasilan.id_penghasilan');
        $ringkasan = (clone $hasil)->selectRaw('COUNT(*) AS jumlah, SUM(pph21.pph_terutang) AS pajak, SUM(penghasilan.penghasilan_bruto - penghasilan.iuran_pensiun - pph21.pph_terutang) AS bersih')->first();
        $terbaru = (clone $penghasilan)->whereHas('pph21')->with(['karyawan.jabatan', 'pph21'])->latest('id_penghasilan')->limit(6)->get();

        return view('dashboard.index', [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tahunOptions' => $tahunOptions,
            'totalKaryawan' => Karyawan::count(),
            'totalJabatan' => Jabatan::count(),
            'totalPenghasilan' => $penghasilan->sum('penghasilan_bruto'),
            'jumlahInput' => $jumlahInput,
            'jumlahBelumInput' => $jumlahEligible,
            'jumlahTerhitung' => (int) $ringkasan->jumlah,
            'totalPph21' => $ringkasan->pajak,
            'totalGajiBersih' => $ringkasan->bersih,
            'terbaru' => $terbaru,
        ]);
    }
}
