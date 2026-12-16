<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan', function (Blueprint $table) {
            $table->id('id_karyawan');
            $table->string('nip', 30)->unique()->nullable();
            $table->string('nama', 120);
            $table->foreignId('id_jabatan')
                ->constrained('jabatan', 'id_jabatan')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->string('status_ptkp', 10);
            $table->foreign('status_ptkp')
                ->references('status_ptkp')
                ->on('ptkp')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->enum('status_kerja', ['aktif', 'berhenti'])->default('aktif');
            $table->unsignedTinyInteger('bulan_berhenti')->nullable();
            $table->unsignedSmallInteger('tahun_berhenti')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan');
    }
};
