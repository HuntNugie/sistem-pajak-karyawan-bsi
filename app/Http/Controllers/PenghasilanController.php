<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenghasilanRequest;
use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Services\Pph21CalculationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenghasilanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $bulan = $request->input('bulan', '');
        $tahun = $request->integer('tahun', (int) (Penghasilan::max('tahun_pajak') ?? now()->year));
        $idKaryawan = $request->input('id_karyawan', '');

        $penghasilanList = Penghasilan::query()
            ->with(['karyawan.jabatan', 'karyawan.ptkp', 'pph21'])
            ->when($request->input('status') === 'terhitung', fn ($q) => $q->whereHas('pph21'))
            ->when($request->input('status') === 'koreksi', fn ($q) => $q->whereDoesntHave('pph21'))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('karyawan', function ($k) use ($search) {
                    $k->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($bulan !== '', fn ($q) => $q->where('masa_pajak', (int) $bulan))
            ->where('tahun_pajak', $tahun)
            ->when($idKaryawan !== '', fn ($q) => $q->where('id_karyawan', (int) $idKaryawan))
            ->orderByDesc('tahun_pajak')
            ->orderByDesc('masa_pajak')
            ->orderBy('id_karyawan')
            ->paginate(12)
            ->withQueryString();

        $karyawanOptions = Karyawan::with('jabatan')->orderBy('nama')->get();
        $tahunOptions = Penghasilan::select('tahun_pajak')->distinct()->orderByDesc('tahun_pajak')->pluck('tahun_pajak');
        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([now()->year]);
        }

        return view('penghasilan.index', compact(
            'penghasilanList',
            'karyawanOptions',
            'tahunOptions',
            'search',
            'bulan',
            'tahun',
            'idKaryawan'
        ));
    }

    public function create(): View
    {
        $karyawanOptions = Karyawan::with(['jabatan', 'ptkp'])->orderBy('nama')->get();

        return view('penghasilan.create', compact('karyawanOptions'));
    }

    public function store(PenghasilanRequest $request, Pph21CalculationService $service): RedirectResponse
    {
        return $this->save($request, $service);
    }

    public function edit(Penghasilan $penghasilan): View
    {
        $penghasilan->load(['karyawan.jabatan', 'karyawan.ptkp', 'pph21']);
        $karyawanOptions = Karyawan::with(['jabatan', 'ptkp'])->orderBy('nama')->get();

        return view('penghasilan.edit', compact('penghasilan', 'karyawanOptions'));
    }

    public function update(PenghasilanRequest $request, Penghasilan $penghasilan, Pph21CalculationService $service): RedirectResponse
    {
        return $this->save($request, $service, $penghasilan);
    }

    public function destroy(Penghasilan $penghasilan, Pph21CalculationService $service): RedirectResponse
    {
        try {
            $service->deletePenghasilan($penghasilan);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('penghasilan.index')->with('success', 'Penghasilan dihapus dan hasil pajak terkait diperbarui.');
    }

    private function save(PenghasilanRequest $request, Pph21CalculationService $service, ?Penghasilan $penghasilan = null): RedirectResponse
    {
        try {
            $record = $service->savePenghasilan($request->validated(), $penghasilan);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('penghasilan.index', ['bulan' => $record->masa_pajak, 'tahun' => $record->tahun_pajak])
            ->with('success', 'Penghasilan, PPh 21, dan gaji bersih berhasil disimpan.');
    }
}
