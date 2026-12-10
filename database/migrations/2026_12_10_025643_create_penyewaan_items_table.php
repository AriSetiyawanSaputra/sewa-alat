<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyewaan_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('penyewaan_id')->constrained('penyewaan', 'id_penyewaan')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang', 'id_barang')->restrictOnDelete();
            $table->foreignId('paket_bundling_id')->nullable()->constrained('paket_bundling', 'id_paket')->nullOnDelete();
            $table->string('nama_paket_snapshot', 150)->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->decimal('tarif_harian_snapshot', 12, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->timestamps();

            $table->index(['penyewaan_id', 'barang_id']);
            $table->index('barang_id');
        });

        // Backfill existing Phase 1 penyewaan rows safely without touching existing data
        $existingRentals = DB::table('penyewaan')
            ->join('barang', 'barang.id_barang', '=', 'penyewaan.id_barang')
            ->select([
                'penyewaan.id_penyewaan',
                'penyewaan.id_barang',
                'penyewaan.jumlah_sewa',
                'penyewaan.total_biaya_sewa',
                'penyewaan.created_at',
                'penyewaan.updated_at',
                'barang.tarif_sewa_harian',
            ])
            ->get();

        foreach ($existingRentals as $row) {
            DB::table('penyewaan_items')->insert([
                'penyewaan_id' => $row->id_penyewaan,
                'barang_id' => $row->id_barang,
                'paket_bundling_id' => null,
                'nama_paket_snapshot' => null,
                'jumlah' => $row->jumlah_sewa,
                'tarif_harian_snapshot' => $row->tarif_sewa_harian,
                'subtotal' => $row->total_biaya_sewa,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penyewaan_items');
    }
};
