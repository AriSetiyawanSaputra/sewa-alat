<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspeksi_unit', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('penyewaan_unit_id')
                ->constrained('penyewaan_unit', 'id')
                ->cascadeOnDelete();
            $table->enum('tipe', ['serah_terima', 'pengembalian']);
            $table->json('checklist_kelengkapan')->nullable();
            $table->string('kondisi', 50)->default('baik');
            $table->text('catatan')->nullable();
            $table->string('foto_path')->nullable();
            $table->foreignId('petugas_id')
                ->nullable()
                ->constrained('users', 'id')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['penyewaan_unit_id', 'tipe']);
            $table->index('tipe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspeksi_unit');
    }
};
