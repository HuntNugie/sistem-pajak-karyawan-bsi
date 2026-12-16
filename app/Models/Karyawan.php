<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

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

    public static function createWithNip(array $attributes): self
    {
        return DB::transaction(function () use ($attributes): self {
            $karyawan = static::create(array_replace($attributes, ['nip' => null]));
            $nomor = $karyawan->getKey();

            while (true) {
                try {
                    $karyawan->update(['nip' => 'BSI-AA-'.str_pad((string) $nomor, 3, '0', STR_PAD_LEFT)]);

                    return $karyawan;
                } catch (UniqueConstraintViolationException) {
                    // An existing NIP may already use this number.
                    $nomor++;
                }
            }
        }, 3);
    }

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
        return $this->nip ?: 'KRY-'.str_pad((string) $this->id_karyawan, 3, '0', STR_PAD_LEFT);
    }

    public function scopeEligibleForPeriod(Builder $query, int $bulan, int $tahun): void
    {
        $query->where(function (Builder $query) use ($bulan, $tahun) {
            $query->where('status_kerja', 'aktif')
                ->orWhere('tahun_berhenti', '>', $tahun)
                ->orWhere(function (Builder $query) use ($bulan, $tahun) {
                    $query->where('tahun_berhenti', $tahun)->where('bulan_berhenti', '>=', $bulan);
                });
        });
    }

    public function canReceiveIncome(int $bulan, int $tahun): bool
    {
        return $this->status_kerja !== 'berhenti'
            || [$tahun, $bulan] <= [$this->tahun_berhenti, $this->bulan_berhenti];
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
