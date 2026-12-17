<?php

namespace Database\Seeders;

use App\Http\Controllers\PenghasilanController;
use Illuminate\Database\Seeder;

class Pph21Seeder extends Seeder
{
    public function run(): void
    {
        $tahun = PenghasilanSeeder::TAHUN;
        $controller = app(PenghasilanController::class);

        $karyawanList = KaryawanSeeder::simulatedEmployees()->orderBy('id_karyawan')->get();

        foreach ($karyawanList as $karyawan) {
            $bulanTerakhir = 12;

            while ($bulanTerakhir > 0 && ! $karyawan->canReceiveIncome($bulanTerakhir, $tahun)) {
                $bulanTerakhir--;
            }

            if ($bulanTerakhir === 0) {
                continue;
            }

            $pending = $karyawan->penghasilan()
                ->where('tahun_pajak', $tahun)
                ->whereBetween('masa_pajak', [1, $bulanTerakhir])
                ->whereDoesntHave('pph21');

            // Mulai dari masa terakhir agar kalkulasi existing dapat mengisi TER
            // bulan sebelumnya yang masih kosong sekaligus. Query ulang karena
            // kalkulasi masa terakhir dapat membuat lebih dari satu hasil.
            while ($penghasilan = (clone $pending)->orderByDesc('masa_pajak')->first()) {
                $controller->calculateForPenghasilan($penghasilan);
            }
        }
    }
}
