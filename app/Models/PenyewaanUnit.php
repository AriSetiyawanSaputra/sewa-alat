<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $id_penyewaan
 * @property int $id_unit
 * @property string $kondisi_keluar
 * @property string|null $kondisi_kembali
 * @property string|null $catatan_unit
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PenyewaanUnit extends Model
{
    protected $table = 'penyewaan_unit';

    protected $fillable = [
        'id_penyewaan',
        'id_unit',
        'kondisi_keluar',
        'kondisi_kembali',
        'catatan_unit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_penyewaan' => 'integer',
            'id_unit' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Penyewaan, $this>
     */
    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class, 'id_penyewaan', 'id_penyewaan');
    }

    /**
     * @return BelongsTo<UnitBarang, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitBarang::class, 'id_unit', 'id_unit')->withTrashed();
    }

    /**
     * @return HasMany<InspeksiUnit, $this>
     */
    public function inspeksis(): HasMany
    {
        return $this->hasMany(InspeksiUnit::class, 'penyewaan_unit_id', 'id');
    }

    /**
     * @return HasOne<InspeksiUnit, $this>
     */
    public function inspeksiBefore(): HasOne
    {
        return $this->hasOne(InspeksiUnit::class, 'penyewaan_unit_id', 'id')
            ->where('tipe', 'serah_terima');
    }

    /**
     * @return HasOne<InspeksiUnit, $this>
     */
    public function inspeksiAfter(): HasOne
    {
        return $this->hasOne(InspeksiUnit::class, 'penyewaan_unit_id', 'id')
            ->where('tipe', 'pengembalian');
    }
}
