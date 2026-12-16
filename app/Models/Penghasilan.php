<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penghasilan extends Model
{
    protected $table = 'penghasilan';

    protected $primaryKey = 'id_penghasilan';

    protected $fillable = [
        'id_karyawan',
        'masa_pajak',
        'tahun_pajak',
        'gaji_pokok',
        'tunjangan',
        'iuran_pensiun',
        'penghasilan_bruto',
    ];

    protected function casts(): array
    {
        return [
            'masa_pajak' => 'integer',
            'tahun_pajak' => 'integer',
            'gaji_pokok' => 'decimal:2',
            'tunjangan' => 'decimal:2',
            'iuran_pensiun' => 'decimal:2',
            'penghasilan_bruto' => 'decimal:2',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function pph21(): HasOne
    {
        return $this->hasOne(Pph21::class, 'id_penghasilan', 'id_penghasilan');
    }

    public function getGajiBersihAttribute(): ?float
    {
        return $this->pph21 === null
            ? null
            : round((float) $this->penghasilan_bruto - (float) $this->iuran_pensiun - (float) $this->pph21->pph_terutang, 2);
    }

    public static function namaBulan(int $bulan): string
    {
        return match ($bulan) {
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => '-',
        };
    }

    public function getNamaMasaPajakAttribute(): string
    {
        return self::namaBulan((int) $this->masa_pajak);
    }
}
