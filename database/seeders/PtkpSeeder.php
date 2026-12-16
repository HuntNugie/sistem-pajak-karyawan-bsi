<?php

namespace Database\Seeders;

use App\Models\Ptkp;
use Illuminate\Database\Seeder;

class PtkpSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['status_ptkp' => 'TK/0', 'kategori_ter' => 'A', 'nilai_ptkp' => 54000000, 'keterangan' => 'Tidak Kawin tanpa tanggungan'],
            ['status_ptkp' => 'TK/1', 'kategori_ter' => 'A', 'nilai_ptkp' => 58500000, 'keterangan' => 'Tidak Kawin dengan 1 tanggungan'],
            ['status_ptkp' => 'K/0',  'kategori_ter' => 'A', 'nilai_ptkp' => 58500000, 'keterangan' => 'Kawin tanpa tanggungan'],
            ['status_ptkp' => 'TK/2', 'kategori_ter' => 'B', 'nilai_ptkp' => 63000000, 'keterangan' => 'Tidak Kawin dengan 2 tanggungan'],
            ['status_ptkp' => 'TK/3', 'kategori_ter' => 'B', 'nilai_ptkp' => 67500000, 'keterangan' => 'Tidak Kawin dengan 3 tanggungan'],
            ['status_ptkp' => 'K/1',  'kategori_ter' => 'B', 'nilai_ptkp' => 63000000, 'keterangan' => 'Kawin dengan 1 tanggungan'],
            ['status_ptkp' => 'K/2',  'kategori_ter' => 'B', 'nilai_ptkp' => 67500000, 'keterangan' => 'Kawin dengan 2 tanggungan'],
            ['status_ptkp' => 'K/3',  'kategori_ter' => 'C', 'nilai_ptkp' => 72000000, 'keterangan' => 'Kawin dengan 3 tanggungan'],
        ];

        foreach ($items as $item) {
            Ptkp::updateOrCreate(
                ['status_ptkp' => $item['status_ptkp']],
                $item
            );
        }
    }
}
