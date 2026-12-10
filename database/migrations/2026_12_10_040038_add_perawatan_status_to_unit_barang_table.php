<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE unit_barang MODIFY COLUMN status_unit ENUM('tersedia', 'dipinjam', 'rusak', 'hilang', 'perawatan') NOT NULL DEFAULT 'tersedia'"
            );

            return;
        }

        // SQLite & other drivers: relax enum CHECK constraint so 'perawatan' is accepted seamlessly
        Schema::table('unit_barang', function (Blueprint $table) {
            $table->string('status_unit', 20)->default('tersedia')->change();
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        DB::table('unit_barang')
            ->where('status_unit', 'perawatan')
            ->update(['status_unit' => 'rusak']);

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE unit_barang MODIFY COLUMN status_unit ENUM('tersedia', 'dipinjam', 'rusak', 'hilang') NOT NULL DEFAULT 'tersedia'"
            );
        }
    }
};
