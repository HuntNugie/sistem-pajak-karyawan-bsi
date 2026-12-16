<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenghasilanRequest;
use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Services\Pph21CalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenghasilanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $bulan = $request->input('bulan', '');
        $tahun = $request->input('tahun', '');
        $idKaryawan = $request->input('id_karyawan', '');

        $penghasilanList = Penghasilan::query()
            ->with(['karyawan.jabatan', 'karyawan.ptkp', 'pph21'])
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('karyawan', function ($k) use ($search) {
                    $k->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($bulan !== '', fn ($q) => $q->where('masa_pajak', (int) $bulan))
            ->when($tahun !== '', fn ($q) => $q->where('tahun_pajak', (int) $tahun))
            ->when($idKaryawan !== '', fn ($q) => $q->where('id_karyawan', (int) $idKaryawan))
            ->orderByDesc('tahun_pajak')
            ->orderByDesc('masa_pajak')
            ->orderBy('id_karyawan')
            ->paginate(12)
            ->withQueryString();

        $karyawanOptions = Karyawan::with('jabatan')->orderBy('nama')->get();
        $tahunOptions = Penghasilan::select('tahun_pajak')->distinct()->orderByDesc('tahun_pajak')->pluck('tahun_pajak');
        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([(int) date('Y')]);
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
        $data = $request->validated();
        $data['tunjangan'] = (float) ($data['tunjangan'] ?? 0);
        $data['iuran_pensiun'] = (float) ($data['iuran_pensiun'] ?? 0);
        $data['penghasilan_bruto'] = (float) $data['gaji_pokok'] + $data['tunjangan'];

        $penghasilan = Penghasilan::create($data);

        if ($request->boolean('hitung_sekarang')) {
            $service->calculateForPenghasilan($penghasilan);

            return redirect()
                ->route('penghasilan.index', ['bulan' => $penghasilan->masa_pajak, 'tahun' => $penghasilan->tahun_pajak])
                ->with('success', 'Data penghasilan disimpan dan PPh Pasal 21 berhasil dihitung otomatis.');
        }

        return redirect()
            ->route('penghasilan.index', ['bulan' => $penghasilan->masa_pajak, 'tahun' => $penghasilan->tahun_pajak])
            ->with('success', 'Data penghasilan berhasil disimpan.');
    }

    public function edit(Penghasilan $penghasilan): View
    {
        $penghasilan->load(['karyawan.jabatan', 'karyawan.ptkp', 'pph21']);
        $karyawanOptions = Karyawan::with(['jabatan', 'ptkp'])->orderBy('nama')->get();

        return view('penghasilan.edit', compact('penghasilan', 'karyawanOptions'));
    }

    public function update(PenghasilanRequest $request, Penghasilan $penghasilan, Pph21CalculationService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['tunjangan'] = (float) ($data['tunjangan'] ?? 0);
        $data['iuran_pensiun'] = (float) ($data['iuran_pensiun'] ?? 0);
        $data['penghasilan_bruto'] = (float) $data['gaji_pokok'] + $data['tunjangan'];

        $penghasilan->update($data);

        if ($penghasilan->pph21()->exists() || $request->boolean('hitung_sekarang')) {
            $service->calculateForPenghasilan($penghasilan->fresh());
        }

        return redirect()
            ->route('penghasilan.index', ['bulan' => $penghasilan->masa_pajak, 'tahun' => $penghasilan->tahun_pajak])
            ->with('success', 'Data penghasilan berhasil diperbarui.');
    }

    public function destroy(Penghasilan $penghasilan): RedirectResponse
    {
        $penghasilan->delete();

        return redirect()
            ->route('penghasilan.index')
            ->with('success', 'Data penghasilan berhasil dihapus.');
    }
}
