<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penghasilan', function (Blueprint $table) {
            $table->id('id_penghasilan');
            $table->foreignId('id_karyawan')
                ->constrained('karyawan', 'id_karyawan')
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->unsignedTinyInteger('masa_pajak');
            $table->unsignedSmallInteger('tahun_pajak');
            $table->decimal('gaji_pokok', 15, 2);
            $table->decimal('tunjangan', 15, 2)->default(0);
            $table->decimal('iuran_pensiun', 15, 2)->default(0);
            $table->decimal('penghasilan_bruto', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['id_karyawan', 'masa_pajak', 'tahun_pajak'], 'uq_penghasilan_karyawan_periode');
            $table->index(['tahun_pajak', 'masa_pajak'], 'idx_penghasilan_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penghasilan');
    }
};
