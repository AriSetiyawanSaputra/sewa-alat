<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            $table->enum('metode_pembayaran', ['tunai', 'transfer', 'qris'])
                ->default('tunai')
                ->after('status_pembayaran');
            $table->string('bukti_bayar_path', 255)
                ->nullable()
                ->after('metode_pembayaran');
            $table->enum('status_verifikasi_bayar', ['belum_upload', 'menunggu', 'terverifikasi', 'ditolak'])
                ->default('belum_upload')
                ->after('bukti_bayar_path');
            $table->text('catatan_verifikasi_bayar')
                ->nullable()
                ->after('status_verifikasi_bayar');
            $table->enum('jenis_jaminan', ['tanpa_jaminan', 'ktp_sim', 'deposit_uang'])
                ->default('tanpa_jaminan')
                ->after('catatan_verifikasi_bayar');
            $table->decimal('nominal_deposit', 12, 2)
                ->default(0.00)
                ->after('jenis_jaminan');
            $table->enum('status_deposit', ['tidak_ada', 'ditahan', 'dikembalikan', 'dipotong_denda'])
                ->default('tidak_ada')
                ->after('nominal_deposit');
            $table->decimal('denda_kerusakan', 12, 2)
                ->default(0.00)
                ->after('status_deposit');
        });
    }

    public function down(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            $table->dropColumn([
                'metode_pembayaran',
                'bukti_bayar_path',
                'status_verifikasi_bayar',
                'catatan_verifikasi_bayar',
                'jenis_jaminan',
                'nominal_deposit',
                'status_deposit',
                'denda_kerusakan',
            ]);
        });
    }
};
