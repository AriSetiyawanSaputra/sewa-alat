<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    PackageCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/petugas/pengembalian';
import { formatRupiah, formatTanggal } from '@/utils/format';

type KondisiFisik = 'baik' | 'rusak ringan' | 'rusak berat';

type BorrowedUnit = {
    id: number;
    id_unit: number;
    kondisi_keluar: KondisiFisik;
    unit: {
        id_unit: number;
        kode_aset: string;
        nomor_seri: string | null;
        lokasi_gudang: string;
        kode_rak: string | null;
    } | null;
};

type PenyewaanForReturn = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    total_biaya_sewa: string;
    status_pembayaran: 'belum_bayar' | 'lunas';
    penyewa: {
        name: string;
        no_hp: string | null;
    } | null;
    barang: {
        nama_barang: string;
        tipe_pelabelan: 'unit' | 'boks' | 'bendera';
        denda_per_hari: string;
    } | null;
    units: BorrowedUnit[];
};

const props = defineProps<{
    penyewaan: PenyewaanForReturn;
    today: string;
}>();

defineOptions({
    layout: {
        title: 'Proses Pengembalian',
    },
});

const scannerRef = ref<InstanceType<typeof QrScanner> | null>(null);
const verifiedUnitIds = ref<number[]>([]);

const form = useForm({
    tgl_kembali: props.today,
    status_denda: 'belum_lunas' as 'belum_lunas' | 'lunas',
    status_pembayaran: props.penyewaan.status_pembayaran,
    catatan_pengembalian: '',
    units: props.penyewaan.units.map((u) => ({
        id_unit: u.id_unit,
        kode_aset: u.unit?.kode_aset ?? `#${u.id_unit}`,
        kondisi_keluar: u.kondisi_keluar,
        kondisi_kembali: 'baik' as KondisiFisik,
        is_hilang: false,
        catatan_unit: '',
    })),
});

function handleScanReturn(kodeAset: string): void {
    const matched = form.units.find(
        (u) => u.kode_aset.toUpperCase() === kodeAset.toUpperCase(),
    );

    if (!matched) {
        scannerRef.value?.playErrorFeedback();
        toast.error(
            `Unit ${kodeAset} tidak terdaftar pada transaksi ${props.penyewaan.kode_transaksi}!`,
        );
        return;
    }

    if (!verifiedUnitIds.value.includes(matched.id_unit)) {
        verifiedUnitIds.value = [...verifiedUnitIds.value, matched.id_unit];
    }

    toast.success(`Unit ${matched.kode_aset} terverifikasi kembali.`);
}

const hariTerlambat = computed<number>(() => {
    if (!form.tgl_kembali) {
        return 0;
    }

    const planned = new Date(
        `${props.penyewaan.tgl_kembali_rencana.slice(0, 10)}T00:00:00`,
    );
    const actual = new Date(`${form.tgl_kembali}T00:00:00`);
    const diff = Math.round(
        (actual.getTime() - planned.getTime()) / (1000 * 60 * 60 * 24),
    );

    return Math.max(0, Number.isNaN(diff) ? 0 : diff);
});

const estimasiDenda = computed<number>(() => {
    const rate = Number(props.penyewaan.barang?.denda_per_hari ?? 0);

    return hariTerlambat.value * props.penyewaan.jumlah_sewa * rate;
});

function submitReturn(): void {
    form.post(store.url(props.penyewaan.id_penyewaan), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`Pengembalian ${penyewaan.kode_transaksi}`" />

    <div class="flex flex-col gap-4 pb-8">
        <div class="flex items-center justify-between gap-2">
            <Button as-child variant="ghost" size="sm" class="-ml-2">
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    Kembali
                </Link>
            </Button>
            <Badge variant="secondary" class="font-mono text-xs">
                {{ penyewaan.kode_transaksi }}
            </Badge>
        </div>

        <!-- Summary -->
        <Card>
            <CardHeader class="p-4 pb-2">
                <CardTitle class="text-base">
                    {{ penyewaan.barang?.nama_barang ?? '-' }} ×
                    {{ penyewaan.jumlah_sewa }}
                </CardTitle>
                <CardDescription class="text-xs">
                    Penyewa: {{ penyewaan.penyewa?.name ?? '-' }} · Tenggat:
                    {{ formatTanggal(penyewaan.tgl_kembali_rencana) }}
                </CardDescription>
            </CardHeader>
        </Card>

        <!-- QR Scanner for Return Verification -->
        <Card v-if="form.units.length > 0">
            <CardHeader class="p-4 pb-2">
                <div class="flex items-center justify-between">
                    <CardTitle class="text-base">
                        Scan QR Unit Kembali
                    </CardTitle>
                    <Badge variant="secondary">
                        Terpindai: {{ verifiedUnitIds.length }} /
                        {{ form.units.length }}
                    </Badge>
                </div>
                <CardDescription class="text-xs">
                    Pindai stiker QR unit yang dikembalikan untuk memastikan
                    kesesuaian fisik.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 pt-2">
                <QrScanner
                    ref="scannerRef"
                    manual-placeholder="Ketik kode aset kembali (mis. CAM-0001)"
                    manual-button-label="Cek"
                    @scan="handleScanReturn"
                />
            </CardContent>
        </Card>

        <!-- Per-Unit Condition Form -->
        <form @submit.prevent="submitReturn" class="flex flex-col gap-4">
            <Card v-if="form.units.length > 0">
                <CardHeader class="p-4 pb-2">
                    <CardTitle class="text-base">
                        Pencatatan Kondisi Fisik Per Unit
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 p-4 pt-2">
                    <div
                        v-for="u in form.units"
                        :key="u.id_unit"
                        class="space-y-2.5 rounded-xl border p-3"
                        :class="
                            verifiedUnitIds.includes(u.id_unit)
                                ? 'border-emerald-500/50 bg-emerald-500/5'
                                : ''
                        "
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-sm font-bold">
                                    {{ u.kode_aset }}
                                </span>
                                <Badge
                                    v-if="verifiedUnitIds.includes(u.id_unit)"
                                    variant="secondary"
                                    class="bg-emerald-500/15 text-[10px] text-emerald-700 dark:text-emerald-300"
                                >
                                    <CheckCircle2 class="size-3" />
                                    Terpindai
                                </Badge>
                            </div>
                            <span class="text-[11px] text-muted-foreground">
                                Keluar: {{ u.kondisi_keluar }}
                            </span>
                        </div>

                        <div class="grid gap-2 sm:grid-cols-2">
                            <select
                                v-model="u.kondisi_kembali"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            >
                                <option value="baik">Baik</option>
                                <option value="rusak ringan">
                                    Rusak Ringan
                                </option>
                                <option value="rusak berat">Rusak Berat</option>
                            </select>

                            <label
                                class="flex items-center gap-2 rounded-md border px-3 py-1.5 text-xs"
                            >
                                <input
                                    v-model="u.is_hilang"
                                    type="checkbox"
                                    class="size-4 rounded border-input accent-destructive"
                                />
                                <span class="text-destructive">
                                    Tandai Unit Hilang
                                </span>
                            </label>
                        </div>

                        <Input
                            v-model="u.catatan_unit"
                            placeholder="Catatan kerusakan/kelengkapan (opsional)"
                            class="h-8 text-xs"
                        />

                        <div
                            v-if="
                                u.kondisi_kembali === 'rusak berat' ||
                                u.is_hilang
                            "
                            class="flex items-start gap-1.5 rounded-md border border-amber-500/40 bg-amber-500/10 p-2 text-[11px] text-amber-800 dark:text-amber-300"
                        >
                            <AlertTriangle class="mt-0.5 size-3.5 shrink-0" />
                            <span>
                                Status unit akan menjadi
                                <strong>{{
                                    u.is_hilang ? 'hilang' : 'rusak'
                                }}</strong>
                                dan tidak otomatis menambah stok tersedia.
                            </span>
                        </div>
                    </div>
                    <InputError :message="form.errors.units" />
                </CardContent>
            </Card>

            <!-- Date & Automatic Fine Calculator -->
            <Card>
                <CardHeader class="p-4 pb-2">
                    <CardTitle class="text-base">
                        Tanggal Kembali & Perhitungan Denda
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 p-4 pt-2">
                    <div class="grid gap-2">
                        <Label for="tgl-kembali">Tanggal Kembali Aktual</Label>
                        <Input
                            id="tgl-kembali"
                            v-model="form.tgl_kembali"
                            type="date"
                            required
                        />
                        <InputError :message="form.errors.tgl_kembali" />
                    </div>

                    <div
                        class="space-y-1.5 rounded-xl border bg-muted/30 p-3 text-xs"
                    >
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">
                                Keterlambatan
                            </span>
                            <span
                                class="font-semibold"
                                :class="
                                    hariTerlambat > 0
                                        ? 'text-destructive'
                                        : 'text-emerald-600 dark:text-emerald-400'
                                "
                            >
                                {{
                                    hariTerlambat > 0
                                        ? `${hariTerlambat} hari terlambat`
                                        : 'Tepat waktu (0 hari)'
                                }}
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="font-medium">Total Denda</span>
                            <span class="font-bold">
                                {{ formatRupiah(estimasiDenda) }}
                            </span>
                        </div>
                    </div>

                    <div v-if="estimasiDenda > 0" class="grid gap-2">
                        <Label class="text-xs">Status Pelunasan Denda</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <Button
                                type="button"
                                size="sm"
                                :variant="
                                    form.status_denda === 'belum_lunas'
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="form.status_denda = 'belum_lunas'"
                            >
                                Belum Lunas
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :variant="
                                    form.status_denda === 'lunas'
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="form.status_denda = 'lunas'"
                            >
                                Lunas Sekarang
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="penyewaan.status_pembayaran === 'belum_bayar'"
                        class="flex items-center gap-2 rounded-lg border p-2.5 text-xs"
                    >
                        <input
                            id="mark-rent-paid"
                            type="checkbox"
                            :checked="form.status_pembayaran === 'lunas'"
                            class="size-4 accent-primary"
                            @change="
                                form.status_pembayaran = (
                                    $event.target as HTMLInputElement
                                ).checked
                                    ? 'lunas'
                                    : 'belum_bayar'
                            "
                        />
                        <label for="mark-rent-paid">
                            Sekaligus tandai biaya sewa ({{
                                formatRupiah(penyewaan.total_biaya_sewa)
                            }}) sudah Lunas
                        </label>
                    </div>

                    <div class="grid gap-2">
                        <Label for="catatan-pengembalian">
                            Catatan Pengembalian (Opsional)
                        </Label>
                        <textarea
                            id="catatan-pengembalian"
                            v-model="form.catatan_pengembalian"
                            rows="2"
                            class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        />
                    </div>
                </CardContent>
            </Card>

            <Button
                type="submit"
                class="h-12 w-full text-sm font-semibold"
                :disabled="form.processing"
            >
                <PackageCheck class="size-5" />
                {{
                    form.processing
                        ? 'Menyimpan Pengembalian...'
                        : 'Selesaikan Pengembalian'
                }}
            </Button>
        </form>
    </div>
</template>
