<?php

namespace App\Http\Controllers;

use App\Http\Requests\KaryawanRequest;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Ptkp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'id_jabatan' => ['nullable', 'integer', 'min:1'],
            'status_ptkp' => ['nullable', 'string', 'max:10'],
            'kategori_ter' => ['nullable', 'in:A,B,C'],
            'status_kerja' => ['nullable', 'in:aktif,berhenti'],
        ]);
        $search = $filters['q'] ?? '';
        $idJabatan = $filters['id_jabatan'] ?? '';
        $statusPtkp = $filters['status_ptkp'] ?? '';
        $kategoriTer = $filters['kategori_ter'] ?? '';
        $statusKerja = $filters['status_kerja'] ?? '';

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
            ->when($kategoriTer !== '', fn ($q) => $q->inTerCategory($kategoriTer))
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

    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($karyawan) {
            $karyawan = Karyawan::lockForUpdate()->findOrFail($karyawan->getKey());
            if ($karyawan->penghasilan()->exists() || $karyawan->pph21()->exists()) {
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
