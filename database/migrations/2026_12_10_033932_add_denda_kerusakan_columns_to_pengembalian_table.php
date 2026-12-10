<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengembalian', function (Blueprint $table) {
            if (! Schema::hasColumn('pengembalian', 'denda_kerusakan')) {
                $table->decimal('denda_kerusakan', 12, 2)->default(0)->after('total_denda');
            }
            if (! Schema::hasColumn('pengembalian', 'keterangan_denda_kerusakan')) {
                $table->text('keterangan_denda_kerusakan')->nullable()->after('denda_kerusakan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengembalian', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'denda_kerusakan',
                'keterangan_denda_kerusakan',
            ], fn (string $col): bool => Schema::hasColumn('pengembalian', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
