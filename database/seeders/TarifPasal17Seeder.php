<?php

namespace Database\Seeders;

use App\Models\PengaturanPajak;
use App\Models\TarifPasal17;
use Illuminate\Database\Seeder;

class TarifPasal17Seeder extends Seeder
{
    public function run(): void
    {
        TarifPasal17::query()->delete();

        // Tarif Progresif Pasal 17 ayat (1) huruf a UU PPh jo. UU HPP No. 7 Tahun 2021
        $brackets = [
            ['batas_bawah' => 0,          'batas_atas' => 60000000,   'tarif' => 5.00],
            ['batas_bawah' => 60000000,   'batas_atas' => 250000000,  'tarif' => 15.00],
            ['batas_bawah' => 250000000,  'batas_atas' => 500000000,  'tarif' => 25.00],
            ['batas_bawah' => 500000000,  'batas_atas' => 5000000000, 'tarif' => 30.00],
            ['batas_bawah' => 5000000000, 'batas_atas' => null,       'tarif' => 35.00],
        ];

        foreach ($brackets as $row) {
            TarifPasal17::create($row);
        }

        // Pengaturan Biaya Jabatan sesuai PMK Nomor 168 Tahun 2023 Pasal 10 ayat (3)
        PengaturanPajak::updateOrCreate(
            ['kode' => 'biaya_jabatan'],
            [
                'nama_parameter' => 'Biaya Jabatan Pegawai Tetap (PMK 168/2023)',
                'persentase' => 5.00,
                'maksimal_bulanan' => 500000.00,
                'maksimal_tahunan' => 6000000.00,
                'keterangan' => 'Sebesar 5% dari penghasilan bruto dengan batas maksimal Rp500.000 per bulan atau Rp6.000.000 per tahun.',
            ]
        );
    }
}
