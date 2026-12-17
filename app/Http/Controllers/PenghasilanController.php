<?php

namespace App\Http\Controllers;

use App\Http\Requests\KaryawanRequest;
use App\Http\Requests\PenghasilanRequest;
use App\Models\Karyawan;
use App\Models\PengaturanPajak;
use App\Models\Penghasilan;
use App\Models\Pph21;
use App\Models\TarifPasal17;
use App\Models\TarifTer;
use App\StatusPtkp;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenghasilanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
            'id_karyawan' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:terhitung,koreksi'],
        ]);
        $search = $filters['q'] ?? '';
        $bulan = $filters['bulan'] ?? '';
        $tahun = (int) ($filters['tahun'] ?? Penghasilan::max('tahun_pajak') ?? now()->year);
        $idKaryawan = $filters['id_karyawan'] ?? '';
        $status = $filters['status'] ?? '';

        $penghasilanList = Penghasilan::query()
            ->with(['karyawan', 'pph21'])
            ->when($status === 'terhitung', fn ($q) => $q->whereHas('pph21'))
            ->when($status === 'koreksi', fn ($q) => $q->whereDoesntHave('pph21'))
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

        $karyawanOptions = Karyawan::orderBy('nama')->get(['id_karyawan', 'nama']);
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
            'idKaryawan',
            'status'
        ));
    }

    public function create(): View
    {
        $karyawanOptions = Karyawan::with(['jabatan', 'ptkp'])->orderBy('nama')->get();

        return view('penghasilan.create', compact('karyawanOptions'));
    }

    public function store(PenghasilanRequest $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function preview(PenghasilanRequest $request): JsonResponse
    {
        $data = $request->safe()->except('id_penghasilan');
        $original = $request->previewRecord();

        return DB::transaction(function () use ($data, $original): JsonResponse {
            $original = $original === null ? null : Penghasilan::findOrFail($original->getKey());
            $employee = Karyawan::with(['jabatan', 'ptkp'])->findOrFail($data['id_karyawan']);
            $income = new Penghasilan($data);
            $income->penghasilan_bruto = $income->grossFromComponents();
            $income->setRelation('karyawan', $employee);
            if ($original !== null) {
                $income->setAttribute($income->getKeyName(), $original->getKey());
            }
            $sameYear = $original !== null && $original->id_karyawan === $employee->getKey()
                && $original->tahun_pajak === $income->tahun_pajak;
            $income->setRelation('pph21', $sameYear ? $original->pph21 : null);

            try {
                $parameters = $this->parametersForYear($employee, $income->tahun_pajak);
                $calculation = $this->computeCalculation($income, $parameters);
            } catch (DomainException $exception) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            $result = $calculation['result'];

            return response()->json([
                'status_ptkp' => $parameters['status_ptkp'],
                'kategori_ter' => $parameters['kategori_ter'],
                'metode_perhitungan' => $result['jenis_perhitungan'],
                'penghasilan_bruto' => $income->penghasilan_bruto,
                'pph_terutang' => $result['pph_terutang'],
                'penghasilan_bersih' => $income->netAfterTax($result['pph_terutang']),
                'warnings' => $calculation['warnings'],
            ])->header('Cache-Control', 'no-store');
        });
    }

    public function edit(Penghasilan $penghasilan): View
    {
        $penghasilan->load(['karyawan.jabatan', 'karyawan.ptkp', 'pph21']);
        $karyawanOptions = Karyawan::with(['jabatan', 'ptkp'])->orderBy('nama')->get();

        return view('penghasilan.edit', compact('penghasilan', 'karyawanOptions'));
    }

    public function update(PenghasilanRequest $request, Penghasilan $penghasilan): RedirectResponse
    {
        return $this->save($request, $penghasilan);
    }

    public function destroy(Penghasilan $penghasilan): RedirectResponse
    {
        try {
            $this->deletePenghasilan($penghasilan);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('penghasilan.index')->with('success', 'Penghasilan dihapus dan hasil pajak terkait diperbarui.');
    }

    public function updateKaryawan(KaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $data = $request->safe()->except(['status_perkawinan', 'jumlah_tanggungan']);

        try {
            DB::transaction(function () use ($karyawan, $data): void {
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
                    $this->employmentChanged($karyawan, $oldYear, $oldMonth);
                }
            }, 3);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function calculateSingle(Penghasilan $penghasilan): RedirectResponse
    {
        try {
            $pph = $this->calculateForPenghasilan($penghasilan);

            return back()->with(
                'success',
                "PPh 21 {$penghasilan->karyawan->nama} ({$penghasilan->nama_masa_pajak} {$penghasilan->tahun_pajak}) berhasil dihitung: Rp".number_format((float) $pph->pph_terutang, 0, ',', '.')
            );
        } catch (DomainException $e) {
            return back()->with('error', 'Gagal menghitung PPh 21: '.$e->getMessage());
        }
    }

    public function calculatePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
        ]);

        try {
            $results = $this->calculateForPeriod((int) $validated['bulan'], (int) $validated['tahun']);

            if ($results->isEmpty()) {
                return back()->with('error', 'Tidak ditemukan data penghasilan pada periode yang dipilih.');
            }

            $namaBulan = Penghasilan::namaBulan((int) $validated['bulan']);

            return redirect()
                ->route('penghasilan.index', ['bulan' => $validated['bulan'], 'tahun' => $validated['tahun']])
                ->with('success', "Berhasil menghitung PPh Pasal 21 untuk {$results->count()} karyawan periode {$namaBulan} {$validated['tahun']}.");
        } catch (DomainException $e) {
            return back()->with('error', 'Terjadi kesalahan saat menghitung pajak periode: '.$e->getMessage());
        }
    }

    private function save(PenghasilanRequest $request, ?Penghasilan $penghasilan = null): RedirectResponse
    {
        try {
            $record = $this->savePenghasilan($request->validated(), $penghasilan);
        } catch (UniqueConstraintViolationException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062
                || ! preg_match("/for key ['`][^'`]*\\buq_penghasilan_karyawan_periode['`]/", $exception->errorInfo[2] ?? '')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['id_karyawan' => 'Penghasilan untuk karyawan dan periode tersebut sudah ada.']);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('penghasilan.index', ['bulan' => $record->masa_pajak, 'tahun' => $record->tahun_pajak])
            ->with('success', 'Penghasilan, PPh 21, dan gaji bersih berhasil disimpan.');
    }

    private function savePenghasilan(array $data, ?Penghasilan $penghasilan = null): Penghasilan
    {
        return DB::transaction(function () use ($data, $penghasilan): Penghasilan {
            $oldOwner = $penghasilan?->id_karyawan;
            $newOwner = (int) $data['id_karyawan'];
            $karyawan = Karyawan::whereKey(array_unique(array_filter([$oldOwner, $newOwner])))
                ->orderBy('id_karyawan')->lockForUpdate()->get()->keyBy('id_karyawan');
            $target = $karyawan->get($newOwner);
            if (! $target || ! $target->canReceiveIncome((int) $data['masa_pajak'], (int) $data['tahun_pajak'])) {
                throw ValidationException::withMessages(['masa_pajak' => 'Penghasilan tidak dapat dicatat setelah periode berhenti bekerja.']);
            }

            $penghasilan = $penghasilan ? Penghasilan::lockForUpdate()->findOrFail($penghasilan->getKey()) : new Penghasilan;
            if ($penghasilan->exists && $oldOwner !== $penghasilan->id_karyawan) {
                throw ValidationException::withMessages(['id_karyawan' => 'Data sudah berubah. Muat ulang halaman sebelum menyimpan.']);
            }
            $oldYear = $penghasilan->tahun_pajak;
            $oldMonth = $penghasilan->masa_pajak;

            if ($target->penghasilan()->where('tahun_pajak', $data['tahun_pajak'])
                ->where('masa_pajak', $data['masa_pajak'])
                ->when($penghasilan->exists, fn ($query) => $query->whereKeyNot($penghasilan->getKey()))
                ->exists()) {
                throw ValidationException::withMessages(['id_karyawan' => 'Penghasilan untuk karyawan dan periode tersebut sudah ada.']);
            }

            $sameYear = $oldOwner === $newOwner && $oldYear === (int) $data['tahun_pajak'];
            $parameters = $this->parametersForYear($target, (int) $data['tahun_pajak']);
            $source = $oldOwner === null ? null : $karyawan->get($oldOwner);
            $sourceParameters = null;
            if ($source !== null && ! $sameYear) {
                $sourceParameters = $this->frozenParameters($this->yearResults($source, $oldYear));
                $penghasilan->pph21()->delete();
            }
            $penghasilan->fill($data);
            $penghasilan->penghasilan_bruto = $penghasilan->grossFromComponents();
            $penghasilan->save();
            $penghasilan->refresh()->setRelation('karyawan', $target);
            $this->calculateRecord($penghasilan, $parameters);
            $affectedMonth = $sameYear ? min($oldMonth, $penghasilan->masa_pajak) : $penghasilan->masa_pajak;
            $this->refreshLaterFinal($target, $penghasilan->tahun_pajak, $affectedMonth, $parameters, $penghasilan->getKey());

            if ($source !== null && ! $sameYear) {
                $this->refreshLaterFinal($source, $oldYear, $oldMonth, $sourceParameters);
                $this->retainYearSnapshot($source, $oldYear, $sourceParameters);
            }

            return $penghasilan;
        }, 3);
    }

    private function deletePenghasilan(Penghasilan $penghasilan): void
    {
        DB::transaction(function () use ($penghasilan): void {
            $owner = Karyawan::lockForUpdate()->findOrFail($penghasilan->id_karyawan);
            $record = $owner->penghasilan()->lockForUpdate()->findOrFail($penghasilan->getKey());
            $parameters = $this->frozenParameters($this->yearResults($owner, $record->tahun_pajak));
            $record->delete();
            $this->refreshLaterFinal($owner, $record->tahun_pajak, $record->masa_pajak, $parameters);
            $this->retainYearSnapshot($owner, $record->tahun_pajak, $parameters);
        }, 3);
    }

    private function employmentChanged(Karyawan $karyawan, ?int $oldYear, ?int $oldMonth): void
    {
        $years = array_unique(array_filter([$oldYear, $karyawan->tahun_berhenti]));
        foreach ($years as $year) {
            $months = array_filter([12, $year === $oldYear ? $oldMonth : null, $year === $karyawan->tahun_berhenti ? $karyawan->bulan_berhenti : null]);
            $records = $karyawan->penghasilan()->where('tahun_pajak', $year)->whereIn('masa_pajak', $months)->orderBy('masa_pajak')->get();
            foreach ($records as $record) {
                $this->calculateRecord($record->setRelation('karyawan', $karyawan));
            }
        }
    }

    // Kalkulasi tanpa HTTP, digunakan oleh action controller dan seeder demonstrasi.
    public function calculateForPenghasilan(Penghasilan $penghasilan): Pph21
    {
        return DB::transaction(function () use ($penghasilan): Pph21 {
            $karyawan = Karyawan::lockForUpdate()->findOrFail($penghasilan->id_karyawan);
            $record = $karyawan->penghasilan()->lockForUpdate()->findOrFail($penghasilan->getKey());
            $parameters = $this->parametersForYear($karyawan, $record->tahun_pajak);
            $result = $this->calculateRecord($record->setRelation('karyawan', $karyawan), $parameters);
            $this->refreshLaterFinal($karyawan, $record->tahun_pajak, $record->masa_pajak, $parameters);

            return $result;
        }, 3);
    }

    /** @return Collection<int, Pph21> */
    private function calculateForPeriod(int $masaPajak, int $tahunPajak): Collection
    {
        $ownerIds = Penghasilan::where('masa_pajak', $masaPajak)->where('tahun_pajak', $tahunPajak)->pluck('id_karyawan');

        return DB::transaction(function () use ($ownerIds, $masaPajak, $tahunPajak): Collection {
            $employees = Karyawan::whereKey($ownerIds->all())->orderBy('id_karyawan')->lockForUpdate()->get()->keyBy('id_karyawan');
            $records = Penghasilan::whereIn('id_karyawan', $employees->keys())
                ->where('masa_pajak', $masaPajak)->where('tahun_pajak', $tahunPajak)
                ->orderBy('id_karyawan')->lockForUpdate()->get();

            return $records->map(function (Penghasilan $record) use ($employees): Pph21 {
                $employee = $employees->get($record->id_karyawan);
                $parameters = $this->parametersForYear($employee, $record->tahun_pajak);
                $result = $this->calculateRecord($record->setRelation('karyawan', $employee), $parameters);
                $this->refreshLaterFinal($employee, $record->tahun_pajak, $record->masa_pajak, $parameters);

                return $result;
            });
        }, 3);
    }

    private function refreshLaterFinal(Karyawan $karyawan, int $tahun, int $bulan, ?array $parameters = null, ?int $except = null): void
    {
        $finalMonth = $karyawan->status_kerja === 'berhenti' && $karyawan->tahun_berhenti === $tahun
            ? $karyawan->bulan_berhenti : 12;
        if ($finalMonth <= $bulan) {
            return;
        }
        $final = $karyawan->penghasilan()->where('tahun_pajak', $tahun)->where('masa_pajak', $finalMonth)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))->first();
        if ($final) {
            $this->calculateRecord($final->setRelation('karyawan', $karyawan), $parameters);
        }
    }

    private function calculateRecord(Penghasilan $income, ?array $parameters = null): Pph21
    {
        $income->penghasilan_bruto = $income->grossFromComponents();
        $parameters ??= $this->parametersForYear($income->karyawan, $income->tahun_pajak);
        $calculation = $this->computeCalculation($income, $parameters);
        foreach ($calculation['prior'] as $item) {
            $this->persistCalculation($item['income'], $item['result']);
        }

        return $this->persistCalculation($income, $calculation['result']);
    }

    private function persistCalculation(Penghasilan $income, array $result): Pph21
    {
        if ($income->isDirty('penghasilan_bruto')) {
            $income->save();
        }

        return $income->pph21()->updateOrCreate([], $result + ['calculated_at' => now()]);
    }

    /** @return Collection<int, Pph21> */
    private function yearResults(Karyawan $employee, int $year): Collection
    {
        return $employee->pph21()->where('penghasilan.tahun_pajak', $year)
            ->orderBy('penghasilan.masa_pajak')->get();
    }

    /** @param Collection<int, Pph21> $results */
    private function frozenParameters(Collection $results): ?array
    {
        foreach ($results as $result) {
            if (isset($result->rincian_perhitungan['parameter_tahun'])) {
                return $result->rincian_perhitungan['parameter_tahun'];
            }
        }

        return null;
    }

    private function retainYearSnapshot(Karyawan $employee, int $year, ?array $parameters): void
    {
        if ($parameters === null) {
            return;
        }

        $remaining = $this->yearResults($employee, $year);
        $first = $remaining->first();
        if ($first !== null && $this->frozenParameters($remaining) === null) {
            $details = $first->rincian_perhitungan ?? [];
            $first->update(['rincian_perhitungan' => array_replace($details, ['parameter_tahun' => $parameters])]);
        }
    }

    private function parametersForYear(Karyawan $employee, int $year): array
    {
        $results = $this->yearResults($employee, $year);
        $frozen = $this->frozenParameters($results);
        if ($frozen !== null) {
            return $frozen;
        }

        $first = $results->first();
        $code = $first?->rincian_perhitungan['status_ptkp'] ?? $employee->status_ptkp;
        $category = StatusPtkp::tryFrom($code)?->kategoriTer() ?? $employee->ptkp?->kategori_ter;
        if ($category === null || $employee->ptkp === null) {
            throw new DomainException('Data PTKP karyawan tidak ditemukan.');
        }

        return [
            'status_ptkp' => $code,
            'kategori_ter' => $category,
            'nilai_ptkp' => $first?->ptkp_nilai ?? $employee->ptkp->nilai_ptkp,
            'ter' => TarifTer::where('kategori_ter', $category)->orderBy('batas_bawah')->get(['batas_bawah', 'batas_atas', 'tarif'])->toArray(),
            'pasal17' => TarifPasal17::orderBy('batas_bawah')->get(['batas_bawah', 'batas_atas', 'tarif'])->toArray(),
            'biaya_jabatan' => PengaturanPajak::biayaJabatanConfig()->only(['persentase', 'maksimal_bulanan', 'maksimal_tahunan']),
        ];
    }

    private function ensureCompleteSchedule(array $rates, string $label): void
    {
        $next = BigDecimal::of(0);
        foreach ($rates as $rate) {
            $lower = BigDecimal::of((string) $rate['batas_bawah']);
            $upper = $rate['batas_atas'] === null ? null : BigDecimal::of((string) $rate['batas_atas']);
            $percentage = BigDecimal::of((string) $rate['tarif']);
            if ($next === null || ! $next->isEqualTo($lower)
                || ($upper !== null && $upper->isLessThanOrEqualTo($lower))
                || $percentage->isLessThan(0) || $percentage->isGreaterThan(100)) {
                throw new DomainException("Rentang tarif {$label} belum berurutan dan lengkap.");
            }
            $next = $upper;
        }

        if ($next !== null) {
            throw new DomainException("Tarif {$label} belum memiliki lapisan terakhir tanpa batas atas.");
        }
    }

    /** @return array{result: array, prior: list<array{income: Penghasilan, result: array}>, warnings: list<string>} */
    private function computeCalculation(Penghasilan $income, array $parameters): array
    {
        $employee = $income->karyawan;
        if (! $employee->canReceiveIncome($income->masa_pajak, $income->tahun_pajak)) {
            throw new DomainException('Periode penghasilan melewati periode berhenti bekerja.');
        }
        $this->ensureCompleteSchedule($parameters['ter'], 'TER kategori '.$parameters['kategori_ter']);
        $this->ensureCompleteSchedule($parameters['pasal17'], 'Pasal 17');

        if ($employee->isMasaTerakhir($income->masa_pajak, $income->tahun_pajak)) {
            return $this->calculateMasaTerakhir($income, $parameters);
        }

        return ['result' => $this->calculateTerBulanan($income, $parameters), 'prior' => [], 'warnings' => []];
    }

    private function calculationIdentity(Penghasilan $income, array $parameters): array
    {
        $previous = $income->pph21?->rincian_perhitungan ?? [];

        return [
            'status_ptkp' => $parameters['status_ptkp'],
            'kategori_ter' => $parameters['kategori_ter'],
            'parameter_tahun' => $parameters,
            'nama_karyawan' => $previous['nama_karyawan'] ?? $income->karyawan->nama,
            'nip' => $previous['nip'] ?? $income->karyawan->nip,
            'nama_jabatan' => $previous['nama_jabatan'] ?? $income->karyawan->jabatan->nama_jabatan,
        ];
    }

    private function calculateTerBulanan(Penghasilan $income, array $parameters): array
    {
        $gross = BigDecimal::of($income->penghasilan_bruto);
        $rate = collect($parameters['ter'])->first(fn (array $row): bool => (BigDecimal::of((string) $row['batas_bawah'])->isZero() || $gross->isGreaterThan((string) $row['batas_bawah']))
            && ($row['batas_atas'] === null || $gross->isLessThanOrEqualTo((string) $row['batas_atas'])));
        if ($rate === null) {
            throw new DomainException('Lapisan tarif TER untuk penghasilan bruto ini belum dikonfigurasi.');
        }

        $percentage = (string) $rate['tarif'];
        $tax = (string) $gross->multipliedBy($percentage)->dividedBy(100, 0, RoundingMode::Floor);
        $details = $this->calculationIdentity($income, $parameters) + [
            'metode' => 'Tarif Efektif Rata-rata (TER) Bulanan - PP 58/2023 & PMK 168/2023',
            'gaji_pokok' => $income->gaji_pokok,
            'tunjangan' => $income->tunjangan,
            'penghasilan_bruto_bulanan' => (string) $gross,
            'lapisan_ter' => [
                'batas_bawah' => $rate['batas_bawah'],
                'batas_atas' => $rate['batas_atas'],
                'tarif_persen' => $percentage,
            ],
            'rumus' => number_format((float) $percentage, 2, ',', '.').'% x Rp'.number_format($gross->toFloat(), 2, ',', '.'),
            'pph_terutang' => $tax,
        ];

        return [
            'penghasilan_bruto' => (string) $gross,
            'biaya_jabatan' => 0,
            'iuran_pensiun' => $income->iuran_pensiun,
            'penghasilan_neto' => (string) $gross,
            'ptkp_nilai' => (string) $parameters['nilai_ptkp'],
            'pkp' => 0,
            'jenis_perhitungan' => 'TER',
            'tarif_ter' => $percentage,
            'pph_setahun' => null,
            'pph_jan_nov' => null,
            'pph_terutang' => $tax,
            'rincian_perhitungan' => $details,
        ];
    }

    /** @return array{result: array, prior: list<array{income: Penghasilan, result: array}>, warnings: list<string>} */
    private function calculateMasaTerakhir(Penghasilan $income, array $parameters): array
    {
        $employee = $income->karyawan;
        $month = $income->masa_pajak;
        $earlier = $employee->penghasilan()->with('pph21')
            ->where('tahun_pajak', $income->tahun_pajak)->where('masa_pajak', '<', $month)
            ->when($income->getKey() !== null, fn ($query) => $query->whereKeyNot($income->getKey()))
            ->orderBy('masa_pajak')->get();

        $gross = BigDecimal::of($income->penghasilan_bruto);
        $pension = BigDecimal::of($income->iuran_pensiun);
        $priorTax = BigDecimal::of(0);
        $history = [];
        $prior = [];
        foreach ($earlier as $record) {
            $monthlyGross = $record->grossFromComponents();
            $gross = $gross->plus($monthlyGross);
            $pension = $pension->plus($record->iuran_pensiun);
            $tax = $record->pph21;
            if ($tax?->jenis_perhitungan === 'TER') {
                $withheld = $tax->pph_terutang;
                $rate = $tax->tarif_ter;
            } else {
                $record->penghasilan_bruto = $monthlyGross;
                $computed = $this->calculateTerBulanan($record->setRelation('karyawan', $employee), $parameters);
                $withheld = $computed['pph_terutang'];
                $rate = $computed['tarif_ter'];
                $prior[] = ['income' => $record, 'result' => $computed];
            }

            $priorTax = $priorTax->plus($withheld);
            $history[] = [
                'masa_pajak' => $record->masa_pajak,
                'nama_bulan' => $record->nama_masa_pajak,
                'bruto' => $monthlyGross,
                'tarif_ter' => $rate,
                'pph_terutang' => $withheld,
            ];
        }

        if (BigDecimal::max($gross, $pension, $priorTax->abs())->isGreaterThan(Penghasilan::MAX_NOMINAL)) {
            throw new DomainException('Akumulasi penghasilan, iuran, atau pajak melebihi batas nominal yang dapat disimpan.');
        }

        $monthsRecorded = $earlier->count() + 1;
        $job = $parameters['biaya_jabatan'];
        $jobCap = BigDecimal::min((string) $job['maksimal_tahunan'], BigDecimal::of((string) $job['maksimal_bulanan'])->multipliedBy($monthsRecorded));
        $jobExpense = BigDecimal::min($jobCap, $gross->multipliedBy((string) $job['persentase'])->dividedBy(100, 0, RoundingMode::HalfUp));
        $taxableNet = BigDecimal::max(0, $gross->minus($jobExpense)->minus($pension));
        $ptkp = (string) $parameters['nilai_ptkp'];
        $rawPkp = BigDecimal::max(0, $taxableNet->minus($ptkp));
        $pkp = $rawPkp->dividedBy(1000, 0, RoundingMode::Floor)->multipliedBy(1000);
        [$annualTax, $brackets] = $this->progressiveTax($pkp, $parameters['pasal17']);
        $periodTax = $annualTax->minus($priorTax);
        if ($periodTax->abs()->isGreaterThan(Penghasilan::MAX_NOMINAL)) {
            throw new DomainException('PPh 21 masa terakhir melebihi batas nominal yang dapat disimpan.');
        }

        $warnings = [];
        if ($monthsRecorded < $month) {
            $warnings[] = 'Sebagian bulan sebelum masa terakhir belum memiliki transaksi. Hasil ini memakai penghasilan yang tercatat.';
        }
        if ($prior !== []) {
            $warnings[] = 'PPh 21 masa sebelumnya yang belum memiliki hasil TER ikut dihitung dari transaksi yang tersedia.';
        }

        return [
            'result' => [
                'penghasilan_bruto' => (string) $gross,
                'biaya_jabatan' => (string) $jobExpense,
                'iuran_pensiun' => (string) $pension,
                'penghasilan_neto' => (string) $taxableNet,
                'ptkp_nilai' => $ptkp,
                'pkp' => (string) $pkp,
                'jenis_perhitungan' => 'PASAL_17',
                'tarif_ter' => null,
                'pph_setahun' => (string) $annualTax,
                'pph_jan_nov' => (string) $priorTax,
                'pph_terutang' => (string) $periodTax,
                'rincian_perhitungan' => $this->calculationIdentity($income, $parameters) + [
                    'metode' => 'Tarif Progresif Pasal 17 UU PPh - Masa Pajak Terakhir',
                    'alasan_masa_terakhir' => $month === 12 ? 'Masa Pajak Desember' : 'Bulan Berhenti Bekerja ('.$income->nama_masa_pajak.')',
                    'jumlah_bulan_penghasilan' => $monthsRecorded,
                    'bruto_bulan_ini' => $income->penghasilan_bruto,
                    'penghasilan_bruto_setahun' => (string) $gross,
                    'biaya_jabatan' => [
                        'persentase' => $job['persentase'],
                        'batas_maks_dihitung' => (string) $jobCap,
                        'nilai' => (string) $jobExpense,
                    ],
                    'iuran_pensiun_setahun' => (string) $pension,
                    'penghasilan_neto_setahun' => (string) $taxableNet,
                    'nilai_ptkp' => $ptkp,
                    'pkp_sebelum_pembulatan' => (string) $rawPkp,
                    'pkp_dibulatkan' => (string) $pkp,
                    'lapisan_pasal17' => $brackets,
                    'pph_terutang_setahun' => (string) $annualTax,
                    'total_pph_masa_sebelumnya' => (string) $priorTax,
                    'riwayat_masa_sebelumnya' => $history,
                    'pph_masa_terakhir' => (string) $periodTax,
                    'peringatan' => $warnings,
                ],
            ],
            'prior' => $prior,
            'warnings' => $warnings,
        ];
    }

    /** @return array{BigDecimal, list<array>} */
    private function progressiveTax(BigDecimal $pkp, array $rates): array
    {
        $total = BigDecimal::of(0);
        $brackets = [];
        foreach ($rates as $rate) {
            $lower = (string) $rate['batas_bawah'];
            if ($pkp->isLessThanOrEqualTo($lower)) {
                break;
            }

            $upper = $rate['batas_atas'] === null ? $pkp : BigDecimal::min($pkp, (string) $rate['batas_atas']);
            $taxable = $upper->minus($lower);
            $tax = $taxable->multipliedBy((string) $rate['tarif'])->dividedBy(100, 0, RoundingMode::HalfUp);
            $total = $total->plus($tax);
            $brackets[] = [
                'batas_bawah' => $rate['batas_bawah'],
                'batas_atas' => $rate['batas_atas'],
                'tarif_persen' => $rate['tarif'],
                'pkp_lapisan' => (string) $taxable,
                'pph_lapisan' => (string) $tax,
            ];
        }

        return [$total, $brackets];
    }
}
