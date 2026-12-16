<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParameterPajakRequest;
use App\Models\PengaturanPajak;
use App\Models\Ptkp;
use App\Models\TarifPasal17;
use App\Models\TarifTer;
use App\StatusPtkp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

        return view('parameter-pajak.index', [
            'tab' => $tab,
            'kategoriTer' => $kategoriTer,
            'ptkpList' => Ptkp::withCount('karyawan')->orderBy('status_ptkp')->get(),
            'tarifTerList' => TarifTer::where('kategori_ter', $kategoriTer)->orderBy('batas_bawah')->get(),
            'tarifPasal17List' => TarifPasal17::orderBy('batas_bawah')->get(),
            'biayaJabatan' => PengaturanPajak::biayaJabatanConfig(),
        ]);
    }

    public function storePtkp(ParameterPajakRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['kategori_ter'] = StatusPtkp::from($data['status_ptkp'])->kategoriTer();
        Ptkp::create($data);

        return $this->saved('ptkp');
    }

    public function updatePtkp(ParameterPajakRequest $request, string $statusPtkp): RedirectResponse
    {
        $ptkp = Ptkp::findOrFail($statusPtkp);
        $status = StatusPtkp::tryFrom($statusPtkp);
        if ($status === null) {
            throw ValidationException::withMessages(['status_ptkp' => 'Status lama ini tidak termasuk daftar PTKP yang didukung.']);
        }
        $ptkp->update($request->validated() + ['kategori_ter' => $status->kategoriTer()]);

        return $this->saved('ptkp');
    }

    public function destroyPtkp(string $statusPtkp): RedirectResponse
    {
        $ptkp = Ptkp::findOrFail($statusPtkp);
        if ($ptkp->karyawan()->exists()) {
            return back()->with('error', 'PTKP masih digunakan oleh karyawan.');
        }
        $ptkp->delete();

        return $this->saved('ptkp');
    }

    public function storeTarifTer(Request $request): RedirectResponse
    {
        $data = $this->tarifData($request, ['kategori_ter' => ['required', 'in:A,B,C']]);
        DB::transaction(function () use ($data) {
            $this->ensureNoOverlap(TarifTer::where('kategori_ter', $data['kategori_ter']), $data);
            TarifTer::create($data);
        });

        return $this->saved('ter', $data['kategori_ter']);
    }

    public function updateTarifTer(Request $request, TarifTer $tarifTer): RedirectResponse
    {
        $data = $this->tarifData($request);
        DB::transaction(function () use ($tarifTer, $data) {
            $this->ensureNoOverlap(TarifTer::where('kategori_ter', $tarifTer->kategori_ter)->whereKeyNot($tarifTer->getKey()), $data);
            $tarifTer->update($data);
        });

        return $this->saved('ter', $tarifTer->kategori_ter);
    }

    public function destroyTarifTer(TarifTer $tarifTer): RedirectResponse
    {
        $tarifTer->delete();

        return $this->saved('ter', $tarifTer->kategori_ter);
    }

    public function storeTarifPasal17(Request $request): RedirectResponse
    {
        $data = $this->tarifData($request);
        DB::transaction(function () use ($data) {
            $this->ensureNoOverlap(TarifPasal17::query(), $data);
            TarifPasal17::create($data);
        });

        return $this->saved('pasal17');
    }

    public function updateTarifPasal17(Request $request, TarifPasal17 $tarifPasal17): RedirectResponse
    {
        $data = $this->tarifData($request);
        DB::transaction(function () use ($tarifPasal17, $data) {
            $this->ensureNoOverlap(TarifPasal17::whereKeyNot($tarifPasal17->getKey()), $data);
            $tarifPasal17->update($data);
        });

        return $this->saved('pasal17');
    }

    public function destroyTarifPasal17(TarifPasal17 $tarifPasal17): RedirectResponse
    {
        $tarifPasal17->delete();

        return $this->saved('pasal17');
    }

    public function updateBiayaJabatan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'persentase' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'maksimal_bulanan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'maksimal_tahunan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        PengaturanPajak::updateOrCreate(['kode' => 'biaya_jabatan'], $data + [
            'nama_parameter' => 'Biaya Jabatan Pegawai Tetap (PMK 168/2023)',
        ]);

        return $this->saved('biaya_jabatan');
    }

    private function tarifData(Request $request, array $extra = []): array
    {
        return $request->validate($extra + [
            'batas_bawah' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'batas_atas' => ['present', 'nullable', 'numeric', 'gt:batas_bawah', 'max:9999999999999.99', 'decimal:0,2'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
        ]);
    }

    private function ensureNoOverlap(Builder $query, array $data): void
    {
        $match = $query->where(fn (Builder $query) => $query->whereNull('batas_atas')->orWhere('batas_atas', '>', $data['batas_bawah']))
            ->when($data['batas_atas'] !== null, fn (Builder $query) => $query->where('batas_bawah', '<', $data['batas_atas']))
            ->lockForUpdate()->first();

        if ($match) {
            throw ValidationException::withMessages(['batas_bawah' => 'Rentang tarif bertumpang tindih dengan lapisan yang sudah ada.']);
        }
    }

    private function saved(string $tab, ?string $kategori = null): RedirectResponse
    {
        return redirect()->route('parameter-pajak.index', array_filter(['tab' => $tab, 'kategori_ter' => $kategori]))
            ->with('success', 'Perubahan parameter pajak tersimpan.');
    }
}
