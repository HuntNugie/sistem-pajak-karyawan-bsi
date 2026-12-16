<?php

namespace App\Http\Controllers;

use App\Http\Requests\KaryawanRequest;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Ptkp;
use App\Services\Pph21CalculationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $idJabatan = $request->input('id_jabatan', '');
        $statusPtkp = $request->input('status_ptkp', '');
        $kategoriTer = $request->input('kategori_ter', '');
        $statusKerja = $request->input('status_kerja', '');

        $karyawanList = Karyawan::query()
            ->with(['jabatan', 'ptkp'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($idJabatan !== '', fn ($q) => $q->where('id_jabatan', $idJabatan))
            ->when($statusPtkp !== '', fn ($q) => $q->where('status_ptkp', $statusPtkp))
            ->when($kategoriTer !== '', function ($q) use ($kategoriTer) {
                $q->whereHas('ptkp', fn ($p) => $p->where('kategori_ter', $kategoriTer));
            })
            ->when(in_array($statusKerja, ['aktif', 'berhenti'], true), fn ($q) => $q->where('status_kerja', $statusKerja))
            ->withCount('penghasilan')
            ->orderByDesc('id_karyawan')
            ->paginate(10)
            ->withQueryString();

        $jabatanOptions = Jabatan::orderBy('nama_jabatan')->get();
        $ptkpOptions = Ptkp::orderBy('status_ptkp')->get();

        return view('karyawan.index', compact(
            'karyawanList',
            'jabatanOptions',
            'ptkpOptions',
            'search',
            'idJabatan',
            'statusPtkp',
            'kategoriTer',
            'statusKerja'
        ));
    }

    public function create(): View
    {
        $jabatanOptions = Jabatan::orderBy('nama_jabatan')->get();
        $ptkpOptions = Ptkp::orderBy('status_ptkp')->get();

        return view('karyawan.create', compact('jabatanOptions', 'ptkpOptions'));
    }

    public function store(KaryawanRequest $request): RedirectResponse
    {
        $karyawan = Karyawan::createWithNip($request->safe()->except(['status_perkawinan', 'jumlah_tanggungan']));

        return redirect()
            ->route('karyawan.index')
            ->with('success', "Data karyawan berhasil ditambahkan dengan NIP {$karyawan->nip}.");
    }

    public function show(Karyawan $karyawan): View
    {
        $karyawan->load([
            'jabatan',
            'ptkp',
            'penghasilan' => fn ($q) => $q->with('pph21')->orderByDesc('tahun_pajak')->orderByDesc('masa_pajak'),
        ]);

        return view('karyawan.show', compact('karyawan'));
    }

    public function edit(Karyawan $karyawan): View
    {
        $jabatanOptions = Jabatan::orderBy('nama_jabatan')->get();
        $ptkpOptions = Ptkp::orderBy('status_ptkp')->get();

        return view('karyawan.edit', compact('karyawan', 'jabatanOptions', 'ptkpOptions'));
    }

    public function update(KaryawanRequest $request, Karyawan $karyawan, Pph21CalculationService $service): RedirectResponse
    {
        $data = $request->safe()->except(['status_perkawinan', 'jumlah_tanggungan']);

        try {
            DB::transaction(function () use ($karyawan, $data, $service) {
                $karyawan = Karyawan::lockForUpdate()->findOrFail($karyawan->getKey());
                if ($data['status_kerja'] === 'berhenti' && $karyawan->penghasilan()
                    ->where(fn ($query) => $query->where('tahun_pajak', '>', $data['tahun_berhenti'])
                        ->orWhere(fn ($query) => $query->where('tahun_pajak', $data['tahun_berhenti'])
                            ->where('masa_pajak', '>', $data['bulan_berhenti'])))->exists()) {
                    throw ValidationException::withMessages([
                        'bulan_berhenti' => 'Periode berhenti mendahului penghasilan yang sudah tercatat. Koreksi penghasilan tersebut terlebih dahulu.',
                    ]);
                }
                $oldYear = $karyawan->tahun_berhenti;
                $oldMonth = $karyawan->bulan_berhenti;
                $karyawan->update($data);
                if ($karyawan->wasChanged(['status_kerja', 'bulan_berhenti', 'tahun_berhenti'])) {
                    $service->employmentChanged($karyawan, $oldYear, $oldMonth);
                }
            });
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($karyawan) {
            $karyawan = Karyawan::lockForUpdate()->findOrFail($karyawan->getKey());
            if ($karyawan->penghasilan()->exists()) {
                return false;
            }

            return $karyawan->delete();
        });

        return redirect()->route('karyawan.index')->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'Data karyawan berhasil dihapus.' : 'Karyawan memiliki riwayat penghasilan. Gunakan status berhenti untuk menjaga riwayat.',
        );
    }
}
