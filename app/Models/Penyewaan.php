<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id_penyewaan
 * @property string $kode_transaksi
 * @property int $id_penyewa
 * @property int|null $id_petugas
 * @property int $id_barang
 * @property int $jumlah_sewa
 * @property Carbon $tgl_sewa
 * @property Carbon $tgl_kembali_rencana
 * @property int $durasi_hari
 * @property string $total_biaya_sewa
 * @property string $status_pembayaran
 * @property string $metode_pembayaran
 * @property string|null $bukti_bayar_path
 * @property string $status_verifikasi_bayar
 * @property string|null $catatan_verifikasi_bayar
 * @property string $jenis_jaminan
 * @property string $nominal_deposit
 * @property string $status_deposit
 * @property string $denda_kerusakan
 * @property string $status
 * @property bool $is_overdue
 * @property Carbon|null $overdue_notified_date
 * @property string $keperluan
 * @property string|null $catatan_penolakan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Penyewaan extends Model
{
    protected $table = 'penyewaan';

    protected $primaryKey = 'id_penyewaan';

    protected $fillable = [
        'kode_transaksi',
        'id_penyewa',
        'id_petugas',
        'id_barang',
        'jumlah_sewa',
        'tgl_sewa',
        'tgl_kembali_rencana',
        'durasi_hari',
        'total_biaya_sewa',
        'status_pembayaran',
        'metode_pembayaran',
        'bukti_bayar_path',
        'status_verifikasi_bayar',
        'catatan_verifikasi_bayar',
        'jenis_jaminan',
        'nominal_deposit',
        'status_deposit',
        'denda_kerusakan',
        'status',
        'is_overdue',
        'overdue_notified_date',
        'keperluan',
        'catatan_penolakan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_penyewa' => 'integer',
            'id_petugas' => 'integer',
            'id_barang' => 'integer',
            'jumlah_sewa' => 'integer',
            'tgl_sewa' => 'date',
            'tgl_kembali_rencana' => 'date',
            'durasi_hari' => 'integer',
            'total_biaya_sewa' => 'decimal:2',
            'nominal_deposit' => 'decimal:2',
            'denda_kerusakan' => 'decimal:2',
            'is_overdue' => 'boolean',
            'overdue_notified_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyewa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penyewa');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    /**
     * @return HasMany<PenyewaanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PenyewaanItem::class, 'penyewaan_id', 'id_penyewaan');
    }

    /**
     * @return HasMany<PenyewaanUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(PenyewaanUnit::class, 'id_penyewaan', 'id_penyewaan');
    }

    /**
     * @return BelongsToMany<UnitBarang, $this>
     */
    public function unitBarang(): BelongsToMany
    {
        return $this->belongsToMany(UnitBarang::class, 'penyewaan_unit', 'id_penyewaan', 'id_unit')
            ->withPivot(['kondisi_keluar', 'kondisi_kembali', 'catatan_unit'])
            ->withTimestamps();
    }

    /**
     * @return HasOne<Pengembalian, $this>
     */
    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'id_penyewaan', 'id_penyewaan');
    }
}
