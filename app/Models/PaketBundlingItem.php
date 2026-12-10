<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $paket_bundling_id
 * @property int $barang_id
 * @property int $jumlah
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaketBundlingItem extends Model
{
    protected $table = 'paket_bundling_items';

    protected $fillable = [
        'paket_bundling_id',
        'barang_id',
        'jumlah',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paket_bundling_id' => 'integer',
            'barang_id' => 'integer',
            'jumlah' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PaketBundling, $this>
     */
    public function paketBundling(): BelongsTo
    {
        return $this->belongsTo(PaketBundling::class, 'paket_bundling_id', 'id_paket');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'id_barang');
    }
}
