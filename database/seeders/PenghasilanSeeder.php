<?php

namespace Database\Seeders;

use App\Models\Penghasilan;
use Illuminate\Database\Seeder;

class PenghasilanSeeder extends Seeder
{
    public const TAHUN = 2026;

    public function run(): void
    {
        $tahun = self::TAHUN;

        $gajiPokokByJabatan = [
            'Branch Manager' => 18500000,
            'Branch Operations & Service Manager' => 13500000,
            'Relationship Manager Dana' => 9500000,
            'Account Officer Pembiayaan' => 8200000,
            'Customer Service' => 6200000,
            'Teller' => 5600000,
            'Back Office & Administrasi' => 5400000,
        ];

        $karyawanList = KaryawanSeeder::simulatedEmployees()->with('jabatan')->orderBy('id_karyawan')->get();

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            foreach ($karyawanList as $karyawan) {
                if (! $karyawan->canReceiveIncome($bulan, $tahun)) {
                    continue;
                }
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

                Penghasilan::firstOrCreate(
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
            }
        }
    }
}
