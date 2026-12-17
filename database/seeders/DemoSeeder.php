<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Data demonstrasi hanya boleh diisi pada environment local.');

            return;
        }

        // Master data harus tersedia; jalankan DatabaseSeeder terlebih dahulu pada database baru.
        // Tidak memanggil ulang master seeder agar akun dan parameter existing tetap utuh.
        DB::transaction(function (): void {
            $this->call([
                KaryawanSeeder::class,
                PenghasilanSeeder::class,
                Pph21Seeder::class,
            ]);
        });
    }
}
