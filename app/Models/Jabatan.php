<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    public const MAX_GAJI_POKOK_DEFAULT = '9999999999999.99';

    public const MAX_TUNJANGAN = '999999999999';

    protected $table = 'jabatan';

    protected $primaryKey = 'id_jabatan';

    protected $fillable = [
        'nama_jabatan',
        'gaji_pokok_default',
        'tunjangan_jabatan',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok_default' => 'decimal:2',
            'tunjangan_jabatan' => 'decimal:2',
        ];
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'id_jabatan', 'id_jabatan');
    }

    public function getKodeJabatanAttribute(): string
    {
        return 'JBT-'.str_pad((string) $this->id_jabatan, 3, '0', STR_PAD_LEFT);
    }
}
