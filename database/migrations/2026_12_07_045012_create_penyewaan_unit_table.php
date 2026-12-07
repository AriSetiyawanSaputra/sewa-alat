<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('penyewaan_unit', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('id_penyewaan')->constrained('penyewaan', 'id_penyewaan')->cascadeOnDelete();
            $table->foreignId('id_unit')->constrained('unit_barang', 'id_unit')->restrictOnDelete();
            $table->enum('kondisi_keluar', ['baik', 'rusak ringan', 'rusak berat']);
            $table->enum('kondisi_kembali', ['baik', 'rusak ringan', 'rusak berat'])->nullable();
            $table->text('catatan_unit')->nullable();
            $table->timestamps();

            $table->unique(['id_penyewaan', 'id_unit']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penyewaan_unit');
    }
};
