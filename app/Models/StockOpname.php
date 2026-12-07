<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id_opname
 * @property int $id_petugas
 * @property string $lokasi_gudang
 * @property Carbon $tgl_opname
 * @property string $status
 * @property string|null $catatan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class StockOpname extends Model
{
    protected $table = 'stock_opname';

    protected $primaryKey = 'id_opname';

    protected $fillable = [
        'id_petugas',
        'lokasi_gudang',
        'tgl_opname',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_petugas' => 'integer',
            'tgl_opname' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }

    /**
     * @return HasMany<StockOpnameDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class, 'id_opname', 'id_opname');
    }
}
