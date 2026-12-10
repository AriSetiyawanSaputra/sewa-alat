<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Calendar, MapPin, PackageCheck, User as UserIcon } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import QrScanner from '@/components/QrScanner.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { unitLookup } from '@/routes/petugas';
import { show as pengembalianShow } from '@/routes/petugas/pengembalian';
import { formatTanggal } from '@/utils/format';

type LookupResponse = {
    found: boolean;
    message?: string;
    unit?: {
        id_unit: number;
        kode_aset: string;
        nomor_seri: string | null;
        lokasi_gudang: string;
        kode_rak: string | null;
        status_unit: string;
        kondisi_fisik: string;
        foto_awal_url: string | null;
        barang: {
            nama_barang: string;
            merk_model: string | null;
            tarif_sewa_harian: string;
            denda_per_hari: string;
            kategori: {
                kode_kategori: string;
                nama_kategori: string;
                kode_warna: string;
            } | null;
        } | null;
    };
    active_penyewaan?: {
        id_penyewaan: number;
        kode_transaksi: string;
        tgl_sewa: string;
        tgl_kembali_rencana: string;
        status_pembayaran: string;
        penyewa: {
            name: string;
            no_hp: string | null;
        } | null;
    } | null;
};

defineOptions({
    layout: {
        title: 'Quick Scan QR',
    },
});

const scannerRef = ref<InstanceType<typeof QrScanner> | null>(null);
const loading = ref(false);
const result = ref<LookupResponse | null>(null);
const scanFeedbackStatus = ref<'idle' | 'success' | 'error'>('idle');
const scanFeedbackMessage = ref<string | null>(null);

async function handleScan(kodeAset: string): Promise<void> {
    if (loading.value) {
        return;
    }

    loading.value = true;

    try {
        const response = await fetch(unitLookup.url(kodeAset), {
            headers: { Accept: 'application/json' },
        });
        const data = (await response.json()) as LookupResponse;

        if (!response.ok || !data.found || !data.unit) {
            const msg =
                data.message ?? `Kode aset ${kodeAset} tidak ditemukan.`;
            scannerRef.value?.playErrorFeedback();
            result.value = null;
            scanFeedbackStatus.value = 'error';
            scanFeedbackMessage.value = msg;
            toast.error(msg);
            return;
        }

        result.value = data;
        const okMsg = `Detail unit ${data.unit.kode_aset} berhasil dimuat.`;
        scanFeedbackStatus.value = 'success';
        scanFeedbackMessage.value = okMsg;
        toast.success(okMsg);
    } catch {
        const msg = 'Gagal menghubungi server lookup unit.';
        scannerRef.value?.playErrorFeedback();
        scanFeedbackStatus.value = 'error';
        scanFeedbackMessage.value = msg;
        toast.error(msg);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <Head title="Quick Scan QR" />

    <div class="flex flex-col gap-4">
        <section
            class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <div>
                <h1 class="text-base font-bold text-slate-900">
                    Cek Detail Unit Fisik Instan
                </h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Pindai QR Code pada stiker alat atau ketik kode aset manual
                    untuk melihat status, lokasi rak, dan transaksi aktif.
                </p>
            </div>

            <QrScanner
                ref="scannerRef"
                manual-placeholder="Ketik kode aset (mis. CAM-0001)"
                manual-button-label="Cek"
                :disabled="loading"
                :feedback-status="scanFeedbackStatus"
                :feedback-message="scanFeedbackMessage"
                @scan="handleScan"
            />
        </section>

        <!-- Lookup Result Card -->
        <section
            v-if="result?.unit"
            class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs"
        >
            <div
                class="h-2 w-full"
                :style="{
                    backgroundColor:
                        result.unit.barang?.kategori?.kode_warna ?? '#2563EB',
                }"
            />
            <div class="space-y-4 p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <AssetCodeTag
                            :code="result.unit.kode_aset"
                            :color-hex="
                                result.unit.barang?.kategori?.kode_warna
                            "
                        />
                        <h2 class="text-base font-bold text-slate-900">
                            {{ result.unit.barang?.nama_barang ?? '-' }}
                        </h2>
                        <p class="text-xs text-slate-500">
                            {{ result.unit.barang?.merk_model ?? '-' }} ·
                            <span class="font-mono tracking-wider">
                                SN: {{ result.unit.nomor_seri ?? '-' }}
                            </span>
                        </p>
                    </div>
                    <StatusBadge :status="result.unit.status_unit" />
                </div>

                <div
                    class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs"
                >
                    <div>
                        <p class="text-slate-500">Lokasi Gudang</p>
                        <p
                            class="mt-0.5 flex items-center gap-1 font-semibold text-slate-900"
                        >
                            <MapPin class="size-3.5 text-blue-600" />
                            {{ result.unit.lokasi_gudang }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500">Kode Rak</p>
                        <p
                            class="mt-0.5 font-mono font-semibold tracking-wider text-slate-900"
                        >
                            {{ result.unit.kode_rak ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500">Kondisi Fisik</p>
                        <div class="mt-1">
                            <StatusBadge :status="result.unit.kondisi_fisik" />
                        </div>
                    </div>
                    <div>
                        <p class="text-slate-500">Tarif Harian</p>
                        <p class="mt-1 font-bold text-slate-900">
                            <CurrencyText
                                :amount="result.unit.barang?.tarif_sewa_harian"
                                suffix="/hari"
                                free-label="Gratis"
                            />
                        </p>
                    </div>
                </div>

                <!-- Active Rental Context -->
                <div
                    v-if="result.active_penyewaan"
                    class="space-y-3 rounded-xl border border-blue-200 bg-blue-50/70 p-3.5 text-xs"
                >
                    <div class="flex items-center justify-between gap-2">
                        <AssetCodeTag
                            :code="result.active_penyewaan.kode_transaksi"
                        />
                        <StatusBadge status="disewa" label="Sedang Disewa" />
                    </div>
                    <div class="space-y-1 text-slate-700">
                        <p class="flex items-center gap-1.5 font-semibold">
                            <UserIcon class="size-3.5 text-blue-600" />
                            <span>{{
                                result.active_penyewaan.penyewa?.name ?? '-'
                            }}</span>
                        </p>
                        <p
                            class="flex items-center gap-1.5 text-slate-600 tabular-nums"
                        >
                            <Calendar class="size-3.5 text-blue-600" />
                            Tenggat:
                            {{
                                formatTanggal(
                                    result.active_penyewaan.tgl_kembali_rencana,
                                )
                            }}
                        </p>
                    </div>
                    <Button
                        as-child
                        class="min-h-[48px] w-full rounded-xl bg-blue-600 font-bold text-white hover:bg-blue-700"
                    >
                        <Link
                            :href="
                                pengembalianShow(
                                    result.active_penyewaan.id_penyewaan,
                                )
                            "
                        >
                            <PackageCheck class="size-5" />
                            Proses Pengembalian Transaksi Ini
                        </Link>
                    </Button>
                </div>
            </div>
        </section>
    </div>
</template>
