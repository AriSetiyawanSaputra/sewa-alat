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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik_identitas', 30)->unique()->nullable()->after('email');
            $table->enum('role', ['admin', 'petugas', 'penyewa'])->default('penyewa')->after('password');
            $table->string('no_hp', 20)->nullable()->after('role');
            $table->text('alamat')->nullable()->after('no_hp');
            $table->boolean('is_active')->default(true)->after('alamat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik_identitas']);
            $table->dropColumn([
                'nik_identitas',
                'role',
                'no_hp',
                'alamat',
                'is_active',
            ]);
        });
    }
};
