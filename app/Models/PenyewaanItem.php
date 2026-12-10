<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $penyewaan_id
 * @property int $barang_id
 * @property int|null $paket_bundling_id
 * @property string|null $nama_paket_snapshot
 * @property int $jumlah
 * @property string $tarif_harian_snapshot
 * @property string $subtotal
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PenyewaanItem extends Model
{
    protected $table = 'penyewaan_items';

    protected $fillable = [
        'penyewaan_id',
        'barang_id',
        'paket_bundling_id',
        'nama_paket_snapshot',
        'jumlah',
        'tarif_harian_snapshot',
        'subtotal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'penyewaan_id' => 'integer',
            'barang_id' => 'integer',
            'paket_bundling_id' => 'integer',
            'jumlah' => 'integer',
            'tarif_harian_snapshot' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Penyewaan, $this>
     */
    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class, 'penyewaan_id', 'id_penyewaan');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'id_barang');
    }

    /**
     * @return BelongsTo<PaketBundling, $this>
     */
    public function paketBundling(): BelongsTo
    {
        return $this->belongsTo(PaketBundling::class, 'paket_bundling_id', 'id_paket');
    }
}
