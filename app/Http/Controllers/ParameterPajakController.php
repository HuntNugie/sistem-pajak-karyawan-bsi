<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParameterPajakRequest;
use App\Models\PengaturanPajak;
use App\Models\Ptkp;
use App\Models\TarifPasal17;
use App\Models\TarifTer;
use App\StatusPtkp;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        $ptkpList = Ptkp::withCount('karyawan')->orderBy('status_ptkp')->get();
        $edit = $request->query('edit');
        $statusEdit = $tab === 'ptkp' && is_string($edit) ? StatusPtkp::tryFrom($edit) : null;
        $rates = match ($tab) {
            'ter' => TarifTer::where('kategori_ter', $kategoriTer)->orderBy('batas_bawah')->get(),
            'pasal17' => TarifPasal17::orderBy('batas_bawah')->get(),
            default => null,
        };
        $editTarif = $request->query('edit_tarif');

        return view('parameter-pajak.index', [
            'tab' => $tab,
            'kategoriTer' => $kategoriTer,
            'ptkpList' => $ptkpList,
            'editingPtkp' => $statusEdit ? $ptkpList->firstWhere('status_ptkp', $statusEdit->value) : null,
            'rates' => $rates,
            'editingRate' => is_string($editTarif) && ctype_digit($editTarif) ? $rates?->find($editTarif) : null,
            'scheduleIssue' => $rates === null ? null : $this->tariffScheduleIssue($rates),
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
        abort_unless($ptkp->getKey() === $statusPtkp, 404);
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
        abort_unless($ptkp->getKey() === $statusPtkp, 404);
        $pesanDigunakan = 'Status PTKP tidak dapat dihapus karena masih digunakan oleh karyawan.';

        if ($ptkp->karyawan()->exists()) {
            return back()->with('error', $pesanDigunakan);
        }

        try {
            $ptkp->delete();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451
                || ! str_contains($exception->errorInfo[2] ?? '', '`karyawan_status_ptkp_foreign`')) {
                throw $exception;
            }

            return back()->with('error', $pesanDigunakan);
        }

        return $this->saved('ptkp');
    }

    public function storeTarifTer(Request $request): RedirectResponse
    {
        $data = $this->tarifData($request, ['kategori_ter' => ['required', 'in:A,B,C']]);
        $this->changeTariff(TarifTer::where('kategori_ter', $data['kategori_ter']), $data);

        return $this->saved('ter', $data['kategori_ter']);
    }

    public function updateTarifTer(Request $request, TarifTer $tarifTer): RedirectResponse
    {
        $data = $this->tarifData($request);
        $this->changeTariff(TarifTer::where('kategori_ter', $tarifTer->kategori_ter), $data, $tarifTer->getKey());

        return $this->saved('ter', $tarifTer->kategori_ter);
    }

    public function destroyTarifTer(TarifTer $tarifTer): RedirectResponse
    {
        $this->changeTariff(TarifTer::where('kategori_ter', $tarifTer->kategori_ter), null, $tarifTer->getKey());

        return $this->saved('ter', $tarifTer->kategori_ter);
    }

    public function storeTarifPasal17(Request $request): RedirectResponse
    {
        $data = $this->tarifData($request);
        $this->changeTariff(TarifPasal17::query(), $data);

        return $this->saved('pasal17');
    }

    public function updateTarifPasal17(Request $request, TarifPasal17 $tarifPasal17): RedirectResponse
    {
        $data = $this->tarifData($request);
        $this->changeTariff(TarifPasal17::query(), $data, $tarifPasal17->getKey());

        return $this->saved('pasal17');
    }

    public function destroyTarifPasal17(TarifPasal17 $tarifPasal17): RedirectResponse
    {
        $this->changeTariff(TarifPasal17::query(), null, $tarifPasal17->getKey());

        return $this->saved('pasal17');
    }

    public function updateBiayaJabatan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'persentase' => ['bail', 'required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'maksimal_bulanan' => ['bail', 'required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'maksimal_tahunan' => ['bail', 'required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'keterangan' => ['bail', 'nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh negatif.',
            'decimal' => ':attribute boleh memiliki paling banyak dua angka desimal.',
            'persentase.max' => 'Persentase biaya jabatan tidak boleh melebihi 100%.',
            'maksimal_bulanan.max' => 'Batas bulanan tidak boleh melebihi Rp 9.999.999.999.999,99.',
            'maksimal_tahunan.max' => 'Batas tahunan tidak boleh melebihi Rp 9.999.999.999.999,99.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan tidak boleh melebihi 500 karakter.',
        ], [
            'persentase' => 'Persentase biaya jabatan',
            'maksimal_bulanan' => 'Batas bulanan',
            'maksimal_tahunan' => 'Batas tahunan',
        ]);

        PengaturanPajak::updateOrCreate(['kode' => 'biaya_jabatan'], $data + [
            'nama_parameter' => 'Biaya Jabatan Pegawai Tetap (PMK 168/2023)',
        ]);

        return $this->saved('biaya_jabatan');
    }

    private function tarifData(Request $request, array $extra = []): array
    {
        return $request->validate($extra + [
            'batas_bawah' => ['bail', 'required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'batas_atas' => ['bail', 'present', 'nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2', 'gt:batas_bawah'],
            'tarif' => ['bail', 'required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
        ], [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh negatif.',
            'decimal' => ':attribute boleh memiliki paling banyak dua angka desimal.',
            'kategori_ter.in' => 'Kategori TER harus A, B, atau C.',
            'batas_bawah.max' => 'Batas bawah tidak boleh melebihi Rp 9.999.999.999.999,99.',
            'batas_atas.max' => 'Batas atas tidak boleh melebihi Rp 9.999.999.999.999,99.',
            'batas_atas.present' => 'Sertakan batas atas. Kosongkan nilainya jika lapisan ini tanpa batas.',
            'batas_atas.gt' => 'Batas atas harus lebih besar dari batas bawah.',
            'tarif.max' => 'Tarif tidak boleh melebihi 100%.',
        ], [
            'kategori_ter' => 'Kategori TER',
            'batas_bawah' => 'Batas bawah',
            'batas_atas' => 'Batas atas',
            'tarif' => 'Tarif',
        ]);
    }

    private function changeTariff(Builder $query, ?array $data, ?int $id = null): void
    {
        DB::transaction(function () use ($query, $data, $id): void {
            $model = $query->getModel();
            $rates = (clone $query)->orderBy('batas_bawah')->orderBy($model->getKeyName())->lockForUpdate()->get();
            $current = $id === null ? null : $rates->findOrFail($id);
            $candidate = $rates->except($id);
            $replacement = $data === null ? null : $model->newInstance($data);
            if ($replacement !== null) {
                $candidate->push($replacement);
            }

            $issue = $this->tariffScheduleIssue($candidate);
            if ($issue !== null) {
                throw ValidationException::withMessages($data === null
                    ? ['jadwal_tarif' => 'Tarif tidak dapat dihapus. '.$issue]
                    : ['batas_bawah' => 'Perubahan ditolak. '.$issue]);
            }

            if ($replacement === null) {
                $current->delete();
            } elseif ($current === null) {
                $replacement->save();
            } else {
                $current->update($data);
            }
        }, 3);
    }

    /** @param Collection<int, TarifTer|TarifPasal17> $rates */
    private function tariffScheduleIssue(Collection $rates): ?string
    {
        if ($rates->isEmpty()) {
            return 'Jadwal tarif harus memiliki minimal satu lapisan.';
        }

        $rates = $rates->sort(fn (TarifTer|TarifPasal17 $first, TarifTer|TarifPasal17 $second): int => BigDecimal::of($first->batas_bawah)->compareTo($second->batas_bawah));
        $expectedLower = BigDecimal::of(0);
        if (! $expectedLower->isEqualTo($rates->first()->batas_bawah)) {
            return 'Lapisan pertama harus dimulai dari Rp 0.';
        }

        foreach ($rates as $rate) {
            $lower = BigDecimal::of($rate->batas_bawah);
            $percentage = BigDecimal::of($rate->tarif);
            if ($percentage->isLessThan(0) || $percentage->isGreaterThan(100)) {
                return 'Persentase setiap lapisan harus berada dalam rentang 0% hingga 100%.';
            }
            if ($expectedLower === null) {
                return 'Hanya lapisan terakhir yang boleh memiliki batas atas tanpa batas.';
            }
            if ($lower->isLessThan($expectedLower)) {
                return 'Terdapat rentang tarif yang tumpang tindih.';
            }
            if ($lower->isGreaterThan($expectedLower)) {
                return 'Terdapat celah antar lapisan. Batas bawah harus sama dengan batas atas lapisan sebelumnya.';
            }

            $upper = $rate->batas_atas === null ? null : BigDecimal::of($rate->batas_atas);
            if ($upper !== null && $upper->isLessThanOrEqualTo($lower)) {
                return 'Batas atas setiap lapisan yang memiliki batas harus lebih besar dari batas bawahnya.';
            }

            $expectedLower = $upper;
        }

        return $expectedLower === null ? null : 'Lapisan terakhir harus memiliki batas atas tanpa batas.';
    }

    private function saved(string $tab, ?string $kategori = null): RedirectResponse
    {
        return redirect()->route('parameter-pajak.index', array_filter(['tab' => $tab, 'kategori_ter' => $kategori]))
            ->with('success', 'Perubahan parameter pajak tersimpan.');
    }
}
