<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanPajak extends Model
{
    protected $table = 'pengaturan_pajak';

    protected $fillable = [
        'kode',
        'nama_parameter',
        'persentase',
        'maksimal_bulanan',
        'maksimal_tahunan',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'persentase' => 'decimal:2',
            'maksimal_bulanan' => 'decimal:2',
            'maksimal_tahunan' => 'decimal:2',
        ];
    }

    public static function biayaJabatanConfig(): self
    {
        return static::query()->where('kode', 'biaya_jabatan')->first()
            ?? new self([
                'kode' => 'biaya_jabatan',
                'nama_parameter' => 'Biaya Jabatan Pegawai Tetap (PMK 168/2023)',
                'persentase' => 5.00,
                'maksimal_bulanan' => 500000.00,
                'maksimal_tahunan' => 6000000.00,
            ]);
    }
}
