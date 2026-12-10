<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id_unit
 * @property int $id_barang
 * @property string $kode_aset
 * @property string|null $nomor_seri
 * @property string $lokasi_gudang
 * @property string|null $kode_rak
 * @property string $status_unit
 * @property string $kondisi_fisik
 * @property string|null $foto_awal
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class UnitBarang extends Model
{
    use SoftDeletes;

    protected $table = 'unit_barang';

    protected $primaryKey = 'id_unit';

    protected $fillable = [
        'id_barang',
        'kode_aset',
        'nomor_seri',
        'lokasi_gudang',
        'kode_rak',
        'status_unit',
        'kondisi_fisik',
        'foto_awal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_barang' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    /**
     * @return HasMany<PenyewaanUnit, $this>
     */
    public function penyewaanUnits(): HasMany
    {
        return $this->hasMany(PenyewaanUnit::class, 'id_unit', 'id_unit');
    }

    /**
     * @return HasMany<StockOpnameDetail, $this>
     */
    public function stockOpnameDetails(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class, 'id_unit', 'id_unit');
    }

    /**
     * @return HasMany<MaintenanceLog, $this>
     */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class, 'unit_barang_id', 'id_unit');
    }
}
