<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_pasal17', function (Blueprint $table) {
            $table->id('id_tarif');
            $table->decimal('batas_bawah', 15, 2);
            $table->decimal('batas_atas', 15, 2)->nullable();
            $table->decimal('tarif', 6, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_pasal17');
    }
};
