<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $id_opname
 * @property int $id_unit
 * @property string $status_temuan
 * @property Carbon|null $waktu_scan
 */
class StockOpnameDetail extends Model
{
    protected $table = 'stock_opname_detail';

    public $timestamps = false;

    protected $fillable = [
        'id_opname',
        'id_unit',
        'status_temuan',
        'waktu_scan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_opname' => 'integer',
            'id_unit' => 'integer',
            'waktu_scan' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StockOpname, $this>
     */
    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'id_opname', 'id_opname');
    }

    /**
     * @return BelongsTo<UnitBarang, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitBarang::class, 'id_unit', 'id_unit')->withTrashed();
    }
}
