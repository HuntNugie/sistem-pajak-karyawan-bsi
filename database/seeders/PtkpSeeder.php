<?php

namespace Database\Seeders;

use App\Models\Ptkp;
use App\StatusPtkp;
use Illuminate\Database\Seeder;

class PtkpSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StatusPtkp::cases() as $status) {
            Ptkp::firstOrCreate(['status_ptkp' => $status->value], [
                'kategori_ter' => $status->kategoriTer(),
                'nilai_ptkp' => $status->nominalDefault(),
                'keterangan' => $status->label(),
            ]);
        }
    }
}
