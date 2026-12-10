<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $unit_barang_id
 * @property Carbon $tanggal_masuk
 * @property Carbon|null $tanggal_selesai
 * @property string $jenis_kerusakan
 * @property string|null $vendor
 * @property string $biaya
 * @property string $status
 * @property string|null $catatan
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class MaintenanceLog extends Model
{
    protected $table = 'maintenance_logs';

    protected $fillable = [
        'unit_barang_id',
        'tanggal_masuk',
        'tanggal_selesai',
        'jenis_kerusakan',
        'vendor',
        'biaya',
        'status',
        'catatan',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_barang_id' => 'integer',
            'tanggal_masuk' => 'date',
            'tanggal_selesai' => 'date',
            'biaya' => 'decimal:2',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<UnitBarang, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitBarang::class, 'unit_barang_id', 'id_unit')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
