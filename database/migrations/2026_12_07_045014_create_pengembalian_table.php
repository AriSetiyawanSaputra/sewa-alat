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
        Schema::create('pengembalian', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_pengembalian');
            $table->foreignId('id_penyewaan')->unique()->constrained('penyewaan', 'id_penyewaan')->restrictOnDelete();
            $table->foreignId('id_petugas')->constrained('users')->restrictOnDelete();
            $table->date('tgl_kembali');
            $table->unsignedInteger('hari_terlambat')->default(0);
            $table->decimal('total_denda', 12, 2)->default(0.00);
            $table->enum('status_denda', ['tidak_ada', 'belum_lunas', 'lunas'])->default('tidak_ada');
            $table->text('catatan_pengembalian')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
    }
};
