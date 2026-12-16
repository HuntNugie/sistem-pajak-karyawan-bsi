<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_ter', function (Blueprint $table) {
            $table->id('id_tarif_ter');
            $table->enum('kategori_ter', ['A', 'B', 'C']);
            $table->decimal('batas_bawah', 15, 2);
            $table->decimal('batas_atas', 15, 2)->nullable();
            $table->decimal('tarif', 6, 2);
            $table->timestamps();

            $table->index(['kategori_ter', 'batas_bawah'], 'idx_tarif_ter_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_ter');
    }
};
