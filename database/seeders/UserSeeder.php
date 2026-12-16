<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'nama' => 'Admin Akuntansi KCP Astana Anyar',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['username' => 'pimpinan'],
            [
                'nama' => 'Pimpinan Cabang KCP Astana Anyar',
                'password' => Hash::make('password123'),
                'role' => 'pimpinan',
            ]
        );
    }
}
