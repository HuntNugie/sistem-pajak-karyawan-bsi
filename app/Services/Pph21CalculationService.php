<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\PengaturanPajak;
use App\Models\Penghasilan;
use App\Models\Pph21;
use App\Models\TarifPasal17;
use App\Models\TarifTer;
use App\StatusPtkp;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Pph21CalculationService
{
    public function savePenghasilan(array $data, ?Penghasilan $penghasilan = null): Penghasilan
    {
        return DB::transaction(function () use ($data, $penghasilan) {
            $oldOwner = $penghasilan?->id_karyawan;
            $newOwner = (int) $data['id_karyawan'];
            $karyawan = Karyawan::whereKey(array_unique(array_filter([$oldOwner, $newOwner])))
                ->orderBy('id_karyawan')->lockForUpdate()->get()->keyBy('id_karyawan');
            $target = $karyawan->get($newOwner);
            if (! $target || ! $target->canReceiveIncome((int) $data['masa_pajak'], (int) $data['tahun_pajak'])) {
                throw ValidationException::withMessages(['masa_pajak' => 'Penghasilan tidak dapat dicatat setelah periode berhenti bekerja.']);
            }

            $penghasilan = $penghasilan ? Penghasilan::findOrFail($penghasilan->getKey()) : new Penghasilan;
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

            if ($oldOwner !== null && ($oldOwner !== $newOwner || $oldYear !== (int) $data['tahun_pajak'])) {
                $penghasilan->pph21()->delete();
            }
            $penghasilan->fill($data + ['penghasilan_bruto' => round((float) $data['gaji_pokok'] + (float) $data['tunjangan'], 2)])->save();
            $penghasilan->refresh()->setRelation('karyawan', $target);
            $this->calculateRecord($penghasilan);
            $sameYear = $oldOwner === $newOwner && $oldYear === $penghasilan->tahun_pajak;
            $affectedMonth = $sameYear ? min($oldMonth, $penghasilan->masa_pajak) : $penghasilan->masa_pajak;
            $this->refreshLaterFinal($target, $penghasilan->tahun_pajak, $affectedMonth, $penghasilan->getKey());

            if ($oldOwner !== null && ! $sameYear) {
                $this->refreshLaterFinal($karyawan->get($oldOwner), $oldYear, $oldMonth);
            }

            return $penghasilan;
        }, 3);
    }

    public function deletePenghasilan(Penghasilan $penghasilan): void
    {
        DB::transaction(function () use ($penghasilan) {
            $owner = Karyawan::lockForUpdate()->findOrFail($penghasilan->id_karyawan);
            $record = $owner->penghasilan()->findOrFail($penghasilan->getKey());
            $record->delete();
            $this->refreshLaterFinal($owner, $record->tahun_pajak, $record->masa_pajak);
        }, 3);
    }

    public function employmentChanged(Karyawan $karyawan, ?int $oldYear, ?int $oldMonth): void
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

    public function calculateForPenghasilan(Penghasilan $penghasilan): Pph21
    {
        return DB::transaction(function () use ($penghasilan) {
            $karyawan = Karyawan::lockForUpdate()->findOrFail($penghasilan->id_karyawan);
            $record = $karyawan->penghasilan()->findOrFail($penghasilan->getKey());
            $result = $this->calculateRecord($record->setRelation('karyawan', $karyawan));
            $this->refreshLaterFinal($karyawan, $record->tahun_pajak, $record->masa_pajak);

            return $result;
        }, 3);
    }

    /** @return Collection<int, Pph21> */
    public function calculateForPeriod(int $masaPajak, int $tahunPajak): Collection
    {
        return DB::transaction(fn () => Penghasilan::where('masa_pajak', $masaPajak)->where('tahun_pajak', $tahunPajak)
            ->orderBy('id_karyawan')->get()->map(fn (Penghasilan $record) => $this->calculateForPenghasilan($record)));
    }

    private function refreshLaterFinal(Karyawan $karyawan, int $tahun, int $bulan, ?int $except = null): void
    {
        $finalMonth = $karyawan->status_kerja === 'berhenti' && $karyawan->tahun_berhenti === $tahun
            ? $karyawan->bulan_berhenti : 12;
        if ($finalMonth <= $bulan) {
            return;
        }
        $final = $karyawan->penghasilan()->where('tahun_pajak', $tahun)->where('masa_pajak', $finalMonth)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))->first();
        if ($final) {
            $this->calculateRecord($final->setRelation('karyawan', $karyawan));
        }
    }

    private function calculateRecord(Penghasilan $penghasilan): Pph21
    {
        $karyawan = $penghasilan->karyawan;
        if (! $karyawan->canReceiveIncome($penghasilan->masa_pajak, $penghasilan->tahun_pajak)) {
            throw new DomainException('Periode penghasilan melewati periode berhenti bekerja.');
        }
        $bruto = round((float) $penghasilan->gaji_pokok + (float) $penghasilan->tunjangan, 2);
        if ((float) $penghasilan->penghasilan_bruto !== $bruto) {
            $penghasilan->update(['penghasilan_bruto' => $bruto]);
        }
        $parameters = $this->parametersForYear($karyawan, $penghasilan->tahun_pajak);

        return $karyawan->isMasaTerakhir($penghasilan->masa_pajak, $penghasilan->tahun_pajak)
            ? $this->calculateMasaTerakhir($penghasilan, $parameters)
            : $this->calculateTerBulanan($penghasilan, $parameters);
    }

    private function parametersForYear(Karyawan $karyawan, int $tahun): array
    {
        $results = $karyawan->pph21()->where('penghasilan.tahun_pajak', $tahun)
            ->orderBy('penghasilan.masa_pajak')->get();
        foreach ($results as $result) {
            if (isset($result->rincian_perhitungan['parameter_tahun'])) {
                return $result->rincian_perhitungan['parameter_tahun'];
            }
        }

        // Keep the recorded PTKP for legacy years before freezing the tariff configuration.
        $first = $results->first();
        $code = $first?->rincian_perhitungan['status_ptkp'] ?? $karyawan->status_ptkp;
        $kategori = StatusPtkp::tryFrom($code)?->kategoriTer() ?? $karyawan->ptkp?->kategori_ter;
        if ($kategori === null || $karyawan->ptkp === null) {
            throw new DomainException('Data PTKP karyawan tidak ditemukan.');
        }

        return [
            'status_ptkp' => $code,
            'kategori_ter' => $kategori,
            'nilai_ptkp' => (float) ($first?->ptkp_nilai ?? $karyawan->ptkp->nilai_ptkp),
            'ter' => $this->completeSchedule(TarifTer::where('kategori_ter', $kategori)->orderBy('batas_bawah')->get(['batas_bawah', 'batas_atas', 'tarif'])->toArray(), "TER kategori {$kategori}"),
            'pasal17' => $this->completeSchedule(TarifPasal17::orderBy('batas_bawah')->get(['batas_bawah', 'batas_atas', 'tarif'])->toArray(), 'Pasal 17'),
            'biaya_jabatan' => PengaturanPajak::biayaJabatanConfig()->only(['persentase', 'maksimal_bulanan', 'maksimal_tahunan']),
        ];
    }

    private function completeSchedule(array $rates, string $label): array
    {
        $next = 0.0;
        foreach ($rates as $rate) {
            if ($next === null || $next !== (float) $rate['batas_bawah']) {
                throw new DomainException("Rentang tarif {$label} belum berurutan dan lengkap.");
            }
            $next = $rate['batas_atas'] === null ? null : (float) $rate['batas_atas'];
        }
        if ($next !== null) {
            throw new DomainException("Tarif {$label} belum memiliki lapisan terakhir tanpa batas atas.");
        }

        return $rates;
    }

    /**
     * Mekanisme A: Masa Januari s.d. November menggunakan Tarif Efektif Bulanan (TER)
     * sesuai PP Nomor 58 Tahun 2023 dan PMK Nomor 168 Tahun 2023.
     */
    protected function calculateTerBulanan(Penghasilan $penghasilan, array $parameters): Pph21
    {
        $kategoriTer = $parameters['kategori_ter'];
        $bruto = (float) $penghasilan->penghasilan_bruto;
        $tarifRow = collect($parameters['ter'])->first(fn (array $row) => ((float) $row['batas_bawah'] === 0.0 || (float) $row['batas_bawah'] < $bruto)
            && ($row['batas_atas'] === null || (float) $row['batas_atas'] >= $bruto));
        if (! $tarifRow) {
            throw new DomainException("Tarif TER kategori {$kategoriTer} untuk bruto periode ini belum dikonfigurasi.");
        }

        $tarifPersen = (float) $tarifRow['tarif'];
        $pphTerutang = floor(round($bruto * ($tarifPersen / 100), 8));

        $rincian = [
            'metode' => 'Tarif Efektif Rata-rata (TER) Bulanan - PP 58/2023 & PMK 168/2023',
            'kategori_ter' => $kategoriTer,
            'status_ptkp' => $parameters['status_ptkp'],
            'parameter_tahun' => $parameters,
            'nama_jabatan' => $penghasilan->pph21?->rincian_perhitungan['nama_jabatan'] ?? $penghasilan->karyawan->jabatan->nama_jabatan,
            'gaji_pokok' => (float) $penghasilan->gaji_pokok,
            'tunjangan' => (float) $penghasilan->tunjangan,
            'penghasilan_bruto_bulanan' => $bruto,
            'lapisan_ter' => [
                'batas_bawah' => (float) $tarifRow['batas_bawah'],
                'batas_atas' => $tarifRow['batas_atas'] !== null ? (float) $tarifRow['batas_atas'] : null,
                'tarif_persen' => $tarifPersen,
            ],
            'rumus' => number_format($tarifPersen, 2, ',', '.').'% x Rp'.number_format($bruto, 0, ',', '.'),
            'pph_terutang' => $pphTerutang,
        ];

        return Pph21::updateOrCreate(
            ['id_penghasilan' => $penghasilan->id_penghasilan],
            [
                'penghasilan_bruto' => $bruto,
                'biaya_jabatan' => 0,
                'iuran_pensiun' => (float) $penghasilan->iuran_pensiun,
                'penghasilan_neto' => $bruto,
                'ptkp_nilai' => (float) $parameters['nilai_ptkp'],
                'pkp' => 0,
                'jenis_perhitungan' => 'TER',
                'tarif_ter' => $tarifPersen,
                'pph_setahun' => null,
                'pph_jan_nov' => null,
                'pph_terutang' => $pphTerutang,
                'rincian_perhitungan' => $rincian,
                'calculated_at' => now(),
            ]
        );
    }

    /**
     * Mekanisme B: Masa Pajak Terakhir (Desember atau bulan berhenti bekerja)
     * menggunakan Tarif Progresif Pasal 17 UU PPh sesuai PMK Nomor 168 Tahun 2023.
     */
    protected function calculateMasaTerakhir(Penghasilan $penghasilan, array $parameters): Pph21
    {
        $karyawan = $penghasilan->karyawan;
        $masaTerakhir = (int) $penghasilan->masa_pajak;
        $tahunPajak = (int) $penghasilan->tahun_pajak;

        // Ambil seluruh penghasilan aktual karyawan di tahun pajak tersebut hingga masa terakhir
        $penghasilanSetahun = Penghasilan::query()
            ->with('pph21')
            ->where('id_karyawan', $karyawan->id_karyawan)
            ->where('tahun_pajak', $tahunPajak)
            ->where('masa_pajak', '<=', $masaTerakhir)
            ->orderBy('masa_pajak')
            ->get();

        // Pastikan seluruh masa pajak sebelumnya (Jan..masaTerakhir-1) sudah memiliki hasil TER
        $pphSebelumnya = 0.0;
        $riwayatBulanSebelumnya = [];

        foreach ($penghasilanSetahun as $item) {
            if ((int) $item->masa_pajak < $masaTerakhir) {
                $pphBulan = $item->pph21;
                if (! $pphBulan || $pphBulan->jenis_perhitungan !== 'TER') {
                    $item->setRelation('karyawan', $karyawan);
                    $pphBulan = $this->calculateTerBulanan($item, $parameters);
                }

                $nilai = (float) $pphBulan->pph_terutang;
                $pphSebelumnya += $nilai;
                $riwayatBulanSebelumnya[] = [
                    'masa_pajak' => (int) $item->masa_pajak,
                    'nama_bulan' => Penghasilan::namaBulan((int) $item->masa_pajak),
                    'bruto' => (float) $item->penghasilan_bruto,
                    'tarif_ter' => (float) $pphBulan->tarif_ter,
                    'pph_terutang' => $nilai,
                ];
            }
        }

        $brutoSetahun = (float) $penghasilanSetahun->sum(function (Penghasilan $row) {
            return (float) $row->gaji_pokok + (float) $row->tunjangan;
        });

        $iuranPensiunSetahun = (float) $penghasilanSetahun->sum('iuran_pensiun');
        if (max($brutoSetahun, $iuranPensiunSetahun) > 9_999_999_999_999.99) {
            throw new DomainException('Akumulasi penghasilan atau iuran melebihi batas nominal yang dapat disimpan.');
        }

        $jumlahBulan = max(1, min(12, $penghasilanSetahun->count()));

        // Biaya Jabatan: 5% dari penghasilan bruto, maks Rp500.000/bulan atau Rp6.000.000/tahun
        $configBiaya = $parameters['biaya_jabatan'];
        $persentaseBiaya = (float) $configBiaya['persentase'];
        $maksBulanan = (float) $configBiaya['maksimal_bulanan'];
        $maksTahunan = (float) $configBiaya['maksimal_tahunan'];

        $batasMaksBiaya = min($maksTahunan, $maksBulanan * $jumlahBulan);
        $biayaJabatan = min(round($brutoSetahun * ($persentaseBiaya / 100), 0), $batasMaksBiaya);

        $penghasilanNetoSetahun = max(0, $brutoSetahun - $biayaJabatan - $iuranPensiunSetahun);
        $ptkpNilai = (float) $parameters['nilai_ptkp'];

        // PKP dibulatkan ke bawah sampai ribuan rupiah penuh
        $pkpRaw = max(0, $penghasilanNetoSetahun - $ptkpNilai);
        $pkp = floor($pkpRaw / 1000) * 1000;

        // Hitung PPh Terutang Setahun menggunakan Tarif Progresif Pasal 17
        $tarifBrackets = $parameters['pasal17'];
        if ($tarifBrackets === []) {
            throw new DomainException('Tabel tarif Pasal 17 belum dikonfigurasi.');
        }

        $pphSetahun = 0.0;
        $lapisanPasal17 = [];
        $totalPkpTerpakai = 0.0;

        foreach ($tarifBrackets as $bracket) {
            $bawah = (float) $bracket['batas_bawah'];
            $atas = $bracket['batas_atas'] !== null ? (float) $bracket['batas_atas'] : null;
            $tarifPersen = (float) $bracket['tarif'];

            if ($pkp <= $bawah) {
                break;
            }

            $upperBound = $atas !== null ? min($pkp, $atas) : $pkp;
            $dasarPengenaan = max(0, $upperBound - $bawah);

            if ($dasarPengenaan > 0) {
                $pajakLapisan = round($dasarPengenaan * ($tarifPersen / 100), 0);
                $pphSetahun += $pajakLapisan;
                $totalPkpTerpakai += $dasarPengenaan;

                $lapisanPasal17[] = [
                    'batas_bawah' => $bawah,
                    'batas_atas' => $atas,
                    'tarif_persen' => $tarifPersen,
                    'pkp_lapisan' => $dasarPengenaan,
                    'pph_lapisan' => $pajakLapisan,
                ];
            }
        }

        if ($totalPkpTerpakai !== (float) $pkp) {
            throw new DomainException('Tarif Pasal 17 belum mencakup seluruh PKP.');
        }

        $pphSetahun = round($pphSetahun, 0);
        $pphMasaTerakhir = $pphSetahun - $pphSebelumnya;

        $brutoBulanIni = (float) $penghasilan->gaji_pokok + (float) $penghasilan->tunjangan;

        $rincian = [
            'metode' => 'Perhitungan Ulang Tahunan Pasal 17 UU PPh (Masa Pajak Terakhir - PMK 168/2023)',
            'alasan_masa_terakhir' => $masaTerakhir === 12
                ? 'Masa Pajak Desember'
                : 'Bulan Berhenti Bekerja ('.Penghasilan::namaBulan($masaTerakhir).')',
            'jumlah_bulan_penghasilan' => $jumlahBulan,
            'bruto_bulan_ini' => $brutoBulanIni,
            'penghasilan_bruto_setahun' => $brutoSetahun,
            'biaya_jabatan' => [
                'persentase' => $persentaseBiaya,
                'batas_maks_dihitung' => $batasMaksBiaya,
                'nilai' => $biayaJabatan,
            ],
            'iuran_pensiun_setahun' => $iuranPensiunSetahun,
            'penghasilan_neto_setahun' => $penghasilanNetoSetahun,
            'status_ptkp' => $parameters['status_ptkp'],
            'parameter_tahun' => $parameters,
            'nama_jabatan' => $penghasilan->pph21?->rincian_perhitungan['nama_jabatan'] ?? $penghasilan->karyawan->jabatan->nama_jabatan,
            'nilai_ptkp' => $ptkpNilai,
            'pkp_sebelum_pembulatan' => $pkpRaw,
            'pkp_dibulatkan' => $pkp,
            'lapisan_pasal17' => $lapisanPasal17,
            'pph_terutang_setahun' => $pphSetahun,
            'total_pph_masa_sebelumnya' => $pphSebelumnya,
            'riwayat_masa_sebelumnya' => $riwayatBulanSebelumnya,
            'pph_masa_terakhir' => $pphMasaTerakhir,
        ];

        return Pph21::updateOrCreate(
            ['id_penghasilan' => $penghasilan->id_penghasilan],
            [
                'penghasilan_bruto' => $brutoSetahun,
                'biaya_jabatan' => $biayaJabatan,
                'iuran_pensiun' => $iuranPensiunSetahun,
                'penghasilan_neto' => $penghasilanNetoSetahun,
                'ptkp_nilai' => $ptkpNilai,
                'pkp' => $pkp,
                'jenis_perhitungan' => 'PASAL_17',
                'tarif_ter' => null,
                'pph_setahun' => $pphSetahun,
                'pph_jan_nov' => $pphSebelumnya,
                'pph_terutang' => $pphMasaTerakhir,
                'rincian_perhitungan' => $rincian,
                'calculated_at' => now(),
            ]
        );
    }
}
