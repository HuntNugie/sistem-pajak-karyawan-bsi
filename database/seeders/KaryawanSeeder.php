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
        // Nama dan identitas fiktif untuk data demonstrasi, bukan data pegawai BSI sebenarnya.
        // nama_lama hanya untuk memperbarui nama dummy dari versi seeder sebelumnya.
        return [
            ['nip' => 'BSI-AA-001', 'nama' => 'Ahmad Fauzan Ramadhan', 'jabatan' => 'Branch Manager', 'status_ptkp' => 'K/2', 'nama_lama' => 'Karyawan Simulasi 01 (Ahmad F.)'],
            ['nip' => 'BSI-AA-002', 'nama' => 'Siti Nuraini Rahmawati', 'jabatan' => 'Branch Operations & Service Manager', 'status_ptkp' => 'K/1', 'nama_lama' => 'Karyawan Simulasi 02 (Siti N.)'],
            ['nip' => 'BSI-AA-003', 'nama' => 'Rizky Pratama Hidayat', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'K/3', 'nama_lama' => 'Karyawan Simulasi 03 (Rizky P.)'],
            ['nip' => 'BSI-AA-004', 'nama' => 'Dewi Larasati Putri', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'TK/1', 'nama_lama' => 'Karyawan Simulasi 04 (Dewi L.)'],
            ['nip' => 'BSI-AA-005', 'nama' => 'Hendra Wijaya Saputra', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'K/0', 'nama_lama' => 'Karyawan Simulasi 05 (Hendra W.)'],
            ['nip' => 'BSI-AA-006', 'nama' => 'Nurul Hasanah Fitri', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'TK/2', 'nama_lama' => 'Karyawan Simulasi 06 (Nurul H.)'],
            ['nip' => 'BSI-AA-007', 'nama' => 'Fajar Kurniawan Hakim', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'K/3', 'nama_lama' => 'Karyawan Simulasi 07 (Fajar K.)'],
            ['nip' => 'BSI-AA-008', 'nama' => 'Lina Marlina Sari', 'jabatan' => 'Customer Service', 'status_ptkp' => 'TK/0', 'nama_lama' => 'Karyawan Simulasi 08 (Lina M.)'],
            ['nip' => 'BSI-AA-009', 'nama' => 'Putri Amelia Rahman', 'jabatan' => 'Customer Service', 'status_ptkp' => 'K/1', 'nama_lama' => 'Karyawan Simulasi 09 (Putri A.)'],
            ['nip' => 'BSI-AA-010', 'nama' => 'Dedi Setiawan Nugraha', 'jabatan' => 'Teller', 'status_ptkp' => 'TK/0', 'nama_lama' => 'Karyawan Simulasi 10 (Dedi S.)'],
            ['nip' => 'BSI-AA-011', 'nama' => 'Rina Rahmawati Lestari', 'jabatan' => 'Teller', 'status_ptkp' => 'TK/3', 'nama_lama' => 'Karyawan Simulasi 11 (Rina R.)'],
            ['nip' => 'BSI-AA-012', 'nama' => 'Budi Taufik Hidayat', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'K/0', 'nama_lama' => 'Karyawan Simulasi 12 (Budi T.)'],
            ['nip' => 'BSI-AA-013', 'nama' => 'Muhammad Ilham Maulana', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'K/0'],
            ['nip' => 'BSI-AA-014', 'nama' => 'Nadia Aulia Fadilah', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-015', 'nama' => 'Arif Rahmat Prasetyo', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'K/2'],
            ['nip' => 'BSI-AA-016', 'nama' => 'Rizka Ayu Permatasari', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'TK/1'],
            ['nip' => 'BSI-AA-017', 'nama' => 'Dimas Aditya Ramadhan', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-018', 'nama' => 'Naufal Syahputra Ridwan', 'jabatan' => 'Relationship Manager Dana', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-019', 'nama' => 'Aditya Bagus Firmansyah', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'K/3'],
            ['nip' => 'BSI-AA-020', 'nama' => 'Rani Dwi Anggraini', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'TK/2'],
            ['nip' => 'BSI-AA-021', 'nama' => 'Yusuf Alfarizi Hakim', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-022', 'nama' => 'Farah Nabila Hapsari', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-023', 'nama' => 'Wahyu Juliansyah Putra', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'K/2'],
            ['nip' => 'BSI-AA-024', 'nama' => 'Aisyah Zahra Mahardika', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'TK/1'],
            ['nip' => 'BSI-AA-025', 'nama' => 'Agus Rachman Nurdiansyah', 'jabatan' => 'Account Officer Pembiayaan', 'status_ptkp' => 'K/0', 'bulan_berhenti' => 4],
            ['nip' => 'BSI-AA-026', 'nama' => 'Intan Nur Azizah', 'jabatan' => 'Customer Service', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-027', 'nama' => 'Maya Sekar Wulandari', 'jabatan' => 'Customer Service', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-028', 'nama' => 'Hanif Akmal Fauzi', 'jabatan' => 'Customer Service', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-029', 'nama' => 'Sri Rahayu Widyastuti', 'jabatan' => 'Customer Service', 'status_ptkp' => 'K/2'],
            ['nip' => 'BSI-AA-030', 'nama' => 'Fikri Zainal Abidin', 'jabatan' => 'Customer Service', 'status_ptkp' => 'TK/2'],
            ['nip' => 'BSI-AA-031', 'nama' => 'Annisa Chandra Dewanti', 'jabatan' => 'Customer Service', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-032', 'nama' => 'Silvia Mutiara Ananda', 'jabatan' => 'Customer Service', 'status_ptkp' => 'K/3'],
            ['nip' => 'BSI-AA-033', 'nama' => 'Dian Puspita Maheswari', 'jabatan' => 'Customer Service', 'status_ptkp' => 'K/0', 'bulan_berhenti' => 8],
            ['nip' => 'BSI-AA-034', 'nama' => 'Andika Putra Lesmana', 'jabatan' => 'Teller', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-035', 'nama' => 'Fitri Amalia Nurfadila', 'jabatan' => 'Teller', 'status_ptkp' => 'TK/1'],
            ['nip' => 'BSI-AA-036', 'nama' => 'Rendi Dwi Firmansyah', 'jabatan' => 'Teller', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-037', 'nama' => 'Melati Salsabila Putri', 'jabatan' => 'Teller', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-038', 'nama' => 'Yoga Prasetya Anugrah', 'jabatan' => 'Teller', 'status_ptkp' => 'K/2'],
            ['nip' => 'BSI-AA-039', 'nama' => 'Nisa Ramadhani Syafitri', 'jabatan' => 'Teller', 'status_ptkp' => 'TK/3'],
            ['nip' => 'BSI-AA-040', 'nama' => 'Taufik Rahman Hidayatulloh', 'jabatan' => 'Teller', 'status_ptkp' => 'K/0'],
            ['nip' => 'BSI-AA-041', 'nama' => 'Yuni Kartika Sari', 'jabatan' => 'Teller', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-042', 'nama' => 'Asep Rahmatullah', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'K/3'],
            ['nip' => 'BSI-AA-043', 'nama' => 'Ratna Puspa Dewi', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'K/2'],
            ['nip' => 'BSI-AA-044', 'nama' => 'Bayu Adi Nugraha', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-045', 'nama' => 'Lilis Suryani Handayani', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'K/0'],
            ['nip' => 'BSI-AA-046', 'nama' => 'Gilang Ramadhan Pamungkas', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'TK/1'],
            ['nip' => 'BSI-AA-047', 'nama' => 'Mira Noviyanti Rahayu', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'TK/2'],
            ['nip' => 'BSI-AA-048', 'nama' => 'Deni Mulyana Pratama', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'K/1'],
            ['nip' => 'BSI-AA-049', 'nama' => 'Salsa Nur Fadhilah', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'TK/0'],
            ['nip' => 'BSI-AA-050', 'nama' => 'Haris Abdul Malik', 'jabatan' => 'Back Office & Administrasi', 'status_ptkp' => 'K/2', 'bulan_berhenti' => 10],
        ];
    }

    public static function simulatedEmployees(): Builder
    {
        return Karyawan::query()->where(function (Builder $query) {
            foreach (self::records() as $row) {
                $names = [$row['nama']];

                if (isset($row['nama_lama'])) {
                    $names[] = $row['nama_lama'];
                }

                $query->orWhere(fn (Builder $query) => $query->where('nip', $row['nip'])->whereIn('nama', $names));
            }
        });
    }

    public function run(): void
    {
        $jabatanMap = Jabatan::pluck('id_jabatan', 'nama_jabatan');

        foreach (self::records() as $row) {
            $bulanBerhenti = $row['bulan_berhenti'] ?? null;

            $karyawan = Karyawan::firstOrCreate(
                ['nip' => $row['nip']],
                [
                    'nama' => $row['nama'],
                    'id_jabatan' => $jabatanMap[$row['jabatan']],
                    'status_ptkp' => $row['status_ptkp'],
                    'status_kerja' => $bulanBerhenti === null ? 'aktif' : 'berhenti',
                    'bulan_berhenti' => $bulanBerhenti,
                    'tahun_berhenti' => $bulanBerhenti === null ? null : 2026,
                ]
            );

            // Ganti hanya nama dummy lama yang masih cocok persis; pertahankan data lainnya.
            if (isset($row['nama_lama']) && $karyawan->nama === $row['nama_lama']) {
                $karyawan->update(['nama' => $row['nama']]);
            }
        }
    }
}
