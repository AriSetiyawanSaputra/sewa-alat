<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_pengembalian
 * @property int $id_penyewaan
 * @property int $id_petugas
 * @property Carbon $tgl_kembali
 * @property int $hari_terlambat
 * @property string $total_denda
 * @property string $status_denda
 * @property string|null $catatan_pengembalian
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Pengembalian extends Model
{
    protected $table = 'pengembalian';

    protected $primaryKey = 'id_pengembalian';

    protected $fillable = [
        'id_penyewaan',
        'id_petugas',
        'tgl_kembali',
        'hari_terlambat',
        'total_denda',
        'status_denda',
        'catatan_pengembalian',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_penyewaan' => 'integer',
            'id_petugas' => 'integer',
            'tgl_kembali' => 'date',
            'hari_terlambat' => 'integer',
            'total_denda' => 'decimal:2',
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
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }
}
