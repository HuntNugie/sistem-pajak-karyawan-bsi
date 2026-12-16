<?php

namespace App\Http\Controllers;

use App\Models\Penghasilan;
use App\Services\Pph21CalculationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class Pph21Controller extends Controller
{
    public function index(Request $request): View
    {
        $tahunOptions = Penghasilan::select('tahun_pajak')->distinct()->orderByDesc('tahun_pajak')->pluck('tahun_pajak');
        $defaultYear = $tahunOptions->first() ?? (int) date('Y');

        $request->validate(['bulan' => ['nullable', 'integer', 'between:1,12'], 'tahun' => ['nullable', 'integer', 'between:2020,2100']]);
        $bulan = $request->integer('bulan', (int) (Penghasilan::where('tahun_pajak', $request->integer('tahun', $defaultYear))->max('masa_pajak') ?? now()->month));
        $tahun = $request->integer('tahun', $defaultYear);
        $tahunOptions = $tahunOptions->push(now()->year, $tahun)->unique()->sortDesc();
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', '');

        $penghasilanList = Penghasilan::query()
            ->with(['karyawan.jabatan', 'karyawan.ptkp', 'pph21'])
            ->where('masa_pajak', $bulan)
            ->where('tahun_pajak', $tahun)
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('karyawan', function ($k) use ($search) {
                    $k->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($status === 'sudah', fn ($q) => $q->whereHas('pph21'))
            ->when($status === 'belum', fn ($q) => $q->whereDoesntHave('pph21'))
            ->orderBy('id_karyawan')
            ->paginate(12)
            ->withQueryString();

        $totalBrutoPeriode = (float) Penghasilan::where('masa_pajak', $bulan)->where('tahun_pajak', $tahun)->sum('penghasilan_bruto');
        $totalPphPeriode = (float) Penghasilan::query()
            ->join('pph21', 'penghasilan.id_penghasilan', '=', 'pph21.id_penghasilan')
            ->where('penghasilan.masa_pajak', $bulan)
            ->where('penghasilan.tahun_pajak', $tahun)
            ->sum('pph21.pph_terutang');

        return view('pph21.index', compact(
            'penghasilanList',
            'tahunOptions',
            'bulan',
            'tahun',
            'search',
            'status',
            'totalBrutoPeriode',
            'totalPphPeriode'
        ));
    }

    public function calculateSingle(Penghasilan $penghasilan, Pph21CalculationService $service): RedirectResponse
    {
        try {
            $pph = $service->calculateForPenghasilan($penghasilan);

            return back()->with(
                'success',
                "PPh 21 {$penghasilan->karyawan->nama} ({$penghasilan->nama_masa_pajak} {$penghasilan->tahun_pajak}) berhasil dihitung: Rp".number_format((float) $pph->pph_terutang, 0, ',', '.')
            );
        } catch (DomainException $e) {
            return back()->with('error', 'Gagal menghitung PPh 21: '.$e->getMessage());
        }
    }

    public function calculatePeriod(Request $request, Pph21CalculationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
        ]);

        try {
            $results = $service->calculateForPeriod((int) $validated['bulan'], (int) $validated['tahun']);

            if ($results->isEmpty()) {
                return back()->with('error', 'Tidak ditemukan data penghasilan pada periode yang dipilih.');
            }

            $namaBulan = Penghasilan::namaBulan((int) $validated['bulan']);

            return redirect()
                ->route('pph21.index', ['bulan' => $validated['bulan'], 'tahun' => $validated['tahun']])
                ->with('success', "Berhasil menghitung PPh Pasal 21 untuk {$results->count()} karyawan periode {$namaBulan} {$validated['tahun']}.");
        } catch (DomainException $e) {
            return back()->with('error', 'Terjadi kesalahan saat menghitung pajak periode: '.$e->getMessage());
        }
    }
}
