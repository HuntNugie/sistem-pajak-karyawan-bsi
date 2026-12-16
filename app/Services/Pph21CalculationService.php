<?php

namespace App\Services;

use App\Models\PengaturanPajak;
use App\Models\Penghasilan;
use App\Models\Pph21;
use App\Models\TarifPasal17;
use App\Models\TarifTer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Pph21CalculationService
{
    /**
     * Hitung dan simpan PPh Pasal 21 untuk satu record penghasilan.
     * Menggunakan DB transaction dan updateOrCreate agar idempoten (tidak menghitung dua kali).
     */
    public function calculateForPenghasilan(Penghasilan $penghasilan): Pph21
    {
        return DB::transaction(function () use ($penghasilan): Pph21 {
            $penghasilan->loadMissing(['karyawan.ptkp', 'karyawan.jabatan']);
            $karyawan = $penghasilan->karyawan;

            if (! $karyawan || ! $karyawan->ptkp) {
                throw new RuntimeException('Data PTKP karyawan tidak ditemukan.');
            }

            $masaPajak = (int) $penghasilan->masa_pajak;
            $tahunPajak = (int) $penghasilan->tahun_pajak;

            // Pastikan penghasilan bruto konsisten dengan gaji pokok + tunjangan
            $brutoBulan = (float) $penghasilan->gaji_pokok + (float) $penghasilan->tunjangan;
            if ((float) $penghasilan->penghasilan_bruto !== $brutoBulan) {
                $penghasilan->update(['penghasilan_bruto' => $brutoBulan]);
            }

            if ($karyawan->isMasaTerakhir($masaPajak, $tahunPajak)) {
                return $this->calculateMasaTerakhir($penghasilan);
            }

            return $this->calculateTerBulanan($penghasilan);
        });
    }

    /**
     * Hitung PPh Pasal 21 untuk seluruh karyawan pada periode (bulan & tahun) tertentu.
     *
     * @return Collection<int, Pph21>
     */
    public function calculateForPeriod(int $masaPajak, int $tahunPajak): Collection
    {
        $penghasilanList = Penghasilan::query()
            ->with(['karyawan.ptkp', 'karyawan.jabatan'])
            ->where('masa_pajak', $masaPajak)
            ->where('tahun_pajak', $tahunPajak)
            ->orderBy('id_karyawan')
            ->get();

        $results = collect();
        foreach ($penghasilanList as $penghasilan) {
            $results->push($this->calculateForPenghasilan($penghasilan));
        }

        return $results;
    }

    /**
     * Mekanisme A: Masa Januari s.d. November menggunakan Tarif Efektif Bulanan (TER)
     * sesuai PP Nomor 58 Tahun 2023 dan PMK Nomor 168 Tahun 2023.
     */
    protected function calculateTerBulanan(Penghasilan $penghasilan): Pph21
    {
        $ptkp = $penghasilan->karyawan->ptkp;
        $kategoriTer = $ptkp->kategori_ter;
        $bruto = (float) $penghasilan->gaji_pokok + (float) $penghasilan->tunjangan;

        $tarifRow = TarifTer::findTarifForBruto($kategoriTer, $bruto);
        if (! $tarifRow) {
            throw new RuntimeException(
                "Tarif TER kategori {$kategoriTer} untuk bruto Rp" . number_format($bruto, 0, ',', '.') . ' belum dikonfigurasi.'
            );
        }

        $tarifPersen = (float) $tarifRow->tarif;
        $pphTerutang = floor($bruto * ($tarifPersen / 100));

        $rincian = [
            'metode' => 'Tarif Efektif Rata-rata (TER) Bulanan - PP 58/2023 & PMK 168/2023',
            'kategori_ter' => $kategoriTer,
            'status_ptkp' => $ptkp->status_ptkp,
            'gaji_pokok' => (float) $penghasilan->gaji_pokok,
            'tunjangan' => (float) $penghasilan->tunjangan,
            'penghasilan_bruto_bulanan' => $bruto,
            'lapisan_ter' => [
                'batas_bawah' => (float) $tarifRow->batas_bawah,
                'batas_atas' => $tarifRow->batas_atas !== null ? (float) $tarifRow->batas_atas : null,
                'tarif_persen' => $tarifPersen,
            ],
            'rumus' => number_format($tarifPersen, 2, ',', '.') . '% x Rp' . number_format($bruto, 0, ',', '.'),
            'pph_terutang' => $pphTerutang,
        ];

        return Pph21::updateOrCreate(
            ['id_penghasilan' => $penghasilan->id_penghasilan],
            [
                'penghasilan_bruto' => $bruto,
                'biaya_jabatan' => 0,
                'iuran_pensiun' => (float) $penghasilan->iuran_pensiun,
                'penghasilan_neto' => $bruto,
                'ptkp_nilai' => (float) $ptkp->nilai_ptkp,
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
    protected function calculateMasaTerakhir(Penghasilan $penghasilan): Pph21
    {
        $karyawan = $penghasilan->karyawan;
        $ptkp = $karyawan->ptkp;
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
                    $pphBulan = $this->calculateTerBulanan($item);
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
        $jumlahBulan = max(1, min(12, $penghasilanSetahun->count()));

        // Biaya Jabatan: 5% dari penghasilan bruto, maks Rp500.000/bulan atau Rp6.000.000/tahun
        $configBiaya = PengaturanPajak::biayaJabatanConfig();
        $persentaseBiaya = (float) $configBiaya->persentase;
        $maksBulanan = (float) $configBiaya->maksimal_bulanan;
        $maksTahunan = (float) $configBiaya->maksimal_tahunan;

        $batasMaksBiaya = min($maksTahunan, $maksBulanan * $jumlahBulan);
        $biayaJabatan = min(round($brutoSetahun * ($persentaseBiaya / 100), 0), $batasMaksBiaya);

        $penghasilanNetoSetahun = max(0, $brutoSetahun - $biayaJabatan - $iuranPensiunSetahun);
        $ptkpNilai = (float) $ptkp->nilai_ptkp;

        // PKP dibulatkan ke bawah sampai ribuan rupiah penuh
        $pkpRaw = max(0, $penghasilanNetoSetahun - $ptkpNilai);
        $pkp = floor($pkpRaw / 1000) * 1000;

        // Hitung PPh Terutang Setahun menggunakan Tarif Progresif Pasal 17
        $tarifBrackets = TarifPasal17::query()->orderBy('batas_bawah')->get();
        if ($tarifBrackets->isEmpty()) {
            throw new RuntimeException('Tabel tarif Pasal 17 belum dikonfigurasi.');
        }

        $pphSetahun = 0.0;
        $lapisanPasal17 = [];

        foreach ($tarifBrackets as $bracket) {
            $bawah = (float) $bracket->batas_bawah;
            $atas = $bracket->batas_atas !== null ? (float) $bracket->batas_atas : null;
            $tarifPersen = (float) $bracket->tarif;

            if ($pkp <= $bawah) {
                break;
            }

            $upperBound = $atas !== null ? min($pkp, $atas) : $pkp;
            $dasarPengenaan = max(0, $upperBound - $bawah);

            if ($dasarPengenaan > 0) {
                $pajakLapisan = round($dasarPengenaan * ($tarifPersen / 100), 0);
                $pphSetahun += $pajakLapisan;

                $lapisanPasal17[] = [
                    'batas_bawah' => $bawah,
                    'batas_atas' => $atas,
                    'tarif_persen' => $tarifPersen,
                    'pkp_lapisan' => $dasarPengenaan,
                    'pph_lapisan' => $pajakLapisan,
                ];
            }
        }

        $pphSetahun = round($pphSetahun, 0);
        $pphMasaTerakhir = $pphSetahun - $pphSebelumnya;

        $brutoBulanIni = (float) $penghasilan->gaji_pokok + (float) $penghasilan->tunjangan;

        $rincian = [
            'metode' => 'Perhitungan Ulang Tahunan Pasal 17 UU PPh (Masa Pajak Terakhir - PMK 168/2023)',
            'alasan_masa_terakhir' => $masaTerakhir === 12
                ? 'Masa Pajak Desember'
                : 'Bulan Berhenti Bekerja (' . Penghasilan::namaBulan($masaTerakhir) . ')',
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
            'status_ptkp' => $ptkp->status_ptkp,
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
