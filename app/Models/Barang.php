<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id_barang
 * @property int $id_kategori
 * @property string $nama_barang
 * @property string|null $barcode_pabrik
 * @property string|null $merk_model
 * @property string $tipe_pelabelan
 * @property string $tarif_sewa_harian
 * @property string $denda_per_hari
 * @property int $stok_total
 * @property int $stok_tersedia
 * @property string|null $deskripsi
 * @property array<int, string>|null $kelengkapan_standar
 * @property string|null $foto
 * @property-read string|null $foto_url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Barang extends Model
{
    protected $table = 'barang';

    protected $primaryKey = 'id_barang';

    /**
     * @var list<string>
     */
    protected $appends = [
        'foto_url',
    ];

    protected $fillable = [
        'id_kategori',
        'nama_barang',
        'barcode_pabrik',
        'merk_model',
        'tipe_pelabelan',
        'tarif_sewa_harian',
        'denda_per_hari',
        'stok_total',
        'stok_tersedia',
        'deskripsi',
        'kelengkapan_standar',
        'foto',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_kategori' => 'integer',
            'tarif_sewa_harian' => 'decimal:2',
            'denda_per_hari' => 'decimal:2',
            'stok_total' => 'integer',
            'stok_tersedia' => 'integer',
            'kelengkapan_standar' => 'array',
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! is_string($this->foto) || $this->foto === '') {
                return null;
            }

            return Storage::disk('public')->url($this->foto);
        });
    }

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    /**
     * @return HasMany<UnitBarang, $this>
     */
    public function unitBarang(): HasMany
    {
        return $this->hasMany(UnitBarang::class, 'id_barang', 'id_barang');
    }

    /**
     * @return HasMany<Penyewaan, $this>
     */
    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'id_barang', 'id_barang');
    }

    /**
     * @return HasMany<PenyewaanItem, $this>
     */
    public function penyewaanItems(): HasMany
    {
        return $this->hasMany(PenyewaanItem::class, 'barang_id', 'id_barang');
    }

    /**
     * @return HasMany<PaketBundlingItem, $this>
     */
    public function paketBundlingItems(): HasMany
    {
        return $this->hasMany(PaketBundlingItem::class, 'barang_id', 'id_barang');
    }
}
