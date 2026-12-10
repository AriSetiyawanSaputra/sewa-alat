<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingService
{
    /**
     * @var array<string, array{default: string|null, group: string}>
     */
    public const DEFINITIONS = [
        'nama_toko' => ['default' => 'SewaAlat Pro Rental', 'group' => 'toko'],
        'tagline_toko' => ['default' => 'Platform Penyewaan & Pelacakan Aset QR Code', 'group' => 'toko'],
        'logo_toko_path' => ['default' => null, 'group' => 'toko'],
        'alamat_gudang' => ['default' => 'Jl. Kemang Raya No. 45, Jakarta Selatan', 'group' => 'toko'],
        'no_whatsapp' => ['default' => '6281234567890', 'group' => 'toko'],
        'jam_operasional' => ['default' => 'Senin–Minggu, 08.00–20.00 WIB', 'group' => 'toko'],
        'nama_bank' => ['default' => 'Bank BCA', 'group' => 'pembayaran'],
        'nomor_rekening' => ['default' => '1234567890', 'group' => 'pembayaran'],
        'atas_nama_rekening' => ['default' => 'PT SewaAlat Indonesia', 'group' => 'pembayaran'],
        'qris_image_path' => ['default' => null, 'group' => 'pembayaran'],
        'max_active_rentals' => ['default' => '3', 'group' => 'operasional'],
        'require_kyc_for_rental' => ['default' => '0', 'group' => 'operasional'],
        'footer_struk' => [
            'default' => 'Terima kasih telah menyewa di SewaAlat. Harap kembalikan peralatan tepat waktu dalam kondisi lengkap & baik.',
            'group' => 'operasional',
        ],
    ];

    /**
     * Return all settings merged with defaults.
     *
     * @return array<string, string|null>
     */
    public function all(): array
    {
        $stored = Setting::getAllCached();
        $result = [];

        foreach (self::DEFINITIONS as $key => $meta) {
            $val = $stored[$key] ?? null;
            $result[$key] = ($val !== null && $val !== '') ? $val : $meta['default'];
        }

        return $result;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        return $default;
    }

    public function maxActiveRentals(): int
    {
        $raw = (int) $this->get('max_active_rentals', 3);

        return max(1, min(50, $raw));
    }

    public function requireKycForRental(): bool
    {
        return filter_var($this->get('require_kyc_for_rental', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Safe public settings payload shared to Inertia & PDF templates.
     *
     * @return array{
     *     nama_toko: string,
     *     tagline_toko: string,
     *     logo_url: string|null,
     *     alamat_gudang: string,
     *     no_whatsapp: string,
     *     jam_operasional: string,
     *     nama_bank: string,
     *     nomor_rekening: string,
     *     atas_nama_rekening: string,
     *     qris_url: string|null,
     *     max_active_rentals: int,
     *     require_kyc_for_rental: bool,
     *     footer_struk: string,
     * }
     */
    public function publicSettings(): array
    {
        $all = $this->all();

        $logoPath = $all['logo_toko_path'];
        $qrisPath = $all['qris_image_path'];

        return [
            'nama_toko' => (string) ($all['nama_toko'] ?? 'SewaAlat Pro Rental'),
            'tagline_toko' => (string) ($all['tagline_toko'] ?? ''),
            'logo_url' => is_string($logoPath) && $logoPath !== '' ? Storage::disk('public')->url($logoPath) : null,
            'alamat_gudang' => (string) ($all['alamat_gudang'] ?? ''),
            'no_whatsapp' => (string) ($all['no_whatsapp'] ?? ''),
            'jam_operasional' => (string) ($all['jam_operasional'] ?? ''),
            'nama_bank' => (string) ($all['nama_bank'] ?? ''),
            'nomor_rekening' => (string) ($all['nomor_rekening'] ?? ''),
            'atas_nama_rekening' => (string) ($all['atas_nama_rekening'] ?? ''),
            'qris_url' => is_string($qrisPath) && $qrisPath !== '' ? Storage::disk('public')->url($qrisPath) : null,
            'max_active_rentals' => $this->maxActiveRentals(),
            'require_kyc_for_rental' => $this->requireKycForRental(),
            'footer_struk' => (string) ($all['footer_struk'] ?? ''),
        ];
    }

    /**
     * Update store settings, handling public disk logo & QRIS uploads safely.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(
        array $data,
        ?UploadedFile $logo = null,
        ?UploadedFile $qris = null,
        bool $hapusLogo = false,
        bool $hapusQris = false,
    ): array {
        return DB::transaction(function () use ($data, $logo, $qris, $hapusLogo, $hapusQris): array {
            $textKeys = [
                'nama_toko',
                'tagline_toko',
                'alamat_gudang',
                'no_whatsapp',
                'jam_operasional',
                'nama_bank',
                'nomor_rekening',
                'atas_nama_rekening',
                'max_active_rentals',
                'require_kyc_for_rental',
                'footer_struk',
            ];

            foreach ($textKeys as $key) {
                if (! array_key_exists($key, $data)) {
                    continue;
                }

                if ($key === 'require_kyc_for_rental') {
                    $value = filter_var($data[$key], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
                } else {
                    $value = $data[$key] !== null ? trim((string) $data[$key]) : null;
                }
                $this->upsertSetting($key, $value);
            }

            $currentLogo = Setting::query()->where('key', 'logo_toko_path')->value('value');
            if ($logo !== null) {
                if (is_string($currentLogo) && $currentLogo !== '') {
                    Storage::disk('public')->delete($currentLogo);
                }
                $newLogoPath = $logo->store('settings', 'public');
                $this->upsertSetting('logo_toko_path', $newLogoPath);
            } elseif ($hapusLogo && is_string($currentLogo) && $currentLogo !== '') {
                Storage::disk('public')->delete($currentLogo);
                $this->upsertSetting('logo_toko_path', null);
            }

            $currentQris = Setting::query()->where('key', 'qris_image_path')->value('value');
            if ($qris !== null) {
                if (is_string($currentQris) && $currentQris !== '') {
                    Storage::disk('public')->delete($currentQris);
                }
                $newQrisPath = $qris->store('settings', 'public');
                $this->upsertSetting('qris_image_path', $newQrisPath);
            } elseif ($hapusQris && is_string($currentQris) && $currentQris !== '') {
                Storage::disk('public')->delete($currentQris);
                $this->upsertSetting('qris_image_path', null);
            }

            Setting::clearCache();

            return $this->publicSettings();
        });
    }

    public function seedDefaults(): void
    {
        foreach (self::DEFINITIONS as $key => $meta) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'value' => $meta['default'],
                    'group' => $meta['group'],
                ],
            );
        }

        Setting::clearCache();
    }

    private function upsertSetting(string $key, ?string $value): void
    {
        $group = self::DEFINITIONS[$key]['group'] ?? 'toko';

        $setting = Setting::query()->firstOrNew(['key' => $key]);
        $setting->group = $group;
        $setting->value = $value;
        $setting->save();
    }
}
