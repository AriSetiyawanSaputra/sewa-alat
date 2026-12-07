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
        Schema::create('stock_opname_detail', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('id_opname')->constrained('stock_opname', 'id_opname')->cascadeOnDelete();
            $table->foreignId('id_unit')->constrained('unit_barang', 'id_unit')->restrictOnDelete();
            $table->enum('status_temuan', ['cocok', 'salah_lokasi', 'hilang']);
            $table->timestamp('waktu_scan')->nullable();

            $table->unique(['id_opname', 'id_unit']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_opname_detail');
    }
};
