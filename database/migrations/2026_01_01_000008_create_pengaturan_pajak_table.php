<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_pajak', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama_parameter', 120);
            $table->decimal('persentase', 5, 2)->default(5.00);
            $table->decimal('maksimal_bulanan', 15, 2)->default(500000.00);
            $table->decimal('maksimal_tahunan', 15, 2)->default(6000000.00);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pajak');
    }
};
