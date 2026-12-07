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
        Schema::create('barang', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_barang');
            $table->foreignId('id_kategori')->constrained('kategori', 'id_kategori')->restrictOnDelete();
            $table->string('nama_barang', 150);
            $table->string('barcode_pabrik', 50)->nullable()->index();
            $table->string('merk_model', 100)->nullable();
            $table->enum('tipe_pelabelan', ['unit', 'boks', 'bendera'])->default('unit');
            $table->decimal('tarif_sewa_harian', 12, 2)->default(0.00);
            $table->decimal('denda_per_hari', 12, 2)->default(5000.00);
            $table->unsignedInteger('stok_total')->default(0);
            $table->unsignedInteger('stok_tersedia')->default(0);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
