<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Services\Pph21CalculationService;
use Illuminate\Database\Seeder;

class PenghasilanSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = 2026;

        $gajiPokokByJabatan = [
            'Branch Manager' => 18500000,
            'Branch Operations & Service Manager' => 13500000,
            'Relationship Manager Dana' => 9500000,
            'Account Officer Pembiayaan' => 8200000,
            'Customer Service' => 6200000,
            'Teller' => 5600000,
            'Back Office & Administrasi' => 5400000,
        ];

        $karyawanList = Karyawan::with('jabatan')->orderBy('id_karyawan')->get();
        $service = app(Pph21CalculationService::class);

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            foreach ($karyawanList as $index => $karyawan) {
                $namaJabatan = $karyawan->jabatan->nama_jabatan;
                $gajiPokok = $gajiPokokByJabatan[$namaJabatan] ?? 5500000;
                $tunjanganJabatan = (float) $karyawan->jabatan->tunjangan_jabatan;

                // Simulasi variasi THR pada bulan Maret (bulan 3) hanya untuk jabatan yang memiliki tunjangan,
                // sementara jabatan tanpa tunjangan tetap Rp0 agar konsisten menguji kasus tanpa tunjangan.
                $tunjangan = $tunjanganJabatan;
                if ($bulan === 3 && $tunjanganJabatan > 0) {
                    $tunjangan += $gajiPokok * 0.5;
                }

                $iuranPensiun = round($gajiPokok * 0.02, 0);
                $bruto = $gajiPokok + $tunjangan;

                $penghasilan = Penghasilan::updateOrCreate(
                    [
                        'id_karyawan' => $karyawan->id_karyawan,
                        'masa_pajak' => $bulan,
                        'tahun_pajak' => $tahun,
                    ],
                    [
                        'gaji_pokok' => $gajiPokok,
                        'tunjangan' => $tunjangan,
                        'iuran_pensiun' => $iuranPensiun,
                        'penghasilan_bruto' => $bruto,
                    ]
                );

                $service->calculateForPenghasilan($penghasilan);
            }
        }
    }
}
