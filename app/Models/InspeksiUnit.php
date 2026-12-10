<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $penyewaan_unit_id
 * @property string $tipe
 * @property array<int, array{item: string, ada: bool}>|null $checklist_kelengkapan
 * @property string $kondisi
 * @property string|null $catatan
 * @property string|null $foto_path
 * @property-read string|null $foto_url
 * @property int|null $petugas_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InspeksiUnit extends Model
{
    protected $table = 'inspeksi_unit';

    /**
     * @var list<string>
     */
    protected $appends = [
        'foto_url',
    ];

    protected $fillable = [
        'penyewaan_unit_id',
        'tipe',
        'checklist_kelengkapan',
        'kondisi',
        'catatan',
        'foto_path',
        'petugas_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'penyewaan_unit_id' => 'integer',
            'checklist_kelengkapan' => 'array',
            'petugas_id' => 'integer',
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! is_string($this->foto_path) || $this->foto_path === '') {
                return null;
            }

            return Storage::disk('public')->url($this->foto_path);
        });
    }

    /**
     * @return BelongsTo<PenyewaanUnit, $this>
     */
    public function penyewaanUnit(): BelongsTo
    {
        return $this->belongsTo(PenyewaanUnit::class, 'penyewaan_unit_id', 'id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
