<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('penyewaan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_penyewaan');
            $table->string('kode_transaksi', 30)->unique();
            $table->foreignId('id_penyewa')->constrained('users')->restrictOnDelete();
            $table->foreignId('id_petugas')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->restrictOnDelete();
            $table->unsignedInteger('jumlah_sewa');
            $table->date('tgl_sewa');
            $table->date('tgl_kembali_rencana');
            $table->unsignedInteger('durasi_hari')->default(1);
            $table->decimal('total_biaya_sewa', 12, 2)->default(0.00);
            $table->enum('status_pembayaran', ['belum_bayar', 'lunas'])->default('belum_bayar');
            $table->enum('status', ['menunggu', 'disetujui', 'dikembalikan', 'ditolak'])->default('menunggu');
            $table->text('keperluan');
            $table->text('catatan_penolakan')->nullable();
            $table->timestamps();

            $table->index(['id_penyewa', 'status']);
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE penyewaan ADD CONSTRAINT chk_penyewaan_jumlah_sewa CHECK (jumlah_sewa > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penyewaan');
    }
};
