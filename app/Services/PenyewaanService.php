<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\InspeksiUnit;
use App\Models\PaketBundling;
use App\Models\Penyewaan;
use App\Models\PenyewaanItem;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenyewaanService
{
    public const MAX_ACTIVE_RENTALS = 3;

    public function __construct(
        private readonly UnitBarangService $unitBarangService,
        private readonly SettingService $settingService,
        private readonly AvailabilityService $availabilityService,
        private readonly NotificationService $notificationService,
    ) {}

    public function maxActiveRentals(): int
    {
        return $this->settingService->maxActiveRentals();
    }

    /**
     * Create a new rental request (supports both Phase 1 single-item and Phase 2A multi-item + paket bundling),
     * with dynamic active quota validation, date-range overlap prevention (lockForUpdate), and locked financial snapshot.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $penyewa, array $data): Penyewaan
    {
        $created = DB::transaction(function () use ($penyewa, $data): Penyewaan {
            /** @var User $freshPenyewa */
            $freshPenyewa = User::query()
                ->where('id', $penyewa->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($freshPenyewa->isBlacklisted()) {
                $reason = $freshPenyewa->blacklist_alasan
                    ? " Alasan: {$freshPenyewa->blacklist_alasan}"
                    : '';

                throw ValidationException::withMessages([
                    'blacklist' => "Akun Anda sedang ditangguhkan / masuk daftar hitam dan tidak dapat mengajukan penyewaan baru.{$reason}",
                ]);
            }

            if ($this->settingService->requireKycForRental() && ! $freshPenyewa->isKycVerified()) {
                throw ValidationException::withMessages([
                    'kyc' => 'Verifikasi identitas (KYC) wajib berstatus terverifikasi sebelum mengajukan penyewaan. Silakan lengkapi KYC di halaman Profil Anda.',
                ]);
            }

            $maxActive = $this->maxActiveRentals();

            $activeCount = Penyewaan::query()
                ->where('id_penyewa', $penyewa->id)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $maxActive) {
                throw ValidationException::withMessages([
                    'kuota' => "Anda telah mencapai batas maksimal {$maxActive} transaksi penyewaan aktif.",
                ]);
            }

            $tglSewa = Carbon::parse((string) $data['tgl_sewa'])->startOfDay();
            $tglKembaliRencana = Carbon::parse((string) $data['tgl_kembali_rencana'])->startOfDay();
            $durasiHari = max(1, (int) $tglSewa->diffInDays($tglKembaliRencana));
            $startStr = $tglSewa->toDateString();
            $endStr = $tglKembaliRencana->toDateString();

            // Normalize direct items (multi-item or Phase 1 single-item fallback)
            /** @var array<int, array{barang_id: int, jumlah: int}> $rawDirectItems */
            $rawDirectItems = [];
            if (is_array($data['items'] ?? null) && count($data['items']) > 0) {
                foreach ($data['items'] as $entry) {
                    $barangId = (int) ($entry['barang_id'] ?? $entry['id_barang'] ?? 0);
                    $qty = (int) ($entry['jumlah'] ?? $entry['jumlah_sewa'] ?? 0);
                    if ($barangId > 0 && $qty > 0) {
                        $rawDirectItems[$barangId] = [
                            'barang_id' => $barangId,
                            'jumlah' => ($rawDirectItems[$barangId]['jumlah'] ?? 0) + $qty,
                        ];
                    }
                }
            } elseif (isset($data['id_barang'], $data['jumlah_sewa'])) {
                $barangId = (int) $data['id_barang'];
                $qty = (int) $data['jumlah_sewa'];
                if ($barangId > 0 && $qty > 0) {
                    $rawDirectItems[$barangId] = [
                        'barang_id' => $barangId,
                        'jumlah' => $qty,
                    ];
                }
            }

            // Normalize bundling packages
            /** @var array<int, array{paket_bundling_id: int, jumlah: int}> $rawPakets */
            $rawPakets = [];
            if (is_array($data['pakets'] ?? null) && count($data['pakets']) > 0) {
                foreach ($data['pakets'] as $entry) {
                    $paketId = (int) ($entry['paket_bundling_id'] ?? $entry['id_paket'] ?? 0);
                    $qty = (int) ($entry['jumlah'] ?? 1);
                    if ($paketId > 0 && $qty > 0) {
                        $rawPakets[$paketId] = [
                            'paket_bundling_id' => $paketId,
                            'jumlah' => ($rawPakets[$paketId]['jumlah'] ?? 0) + $qty,
                        ];
                    }
                }
            }

            if ($rawDirectItems === [] && $rawPakets === []) {
                throw ValidationException::withMessages([
                    'items' => 'Pilih minimal 1 alat atau paket bundling untuk disewa.',
                ]);
            }

            // Load active packages & collect all involved barang IDs
            $paketsById = collect();
            if ($rawPakets !== []) {
                $paketsById = PaketBundling::query()
                    ->with('items')
                    ->whereIn('id_paket', array_keys($rawPakets))
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id_paket');

                if ($paketsById->count() !== count($rawPakets)) {
                    throw ValidationException::withMessages([
                        'pakets' => 'Sebagian paket bundling tidak ditemukan atau sedang nonaktif.',
                    ]);
                }
            }

            /** @var array<int, int> $requiredQtyByBarang */
            $requiredQtyByBarang = [];
            foreach ($rawDirectItems as $item) {
                $requiredQtyByBarang[$item['barang_id']] = ($requiredQtyByBarang[$item['barang_id']] ?? 0) + $item['jumlah'];
            }
            foreach ($rawPakets as $paketEntry) {
                /** @var PaketBundling $paket */
                $paket = $paketsById->get($paketEntry['paket_bundling_id']);
                foreach ($paket->items as $pItem) {
                    $expandedQty = $pItem->jumlah * $paketEntry['jumlah'];
                    $requiredQtyByBarang[$pItem->barang_id] = ($requiredQtyByBarang[$pItem->barang_id] ?? 0) + $expandedQty;
                }
            }

            // Lock all involved barang & unit_barang rows in ascending order to prevent deadlocks & double-booking
            $sortedBarangIds = array_keys($requiredQtyByBarang);
            sort($sortedBarangIds);

            $barangsById = Barang::query()
                ->whereIn('id_barang', $sortedBarangIds)
                ->orderBy('id_barang')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_barang');

            if ($barangsById->count() !== count($sortedBarangIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Sebagian barang yang dipilih tidak ditemukan.',
                ]);
            }

            UnitBarang::query()
                ->whereIn('id_barang', $sortedBarangIds)
                ->lockForUpdate()
                ->get(['id_unit']);

            // Date-range overlap availability verification for every barang
            foreach ($requiredQtyByBarang as $barangId => $requestedQty) {
                /** @var Barang $barang */
                $barang = $barangsById->get($barangId);
                $availability = $this->availabilityService->getBarangAvailability($barang, $startStr, $endStr);

                if ($requestedQty > $availability['available_qty']) {
                    throw ValidationException::withMessages([
                        'jumlah_sewa' => "Stok tersedia untuk {$barang->nama_barang} pada tanggal {$startStr} s/d {$endStr} hanya {$availability['available_qty']} unit (diminta {$requestedQty} unit).",
                    ]);
                }
            }

            // Build line items and calculate exact totals
            /** @var array<int, array{barang_id: int, paket_bundling_id: int|null, nama_paket_snapshot: string|null, jumlah: int, tarif_harian_snapshot: float, subtotal: float}> $itemPayloads */
            $itemPayloads = [];
            $totalBiayaSewa = 0.0;
            $totalJumlahSewa = 0;

            foreach ($rawDirectItems as $direct) {
                /** @var Barang $barang */
                $barang = $barangsById->get($direct['barang_id']);
                $tarifHarian = (float) $barang->tarif_sewa_harian;
                $subtotal = round($durasiHari * $direct['jumlah'] * $tarifHarian, 2);

                $itemPayloads[] = [
                    'barang_id' => $barang->id_barang,
                    'paket_bundling_id' => null,
                    'nama_paket_snapshot' => null,
                    'jumlah' => $direct['jumlah'],
                    'tarif_harian_snapshot' => $tarifHarian,
                    'subtotal' => $subtotal,
                ];

                $totalBiayaSewa = round($totalBiayaSewa + $subtotal, 2);
                $totalJumlahSewa += $direct['jumlah'];
            }

            foreach ($rawPakets as $paketEntry) {
                /** @var PaketBundling $paket */
                $paket = $paketsById->get($paketEntry['paket_bundling_id']);
                $paketQty = $paketEntry['jumlah'];
                $paketTotal = round($durasiHari * $paketQty * (float) $paket->harga_paket_per_hari, 2);

                // Compute proportional weight based on normal daily rates to allocate bundle discount cleanly
                $normalWeightSum = 0.0;
                foreach ($paket->items as $pItem) {
                    /** @var Barang $b */
                    $b = $barangsById->get($pItem->barang_id);
                    $normalWeightSum += ((float) $b->tarif_sewa_harian * $pItem->jumlah);
                }

                $allocatedSum = 0.0;
                $itemsList = $paket->items->values();
                $lastIdx = $itemsList->count() - 1;

                foreach ($itemsList as $idx => $pItem) {
                    /** @var Barang $b */
                    $b = $barangsById->get($pItem->barang_id);
                    $lineQty = $pItem->jumlah * $paketQty;

                    if ($idx === $lastIdx) {
                        $lineSubtotal = round($paketTotal - $allocatedSum, 2);
                    } elseif ($normalWeightSum > 0.0) {
                        $ratio = ((float) $b->tarif_sewa_harian * $pItem->jumlah) / $normalWeightSum;
                        $lineSubtotal = round($paketTotal * $ratio, 2);
                    } else {
                        $lineSubtotal = round($paketTotal / max(1, $itemsList->count()), 2);
                    }

                    $allocatedSum = round($allocatedSum + $lineSubtotal, 2);
                    $effectiveDailyRate = $lineQty > 0 ? round($lineSubtotal / ($durasiHari * $lineQty), 2) : 0.0;

                    $itemPayloads[] = [
                        'barang_id' => $b->id_barang,
                        'paket_bundling_id' => $paket->id_paket,
                        'nama_paket_snapshot' => $paketQty > 1
                            ? "{$paket->nama_paket} (×{$paketQty})"
                            : $paket->nama_paket,
                        'jumlah' => $lineQty,
                        'tarif_harian_snapshot' => $effectiveDailyRate,
                        'subtotal' => $lineSubtotal,
                    ];

                    $totalJumlahSewa += $lineQty;
                }

                $totalBiayaSewa = round($totalBiayaSewa + $paketTotal, 2);
            }

            $rawMetode = (string) ($data['metode_pembayaran'] ?? 'tunai');
            $metodePembayaran = in_array($rawMetode, ['tunai', 'transfer', 'qris'], true)
                ? $rawMetode
                : 'tunai';

            $primaryBarangId = $itemPayloads[0]['barang_id'];
            $kodeTransaksi = $this->generateKodeTransaksi();

            $penyewaan = Penyewaan::query()->create([
                'kode_transaksi' => $kodeTransaksi,
                'id_penyewa' => $penyewa->id,
                'id_petugas' => null,
                'id_barang' => $primaryBarangId,
                'jumlah_sewa' => $totalJumlahSewa,
                'tgl_sewa' => $startStr,
                'tgl_kembali_rencana' => $endStr,
                'durasi_hari' => $durasiHari,
                'total_biaya_sewa' => $totalBiayaSewa,
                'status_pembayaran' => 'belum_bayar',
                'metode_pembayaran' => $metodePembayaran,
                'bukti_bayar_path' => null,
                'status_verifikasi_bayar' => 'belum_upload',
                'catatan_verifikasi_bayar' => null,
                'jenis_jaminan' => 'tanpa_jaminan',
                'nominal_deposit' => 0.00,
                'status_deposit' => 'tidak_ada',
                'denda_kerusakan' => 0.00,
                'status' => 'menunggu',
                'keperluan' => trim((string) $data['keperluan']),
                'catatan_penolakan' => null,
            ]);

            foreach ($itemPayloads as $payload) {
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $penyewaan->id_penyewaan,
                    ...$payload,
                ]);
            }

            return $penyewaan->load('items.barang');
        });

        $this->notificationService->notifyNewRental($created);

        return $created;
    }

    /**
     * Approve a pending rental request (single or multi-item), hand over scanned physical units,
     * and optionally record deposit/collateral and before-handover unit inspections.
     *
     * @param  array<int, int|string>  $unitIds
     * @param  array{jenis_jaminan?: string|null, nominal_deposit?: int|float|string|null}  $depositData
     * @param  array<int, array<string, mixed>>  $inspeksiData
     */
    public function approve(
        Penyewaan $penyewaan,
        User $petugas,
        array $unitIds,
        string $statusPembayaran = 'belum_bayar',
        array $depositData = [],
        array $inspeksiData = [],
    ): Penyewaan {
        $approved = DB::transaction(function () use ($penyewaan, $petugas, $unitIds, $statusPembayaran, $depositData, $inspeksiData): Penyewaan {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->with('items')
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu yang dapat disetujui.',
                ]);
            }

            // Build required qty per barang_id (supports multi-item penyewaan_items & legacy Phase 1 rows)
            /** @var array<int, int> $qtyByBarang */
            $qtyByBarang = [];
            if ($lockedPenyewaan->items->isNotEmpty()) {
                foreach ($lockedPenyewaan->items as $item) {
                    $qtyByBarang[$item->barang_id] = ($qtyByBarang[$item->barang_id] ?? 0) + (int) $item->jumlah;
                }
            } else {
                $qtyByBarang[$lockedPenyewaan->id_barang] = (int) $lockedPenyewaan->jumlah_sewa;
            }

            $sortedBarangIds = array_keys($qtyByBarang);
            sort($sortedBarangIds);

            $barangsById = Barang::query()
                ->whereIn('id_barang', $sortedBarangIds)
                ->orderBy('id_barang')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_barang');

            $requiredUnitQtyByBarang = [];
            $totalRequiredPhysicalUnits = 0;
            $boksQtyByBarang = [];

            foreach ($qtyByBarang as $barangId => $qty) {
                /** @var Barang $barang */
                $barang = $barangsById->get($barangId);
                if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
                    $requiredUnitQtyByBarang[$barangId] = $qty;
                    $totalRequiredPhysicalUnits += $qty;
                } else {
                    $boksQtyByBarang[$barangId] = $qty;
                }
            }

            if ($totalRequiredPhysicalUnits > 0) {
                $uniqueUnitIds = array_values(array_unique(array_map('intval', $unitIds)));

                if (count($uniqueUnitIds) !== $totalRequiredPhysicalUnits) {
                    throw ValidationException::withMessages([
                        'unit_ids' => "Jumlah unit fisik yang dipindai harus tepat {$totalRequiredPhysicalUnits} unit.",
                    ]);
                }

                $units = UnitBarang::query()
                    ->whereIn('id_unit', $uniqueUnitIds)
                    ->lockForUpdate()
                    ->get();

                if ($units->count() !== $totalRequiredPhysicalUnits) {
                    throw ValidationException::withMessages([
                        'unit_ids' => 'Sebagian unit yang dipilih tidak ditemukan atau telah dihapus.',
                    ]);
                }

                $scannedCountByBarang = [];
                foreach ($units as $unit) {
                    if (! isset($requiredUnitQtyByBarang[$unit->id_barang])) {
                        throw ValidationException::withMessages([
                            'unit_ids' => "Unit {$unit->kode_aset} tidak termasuk dalam daftar barang pada transaksi ini.",
                        ]);
                    }

                    if ($unit->status_unit !== 'tersedia') {
                        throw ValidationException::withMessages([
                            'unit_ids' => "Unit {$unit->kode_aset} sedang tidak tersedia (status: {$unit->status_unit}) atau baru saja diproses oleh transaksi lain.",
                        ]);
                    }

                    $scannedCountByBarang[$unit->id_barang] = ($scannedCountByBarang[$unit->id_barang] ?? 0) + 1;
                }

                foreach ($requiredUnitQtyByBarang as $barangId => $expectedQty) {
                    $actualQty = $scannedCountByBarang[$barangId] ?? 0;
                    if ($actualQty !== $expectedQty) {
                        /** @var Barang $barang */
                        $barang = $barangsById->get($barangId);
                        throw ValidationException::withMessages([
                            'unit_ids' => "Barang {$barang->nama_barang} membutuhkan tepat {$expectedQty} unit fisik (terpindai {$actualQty} unit).",
                        ]);
                    }
                }

                $inspeksiByUnitId = [];
                foreach ($inspeksiData as $row) {
                    if (isset($row['id_unit'])) {
                        $inspeksiByUnitId[(int) $row['id_unit']] = $row;
                    }
                }

                foreach ($units as $unit) {
                    $inspeksiRow = $inspeksiByUnitId[$unit->id_unit] ?? null;
                    $kondisiKeluar = is_string($inspeksiRow['kondisi'] ?? null) && trim($inspeksiRow['kondisi']) !== ''
                        ? trim($inspeksiRow['kondisi'])
                        : $unit->kondisi_fisik;

                    $pivot = PenyewaanUnit::query()->create([
                        'id_penyewaan' => $lockedPenyewaan->id_penyewaan,
                        'id_unit' => $unit->id_unit,
                        'kondisi_keluar' => $kondisiKeluar,
                        'kondisi_kembali' => null,
                        'catatan_unit' => null,
                    ]);

                    if ($inspeksiRow !== null) {
                        $fotoPath = null;
                        $uploadedFoto = $inspeksiRow['foto'] ?? null;
                        if ($uploadedFoto instanceof UploadedFile) {
                            $ext = strtolower($uploadedFoto->getClientOriginalExtension() ?: $uploadedFoto->extension() ?: 'jpg');
                            $filename = 'before_'.$pivot->id.'_'.Str::uuid()->toString().'.'.$ext;
                            $stored = $uploadedFoto->storeAs('inspeksi', $filename, 'public');
                            $fotoPath = is_string($stored) ? $stored : null;
                        }

                        $checklist = $this->normalizeChecklist($inspeksiRow['checklist'] ?? null);
                        $catatan = is_string($inspeksiRow['catatan'] ?? null) && trim($inspeksiRow['catatan']) !== ''
                            ? trim($inspeksiRow['catatan'])
                            : null;

                        InspeksiUnit::query()->create([
                            'penyewaan_unit_id' => $pivot->id,
                            'tipe' => 'serah_terima',
                            'checklist_kelengkapan' => $checklist,
                            'kondisi' => $kondisiKeluar,
                            'catatan' => $catatan,
                            'foto_path' => $fotoPath,
                            'petugas_id' => $petugas->id,
                        ]);
                    }

                    $unit->update([
                        'status_unit' => 'dipinjam',
                    ]);
                }

                foreach (array_keys($requiredUnitQtyByBarang) as $barangId) {
                    /** @var Barang $barang */
                    $barang = $barangsById->get($barangId);
                    $this->unitBarangService->syncBarangStock($barang);
                }
            }

            foreach ($boksQtyByBarang as $barangId => $qty) {
                /** @var Barang $barang */
                $barang = $barangsById->get($barangId);
                if ($barang->stok_tersedia < $qty) {
                    throw ValidationException::withMessages([
                        'unit_ids' => "Stok tersedia untuk {$barang->nama_barang} tidak mencukupi ({$barang->stok_tersedia} tersisa).",
                    ]);
                }

                $barang->update([
                    'stok_tersedia' => max(0, $barang->stok_tersedia - $qty),
                ]);
            }

            $updates = [
                'id_petugas' => $petugas->id,
                'status' => 'disetujui',
                'status_pembayaran' => in_array($statusPembayaran, ['belum_bayar', 'lunas'], true) ? $statusPembayaran : 'belum_bayar',
            ];

            if (isset($depositData['jenis_jaminan']) && in_array($depositData['jenis_jaminan'], ['tanpa_jaminan', 'ktp_sim', 'deposit_uang'], true)) {
                $jenisJaminan = $depositData['jenis_jaminan'];
                $nominalDeposit = $jenisJaminan === 'deposit_uang'
                    ? max(0.0, round((float) ($depositData['nominal_deposit'] ?? 0), 2))
                    : 0.0;

                $updates['jenis_jaminan'] = $jenisJaminan;
                $updates['nominal_deposit'] = $nominalDeposit;
                $updates['status_deposit'] = $jenisJaminan === 'tanpa_jaminan' ? 'tidak_ada' : 'ditahan';
            }

            $lockedPenyewaan->update($updates);

            return $lockedPenyewaan->refresh();
        });

        $this->notificationService->notifyRentalApproved($approved);

        return $approved;
    }

    /**
     * Reject a pending rental request with a mandatory rejection reason.
     */
    public function reject(Penyewaan $penyewaan, User $petugas, string $catatanPenolakan): Penyewaan
    {
        $rejected = DB::transaction(function () use ($penyewaan, $petugas, $catatanPenolakan): Penyewaan {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $lockedPenyewaan->update([
                'id_petugas' => $petugas->id,
                'status' => 'ditolak',
                'catatan_penolakan' => trim($catatanPenolakan),
            ]);

            return $lockedPenyewaan->refresh();
        });

        $this->notificationService->notifyRentalRejected($rejected);

        return $rejected;
    }

    /**
     * Update rental payment status (belum_bayar / lunas).
     */
    public function updatePaymentStatus(Penyewaan $penyewaan, string $statusPembayaran): Penyewaan
    {
        return DB::transaction(function () use ($penyewaan, $statusPembayaran): Penyewaan {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status === 'ditolak') {
                throw ValidationException::withMessages([
                    'status_pembayaran' => 'Transaksi yang sudah ditolak tidak dapat diubah status pembayarannya.',
                ]);
            }

            $lockedPenyewaan->update([
                'status_pembayaran' => $statusPembayaran,
            ]);

            return $lockedPenyewaan->refresh();
        });
    }

    /**
     * Store private payment proof file on disk `local` (`storage/app/private/bukti_bayar/`).
     */
    public function uploadBuktiBayar(
        Penyewaan $penyewaan,
        User $penyewa,
        UploadedFile $file,
        ?string $metodePembayaran = null,
    ): Penyewaan {
        $updated = DB::transaction(function () use ($penyewaan, $penyewa, $file, $metodePembayaran): Penyewaan {
            /** @var Penyewaan $locked */
            $locked = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->id_penyewa !== $penyewa->id) {
                throw ValidationException::withMessages([
                    'bukti_bayar' => 'Anda tidak berhak mengunggah bukti bayar untuk transaksi ini.',
                ]);
            }

            if ($locked->status === 'ditolak') {
                throw ValidationException::withMessages([
                    'bukti_bayar' => 'Bukti bayar tidak dapat diunggah untuk transaksi yang ditolak.',
                ]);
            }

            if ($locked->status_verifikasi_bayar === 'terverifikasi') {
                throw ValidationException::withMessages([
                    'bukti_bayar' => 'Pembayaran untuk transaksi ini sudah terverifikasi lunas.',
                ]);
            }

            if (is_string($locked->bukti_bayar_path) && $locked->bukti_bayar_path !== '') {
                Storage::disk('local')->delete($locked->bukti_bayar_path);
            }

            $storedPath = $file->store('bukti_bayar', 'local');

            $updates = [
                'bukti_bayar_path' => $storedPath,
                'status_verifikasi_bayar' => 'menunggu',
                'catatan_verifikasi_bayar' => null,
            ];

            if ($metodePembayaran !== null && in_array($metodePembayaran, ['tunai', 'transfer', 'qris'], true)) {
                $updates['metode_pembayaran'] = $metodePembayaran;
            }

            $locked->update($updates);

            return $locked->refresh();
        });

        $this->notificationService->notifyPaymentProofUploaded($updated);

        return $updated;
    }

    /**
     * Verify or reject uploaded payment proof by Petugas/Admin.
     */
    public function verifyBuktiBayar(
        Penyewaan $penyewaan,
        User $petugas,
        string $keputusan,
        ?string $catatan = null,
    ): Penyewaan {
        $verified = DB::transaction(function () use ($penyewaan, $petugas, $keputusan, $catatan): Penyewaan {
            /** @var Penyewaan $locked */
            $locked = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'ditolak') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Transaksi yang ditolak tidak dapat diverifikasi pembayarannya.',
                ]);
            }

            if ($keputusan === 'ditolak' && ($catatan === null || trim($catatan) === '')) {
                throw ValidationException::withMessages([
                    'catatan_verifikasi_bayar' => 'Alasan penolakan bukti bayar wajib diisi.',
                ]);
            }

            $updates = [
                'status_verifikasi_bayar' => $keputusan,
                'catatan_verifikasi_bayar' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'status_pembayaran' => $keputusan === 'terverifikasi' ? 'lunas' : 'belum_bayar',
            ];

            if ($locked->id_petugas === null) {
                $updates['id_petugas'] = $petugas->id;
            }

            $locked->update($updates);

            return $locked->refresh();
        });

        $this->notificationService->notifyPaymentVerified($verified, $keputusan === 'terverifikasi');

        return $verified;
    }

    /**
     * Record or update collateral / deposit information for a rental transaction.
     *
     * @param  array{jenis_jaminan: string, nominal_deposit?: int|float|string|null, status_deposit: string}  $data
     */
    public function updateDeposit(Penyewaan $penyewaan, array $data): Penyewaan
    {
        return DB::transaction(function () use ($penyewaan, $data): Penyewaan {
            /** @var Penyewaan $locked */
            $locked = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'ditolak') {
                throw ValidationException::withMessages([
                    'jenis_jaminan' => 'Jaminan/deposit tidak dapat diubah untuk transaksi yang ditolak.',
                ]);
            }

            $jenis = $data['jenis_jaminan'];
            $nominal = $jenis === 'deposit_uang'
                ? max(0.0, round((float) ($data['nominal_deposit'] ?? 0), 2))
                : 0.0;
            $statusDeposit = $jenis === 'tanpa_jaminan' ? 'tidak_ada' : $data['status_deposit'];

            $locked->update([
                'jenis_jaminan' => $jenis,
                'nominal_deposit' => $nominal,
                'status_deposit' => $statusDeposit,
            ]);

            return $locked->refresh();
        });
    }

    private function generateKodeTransaksi(): string
    {
        $datePrefix = 'SWA-'.now()->format('Ymd').'-';

        $latest = Penyewaan::query()
            ->where('kode_transaksi', 'like', $datePrefix.'%')
            ->orderByDesc('id_penyewaan')
            ->lockForUpdate()
            ->value('kode_transaksi');

        $nextNumber = 1;
        if (is_string($latest)) {
            $suffix = substr($latest, strlen($datePrefix));
            if (ctype_digit($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        return $datePrefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return list<array{item: string, ada: bool}>|null
     */
    private function normalizeChecklist(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $result = [];
        foreach ($raw as $entry) {
            if (! is_array($entry) || ! isset($entry['item']) || ! is_string($entry['item'])) {
                continue;
            }
            $label = trim($entry['item']);
            if ($label !== '') {
                $result[] = [
                    'item' => $label,
                    'ada' => (bool) ($entry['ada'] ?? false),
                ];
            }
        }

        return $result !== [] ? $result : null;
    }
}
