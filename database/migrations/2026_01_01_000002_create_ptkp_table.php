<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ptkp', function (Blueprint $table) {
            $table->string('status_ptkp', 10)->primary();
            $table->enum('kategori_ter', ['A', 'B', 'C']);
            $table->decimal('nilai_ptkp', 15, 2);
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ptkp');
    }
};
