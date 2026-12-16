<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class KaryawanSeeder extends Seeder
{
    public static function records(): array
    {
        // Data simulasi fiktif & anonim untuk pengujian (12 karyawan)
        return [
            ['nip' => 'BSI-AA-001', 'nama' => 'Karyawan Simulasi 01 (Ahmad F.)',   'jabatan' => 'Branch Manager',                      'status_ptkp' => 'K/2'],
            ['nip' => 'BSI-AA-002', 'nama' => 'Karyawan Simulasi 02 (Siti N.)',    'jabatan' => 'Branch Operations & Service Manager', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-003', 'nama' => 'Karyawan Simulasi 03 (Rizky P.)',   'jabatan' => 'Relationship Manager Dana',           'status_ptkp' => 'K/3'],
            ['nip' => 'BSI-AA-004', 'nama' => 'Karyawan Simulasi 04 (Dewi L.)',    'jabatan' => 'Relationship Manager Dana',           'status_ptkp' => 'TK/1'],
            ['nip' => 'BSI-AA-005', 'nama' => 'Karyawan Simulasi 05 (Hendra W.)',  'jabatan' => 'Account Officer Pembiayaan',          'status_ptkp' => 'K/0'],
            ['nip' => 'BSI-AA-006', 'nama' => 'Karyawan Simulasi 06 (Nurul H.)',   'jabatan' => 'Account Officer Pembiayaan',          'status_ptkp' => 'TK/2'],
            ['nip' => 'BSI-AA-007', 'nama' => 'Karyawan Simulasi 07 (Fajar K.)',   'jabatan' => 'Account Officer Pembiayaan',          'status_ptkp' => 'K/3'],
            ['nip' => 'BSI-AA-008', 'nama' => 'Karyawan Simulasi 08 (Lina M.)',    'jabatan' => 'Customer Service',                    'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-009', 'nama' => 'Karyawan Simulasi 09 (Putri A.)',   'jabatan' => 'Customer Service',                    'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-010', 'nama' => 'Karyawan Simulasi 10 (Dedi S.)',    'jabatan' => 'Teller',                              'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-011', 'nama' => 'Karyawan Simulasi 11 (Rina R.)',    'jabatan' => 'Teller',                              'status_ptkp' => 'TK/3'],
            ['nip' => 'BSI-AA-012', 'nama' => 'Karyawan Simulasi 12 (Budi T.)',    'jabatan' => 'Back Office & Administrasi',          'status_ptkp' => 'K/0'],
        ];

    }

    public static function simulatedEmployees(): Builder
    {
        return Karyawan::query()->where(function (Builder $query) {
            foreach (self::records() as $row) {
                $query->orWhere(fn (Builder $query) => $query->where('nip', $row['nip'])->where('nama', $row['nama']));
            }
        });
    }

    public function run(): void
    {
        $jabatanMap = Jabatan::pluck('id_jabatan', 'nama_jabatan');

        foreach (self::records() as $row) {
            Karyawan::firstOrCreate(
                ['nip' => $row['nip']],
                [
                    'nama' => $row['nama'],
                    'id_jabatan' => $jabatanMap[$row['jabatan']],
                    'status_ptkp' => $row['status_ptkp'],
                    'status_kerja' => 'aktif',
                    'bulan_berhenti' => null,
                    'tahun_berhenti' => null,
                ]
            );
        }
    }
}
