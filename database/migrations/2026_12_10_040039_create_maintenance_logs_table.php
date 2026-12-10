<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('unit_barang_id')
                ->constrained('unit_barang', 'id_unit')
                ->cascadeOnDelete();
            $table->date('tanggal_masuk');
            $table->date('tanggal_selesai')->nullable();
            $table->string('jenis_kerusakan', 255);
            $table->string('vendor', 150)->nullable();
            $table->decimal('biaya', 12, 2)->default(0);
            $table->enum('status', ['dijadwalkan', 'dalam_servis', 'selesai'])->default('dalam_servis');
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users', 'id')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['unit_barang_id', 'status']);
            $table->index('tanggal_masuk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
    }
};
