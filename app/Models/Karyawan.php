<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Karyawan extends Model
{
    protected $table = 'karyawan';

    protected $primaryKey = 'id_karyawan';

    protected $fillable = [
        'nip',
        'nama',
        'id_jabatan',
        'status_ptkp',
        'status_kerja',
        'bulan_berhenti',
        'tahun_berhenti',
    ];

    protected function casts(): array
    {
        return [
            'bulan_berhenti' => 'integer',
            'tahun_berhenti' => 'integer',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan', 'id_jabatan');
    }

    public function ptkp(): BelongsTo
    {
        return $this->belongsTo(Ptkp::class, 'status_ptkp', 'status_ptkp');
    }

    public function penghasilan(): HasMany
    {
        return $this->hasMany(Penghasilan::class, 'id_karyawan', 'id_karyawan');
    }

    public function pph21(): HasManyThrough
    {
        return $this->hasManyThrough(
            Pph21::class,
            Penghasilan::class,
            'id_karyawan',
            'id_penghasilan',
            'id_karyawan',
            'id_penghasilan'
        );
    }

    public function getKodeKaryawanAttribute(): string
    {
        return $this->nip ?: 'KRY-' . str_pad((string) $this->id_karyawan, 3, '0', STR_PAD_LEFT);
    }

    public function isMasaTerakhir(int $masaPajak, int $tahunPajak): bool
    {
        if ($masaPajak === 12) {
            return true;
        }

        return $this->status_kerja === 'berhenti'
            && (int) $this->bulan_berhenti === $masaPajak
            && (int) $this->tahun_berhenti === $tahunPajak;
    }
}
