<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pph21 extends Model
{
    protected $table = 'pph21';

    protected $primaryKey = 'id_pph21';

    protected $fillable = [
        'id_penghasilan',
        'penghasilan_bruto',
        'biaya_jabatan',
        'iuran_pensiun',
        'penghasilan_neto',
        'ptkp_nilai',
        'pkp',
        'jenis_perhitungan',
        'tarif_ter',
        'pph_setahun',
        'pph_jan_nov',
        'pph_terutang',
        'rincian_perhitungan',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'penghasilan_bruto' => 'decimal:2',
            'biaya_jabatan' => 'decimal:2',
            'iuran_pensiun' => 'decimal:2',
            'penghasilan_neto' => 'decimal:2',
            'ptkp_nilai' => 'decimal:2',
            'pkp' => 'decimal:2',
            'tarif_ter' => 'decimal:2',
            'pph_setahun' => 'decimal:2',
            'pph_jan_nov' => 'decimal:2',
            'pph_terutang' => 'decimal:2',
            'rincian_perhitungan' => 'array',
            'calculated_at' => 'datetime',
        ];
    }

    public function penghasilan(): BelongsTo
    {
        return $this->belongsTo(Penghasilan::class, 'id_penghasilan', 'id_penghasilan');
    }
}
