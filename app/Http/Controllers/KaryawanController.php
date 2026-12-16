<?php

namespace App\Http\Controllers;

use App\Http\Requests\KaryawanRequest;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Ptkp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $idJabatan = $request->input('id_jabatan', '');
        $statusPtkp = $request->input('status_ptkp', '');
        $kategoriTer = $request->input('kategori_ter', '');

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
            ->orderBy('id_karyawan')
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
            'kategoriTer'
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
        Karyawan::create($request->validated());

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan berhasil ditambahkan.');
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

    public function update(KaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $karyawan->update($request->validated());

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $karyawan->delete();

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan beserta riwayat terkait berhasil dihapus.');
    }
}
