<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Calendar, MapPin, PackageCheck, User as UserIcon } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import QrScanner from '@/components/QrScanner.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { unitLookup } from '@/routes/petugas';
import { show as pengembalianShow } from '@/routes/petugas/pengembalian';
import { formatRupiah, formatTanggal } from '@/utils/format';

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
            scannerRef.value?.playErrorFeedback();
            result.value = null;
            toast.error(
                data.message ?? `Kode aset ${kodeAset} tidak ditemukan.`,
            );
            return;
        }

        result.value = data;
        toast.success(`Detail unit ${data.unit.kode_aset} dimuat.`);
    } catch {
        scannerRef.value?.playErrorFeedback();
        toast.error('Gagal menghubungi server lookup unit.');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <Head title="Quick Scan QR" />

    <div class="flex flex-col gap-4">
        <Card>
            <CardHeader class="p-4 pb-2">
                <CardTitle class="text-base">
                    Cek Detail Unit Fisik Instan
                </CardTitle>
                <CardDescription class="text-xs">
                    Pindai QR Code pada stiker alat atau ketik kode aset manual
                    untuk melihat status, lokasi rak, dan informasi penyewa
                    aktif.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 pt-2">
                <QrScanner
                    ref="scannerRef"
                    manual-placeholder="Ketik kode aset (mis. CAM-0001)"
                    manual-button-label="Cek"
                    :disabled="loading"
                    @scan="handleScan"
                />
            </CardContent>
        </Card>

        <!-- Lookup Result Card -->
        <Card v-if="result?.unit" class="overflow-hidden">
            <div
                class="h-2 w-full"
                :style="{
                    backgroundColor:
                        result.unit.barang?.kategori?.kode_warna ?? '#2563EB',
                }"
            />
            <CardHeader class="p-4 pb-2">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-mono text-lg font-bold">
                            {{ result.unit.kode_aset }}
                        </p>
                        <CardTitle class="text-base">
                            {{ result.unit.barang?.nama_barang ?? '-' }}
                        </CardTitle>
                        <CardDescription class="text-xs">
                            {{ result.unit.barang?.merk_model ?? '-' }} · SN:
                            {{ result.unit.nomor_seri ?? '-' }}
                        </CardDescription>
                    </div>
                    <Badge variant="secondary" class="capitalize">
                        {{ result.unit.status_unit }}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent class="space-y-3 p-4 pt-2 text-xs">
                <div class="grid grid-cols-2 gap-2 rounded-lg border p-3">
                    <div>
                        <p class="text-muted-foreground">Lokasi Gudang</p>
                        <p class="flex items-center gap-1 font-medium">
                            <MapPin class="size-3.5" />
                            {{ result.unit.lokasi_gudang }}
                        </p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Kode Rak</p>
                        <p class="font-mono font-medium">
                            {{ result.unit.kode_rak ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Kondisi Fisik</p>
                        <p class="font-medium capitalize">
                            {{ result.unit.kondisi_fisik }}
                        </p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Tarif Harian</p>
                        <p class="font-medium">
                            {{
                                formatRupiah(
                                    result.unit.barang?.tarif_sewa_harian,
                                )
                            }}
                        </p>
                    </div>
                </div>

                <!-- Active Rental Context -->
                <div
                    v-if="result.active_penyewaan"
                    class="space-y-2 rounded-xl border border-blue-500/30 bg-blue-500/5 p-3"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold">
                            {{ result.active_penyewaan.kode_transaksi }}
                        </span>
                        <Badge variant="secondary" class="text-[10px]">
                            Sedang Disewa
                        </Badge>
                    </div>
                    <p class="flex items-center gap-1.5">
                        <UserIcon class="size-3.5 text-muted-foreground" />
                        <span>{{
                            result.active_penyewaan.penyewa?.name ?? '-'
                        }}</span>
                    </p>
                    <p class="flex items-center gap-1.5 text-muted-foreground">
                        <Calendar class="size-3.5" />
                        Tenggat:
                        {{
                            formatTanggal(
                                result.active_penyewaan.tgl_kembali_rencana,
                            )
                        }}
                    </p>
                    <Button as-child size="sm" class="mt-1 w-full">
                        <Link
                            :href="
                                pengembalianShow(
                                    result.active_penyewaan.id_penyewaan,
                                )
                            "
                        >
                            <PackageCheck class="size-4" />
                            Proses Pengembalian Transaksi Ini
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
