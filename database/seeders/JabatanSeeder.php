<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        $jabatanList = [
            ['nama_jabatan' => 'Branch Manager', 'tunjangan_jabatan' => 4500000],
            ['nama_jabatan' => 'Branch Operations & Service Manager', 'tunjangan_jabatan' => 3000000],
            ['nama_jabatan' => 'Relationship Manager Dana', 'tunjangan_jabatan' => 1750000],
            ['nama_jabatan' => 'Account Officer Pembiayaan', 'tunjangan_jabatan' => 1500000],
            ['nama_jabatan' => 'Customer Service', 'tunjangan_jabatan' => 750000],
            ['nama_jabatan' => 'Teller', 'tunjangan_jabatan' => 0],
            ['nama_jabatan' => 'Back Office & Administrasi', 'tunjangan_jabatan' => 0],
        ];

        foreach ($jabatanList as $item) {
            Jabatan::updateOrCreate(
                ['nama_jabatan' => $item['nama_jabatan']],
                ['tunjangan_jabatan' => $item['tunjangan_jabatan']]
            );
        }
    }
}
