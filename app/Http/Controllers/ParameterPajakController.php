<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParameterPajakRequest;
use App\Models\PengaturanPajak;
use App\Models\Ptkp;
use App\Models\TarifPasal17;
use App\Models\TarifTer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParameterPajakController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'ptkp');
        $kategoriTer = $request->input('kategori_ter', 'A');
        if (! in_array($kategoriTer, ['A', 'B', 'C'], true)) {
            $kategoriTer = 'A';
        }

        $ptkpList = Ptkp::withCount('karyawan')->orderBy('kategori_ter')->orderBy('nilai_ptkp')->get();
        $tarifTerList = TarifTer::where('kategori_ter', $kategoriTer)->orderBy('batas_bawah')->get();
        $tarifPasal17List = TarifPasal17::orderBy('batas_bawah')->get();
        $biayaJabatan = PengaturanPajak::biayaJabatanConfig();

        return view('parameter-pajak.index', compact(
            'tab',
            'kategoriTer',
            'ptkpList',
            'tarifTerList',
            'tarifPasal17List',
            'biayaJabatan'
        ));
    }

    public function storePtkp(ParameterPajakRequest $request): RedirectResponse
    {
        $request->merge(['section' => 'ptkp']);
        $data = $request->validate([
            'status_ptkp' => ['required', 'string', 'max:10', 'unique:ptkp,status_ptkp'],
            'kategori_ter' => ['required', 'in:A,B,C'],
            'nilai_ptkp' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        Ptkp::create($data);

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'ptkp'])
            ->with('success', 'Data PTKP berhasil ditambahkan.');
    }

    public function updatePtkp(Request $request, string $statusPtkp): RedirectResponse
    {
        $ptkp = Ptkp::findOrFail($statusPtkp);

        $data = $request->validate([
            'kategori_ter' => ['required', 'in:A,B,C'],
            'nilai_ptkp' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        $ptkp->update($data);

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'ptkp'])
            ->with('success', "Data PTKP {$ptkp->status_ptkp} berhasil diperbarui.");
    }

    public function destroyPtkp(string $statusPtkp): RedirectResponse
    {
        $ptkp = Ptkp::findOrFail($statusPtkp);

        if ($ptkp->karyawan()->exists()) {
            return redirect()
                ->route('parameter-pajak.index', ['tab' => 'ptkp'])
                ->with('error', "Status PTKP {$ptkp->status_ptkp} tidak dapat dihapus karena masih digunakan oleh karyawan.");
        }

        $ptkp->delete();

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'ptkp'])
            ->with('success', "Data PTKP {$statusPtkp} berhasil dihapus.");
    }

    public function storeTarifTer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori_ter' => ['required', 'in:A,B,C'],
            'batas_bawah' => ['required', 'numeric', 'min:0'],
            'batas_atas' => ['nullable', 'numeric', 'gt:batas_bawah'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'batas_atas.gt' => 'Batas atas harus lebih besar dari batas bawah.',
        ]);

        TarifTer::create($data);

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $data['kategori_ter']])
            ->with('success', 'Lapisan tarif TER berhasil ditambahkan.');
    }

    public function updateTarifTer(Request $request, TarifTer $tarifTer): RedirectResponse
    {
        $data = $request->validate([
            'batas_bawah' => ['required', 'numeric', 'min:0'],
            'batas_atas' => ['nullable', 'numeric', 'gt:batas_bawah'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $tarifTer->update($data);

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $tarifTer->kategori_ter])
            ->with('success', 'Lapisan tarif TER berhasil diperbarui.');
    }

    public function destroyTarifTer(TarifTer $tarifTer): RedirectResponse
    {
        $kategori = $tarifTer->kategori_ter;
        $tarifTer->delete();

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'ter', 'kategori_ter' => $kategori])
            ->with('success', 'Lapisan tarif TER berhasil dihapus.');
    }

    public function storeTarifPasal17(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batas_bawah' => ['required', 'numeric', 'min:0'],
            'batas_atas' => ['nullable', 'numeric', 'gt:batas_bawah'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        TarifPasal17::create($data);

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'pasal17'])
            ->with('success', 'Lapisan tarif Pasal 17 berhasil ditambahkan.');
    }

    public function updateTarifPasal17(Request $request, TarifPasal17 $tarifPasal17): RedirectResponse
    {
        $data = $request->validate([
            'batas_bawah' => ['required', 'numeric', 'min:0'],
            'batas_atas' => ['nullable', 'numeric', 'gt:batas_bawah'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $tarifPasal17->update($data);

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'pasal17'])
            ->with('success', 'Lapisan tarif Pasal 17 berhasil diperbarui.');
    }

    public function destroyTarifPasal17(TarifPasal17 $tarifPasal17): RedirectResponse
    {
        $tarifPasal17->delete();

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'pasal17'])
            ->with('success', 'Lapisan tarif Pasal 17 berhasil dihapus.');
    }

    public function updateBiayaJabatan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'persentase' => ['required', 'numeric', 'min:0', 'max:100'],
            'maksimal_bulanan' => ['required', 'numeric', 'min:0'],
            'maksimal_tahunan' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        PengaturanPajak::updateOrCreate(
            ['kode' => 'biaya_jabatan'],
            array_merge($data, [
                'nama_parameter' => 'Biaya Jabatan Pegawai Tetap (PMK 168/2023)',
            ])
        );

        return redirect()
            ->route('parameter-pajak.index', ['tab' => 'biaya_jabatan'])
            ->with('success', 'Parameter biaya jabatan berhasil diperbarui.');
    }
}
