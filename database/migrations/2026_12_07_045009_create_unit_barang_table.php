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
        Schema::create('unit_barang', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_unit');
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->cascadeOnDelete();
            $table->string('kode_aset', 30)->unique();
            $table->string('nomor_seri', 100)->nullable()->index();
            $table->string('lokasi_gudang', 100);
            $table->string('kode_rak', 30)->nullable();
            $table->enum('status_unit', ['tersedia', 'dipinjam', 'rusak', 'hilang'])->default('tersedia');
            $table->enum('kondisi_fisik', ['baik', 'rusak ringan', 'rusak berat'])->default('baik');
            $table->string('foto_awal', 255)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['id_barang', 'status_unit']);
            $table->index('lokasi_gudang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unit_barang');
    }
};
