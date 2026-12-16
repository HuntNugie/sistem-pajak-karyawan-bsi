<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifTer extends Model
{
    protected $table = 'tarif_ter';

    protected $primaryKey = 'id_tarif_ter';

    protected $fillable = [
        'kategori_ter',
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

    /**
     * Cari baris tarif TER yang sesuai untuk kategori dan penghasilan bruto bulanan.
     */
    public static function findTarifForBruto(string $kategoriTer, float $penghasilanBruto): ?self
    {
        if ($penghasilanBruto < 0) {
            $penghasilanBruto = 0;
        }

        return static::query()
            ->where('kategori_ter', $kategoriTer)
            ->where(function ($query) use ($penghasilanBruto) {
                $query->where('batas_bawah', 0)
                    ->orWhere('batas_bawah', '<', $penghasilanBruto);
            })
            ->where(function ($query) use ($penghasilanBruto) {
                $query->whereNull('batas_atas')
                    ->orWhere('batas_atas', '>=', $penghasilanBruto);
            })
            ->orderBy('batas_bawah', 'desc')
            ->first();
    }
}
