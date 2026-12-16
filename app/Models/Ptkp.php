<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ptkp extends Model
{
    protected $table = 'ptkp';

    protected $primaryKey = 'status_ptkp';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'status_ptkp',
        'kategori_ter',
        'nilai_ptkp',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_ptkp' => 'decimal:2',
        ];
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'status_ptkp', 'status_ptkp');
    }

    public function tarifTer(): HasMany
    {
        return $this->hasMany(TarifTer::class, 'kategori_ter', 'kategori_ter');
    }
}
