<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            if (! Schema::hasColumn('penyewaan', 'is_overdue')) {
                $table->boolean('is_overdue')->default(false)->after('status');
            }
            if (! Schema::hasColumn('penyewaan', 'overdue_notified_date')) {
                $table->date('overdue_notified_date')->nullable()->after('is_overdue');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['is_overdue', 'overdue_notified_date'],
                fn (string $col): bool => Schema::hasColumn('penyewaan', $col),
            ));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
