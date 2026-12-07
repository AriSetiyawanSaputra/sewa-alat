<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScannerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Petugas/Scanner/QuickScan');
    }

    /**
     * Instant JSON unit lookup by kode_aset for QR scanner validation.
     */
    public function lookup(Request $request, string $kodeAset): JsonResponse
    {
        $normalizedCode = strtoupper(trim($kodeAset));

        $unit = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,tarif_sewa_harian,denda_per_hari',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            ])
            ->where('kode_aset', $normalizedCode)
            ->first();

        if ($unit === null) {
            return response()->json([
                'found' => false,
                'message' => "Kode aset {$normalizedCode} tidak ditemukan di database.",
            ], 404);
        }

        $activeLoan = PenyewaanUnit::query()
            ->with([
                'penyewaan:id_penyewaan,kode_transaksi,id_penyewa,tgl_sewa,tgl_kembali_rencana,status,status_pembayaran',
                'penyewaan.penyewa:id,name,no_hp',
            ])
            ->where('id_unit', $unit->id_unit)
            ->whereHas('penyewaan', fn ($q) => $q->where('status', 'disetujui'))
            ->latest('id')
            ->first();

        $barang = $unit->barang;
        $kategori = $barang?->kategori;
        $activePenyewaan = $activeLoan?->penyewaan;

        return response()->json([
            'found' => true,
            'unit' => [
                'id_unit' => $unit->id_unit,
                'id_barang' => $unit->id_barang,
                'kode_aset' => $unit->kode_aset,
                'nomor_seri' => $unit->nomor_seri,
                'lokasi_gudang' => $unit->lokasi_gudang,
                'kode_rak' => $unit->kode_rak,
                'status_unit' => $unit->status_unit,
                'kondisi_fisik' => $unit->kondisi_fisik,
                'foto_awal_url' => $unit->foto_awal !== null ? '/storage/'.$unit->foto_awal : null,
                'barang' => $barang !== null ? [
                    'id_barang' => $barang->id_barang,
                    'nama_barang' => $barang->nama_barang,
                    'merk_model' => $barang->merk_model,
                    'tarif_sewa_harian' => $barang->tarif_sewa_harian,
                    'denda_per_hari' => $barang->denda_per_hari,
                    'kategori' => $kategori !== null ? [
                        'kode_kategori' => $kategori->kode_kategori,
                        'nama_kategori' => $kategori->nama_kategori,
                        'kode_warna' => $kategori->kode_warna,
                    ] : null,
                ] : null,
            ],
            'active_penyewaan' => $activePenyewaan !== null ? [
                'id_penyewaan' => $activePenyewaan->id_penyewaan,
                'kode_transaksi' => $activePenyewaan->kode_transaksi,
                'tgl_sewa' => $activePenyewaan->tgl_sewa->toDateString(),
                'tgl_kembali_rencana' => $activePenyewaan->tgl_kembali_rencana->toDateString(),
                'status_pembayaran' => $activePenyewaan->status_pembayaran,
                'penyewa' => $activePenyewaan->penyewa !== null ? [
                    'name' => $activePenyewaan->penyewa->name,
                    'no_hp' => $activePenyewaan->penyewa->no_hp,
                ] : null,
            ] : null,
        ]);
    }
}
