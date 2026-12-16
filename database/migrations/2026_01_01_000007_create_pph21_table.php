<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pph21', function (Blueprint $table) {
            $table->id('id_pph21');
            $table->foreignId('id_penghasilan')
                ->unique()
                ->constrained('penghasilan', 'id_penghasilan')
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->decimal('penghasilan_bruto', 15, 2);
            $table->decimal('biaya_jabatan', 15, 2)->default(0);
            $table->decimal('iuran_pensiun', 15, 2)->default(0);
            $table->decimal('penghasilan_neto', 15, 2)->default(0);
            $table->decimal('ptkp_nilai', 15, 2)->default(0);
            $table->decimal('pkp', 15, 2)->default(0);
            $table->enum('jenis_perhitungan', ['TER', 'PASAL_17']);
            $table->decimal('tarif_ter', 6, 2)->nullable();
            $table->decimal('pph_setahun', 15, 2)->nullable();
            $table->decimal('pph_jan_nov', 15, 2)->nullable();
            $table->decimal('pph_terutang', 15, 2)->default(0);
            $table->json('rincian_perhitungan')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pph21');
    }
};
