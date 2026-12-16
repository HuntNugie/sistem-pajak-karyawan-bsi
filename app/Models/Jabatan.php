<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $primaryKey = 'id_jabatan';

    protected $fillable = [
        'nama_jabatan',
        'tunjangan_jabatan',
    ];

    protected function casts(): array
    {
        return [
            'tunjangan_jabatan' => 'decimal:2',
        ];
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'id_jabatan', 'id_jabatan');
    }

    public function getKodeJabatanAttribute(): string
    {
        return 'JBT-' . str_pad((string) $this->id_jabatan, 3, '0', STR_PAD_LEFT);
    }
}
