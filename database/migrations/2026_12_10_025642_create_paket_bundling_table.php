<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_bundling', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_paket');
            $table->string('nama_paket', 150);
            $table->string('slug', 170)->unique();
            $table->text('deskripsi')->nullable();
            $table->decimal('harga_paket_per_hari', 12, 2)->default(0.00);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('paket_bundling_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('paket_bundling_id')->constrained('paket_bundling', 'id_paket')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang', 'id_barang')->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->timestamps();

            $table->unique(['paket_bundling_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_bundling_items');
        Schema::dropIfExists('paket_bundling');
    }
};
