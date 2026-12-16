<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifPasal17 extends Model
{
    protected $table = 'tarif_pasal17';

    protected $primaryKey = 'id_tarif';

    protected $fillable = [
        'batas_bawah',
        'batas_atas',
        'tarif',
    ];

    protected function casts(): array
    {
        return [
            'batas_bawah' => 'decimal:2',
            'batas_atas' => 'decimal:2',
            'tarif' => 'decimal:2',
        ];
    }
}
