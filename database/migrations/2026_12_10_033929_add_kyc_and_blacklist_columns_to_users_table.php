<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'no_whatsapp')) {
                $table->string('no_whatsapp', 30)->nullable()->after('no_hp');
            }
            if (! Schema::hasColumn('users', 'kyc_foto_path')) {
                $table->string('kyc_foto_path')->nullable()->after('alamat');
            }
            if (! Schema::hasColumn('users', 'kyc_status')) {
                $table->enum('kyc_status', [
                    'belum_lengkap',
                    'menunggu_verifikasi',
                    'terverifikasi',
                    'ditolak',
                ])->default('belum_lengkap')->after('kyc_foto_path');
            }
            if (! Schema::hasColumn('users', 'kyc_catatan')) {
                $table->text('kyc_catatan')->nullable()->after('kyc_status');
            }
            if (! Schema::hasColumn('users', 'is_blacklisted')) {
                $table->boolean('is_blacklisted')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('users', 'blacklist_alasan')) {
                $table->text('blacklist_alasan')->nullable()->after('is_blacklisted');
            }
            if (! Schema::hasColumn('users', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('blacklist_alasan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'no_whatsapp',
                'kyc_foto_path',
                'kyc_status',
                'kyc_catatan',
                'is_blacklisted',
                'blacklist_alasan',
                'suspended_at',
            ], fn (string $col): bool => Schema::hasColumn('users', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
