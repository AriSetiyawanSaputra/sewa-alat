<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id_paket
 * @property string $nama_paket
 * @property string $slug
 * @property string|null $deskripsi
 * @property string $harga_paket_per_hari
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaketBundling extends Model
{
    protected $table = 'paket_bundling';

    protected $primaryKey = 'id_paket';

    protected $fillable = [
        'nama_paket',
        'slug',
        'deskripsi',
        'harga_paket_per_hari',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_paket_per_hari' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<PaketBundlingItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PaketBundlingItem::class, 'paket_bundling_id', 'id_paket');
    }
}
