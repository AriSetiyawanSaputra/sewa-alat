<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Calendar,
    CheckCircle2,
    PackageCheck,
    User as UserIcon,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import QrScanner from '@/components/QrScanner.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/petugas/pengembalian';
import { formatTanggal } from '@/utils/format';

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
    jenis_jaminan?: 'tanpa_jaminan' | 'ktp_sim' | 'deposit_uang';
    nominal_deposit?: string;
    status_deposit?:
        | 'tidak_ada'
        | 'ditahan'
        | 'dikembalikan'
        | 'dipotong_denda';
    penyewa: {
        name: string;
        no_hp: string | null;
    } | null;
    barang: {
        nama_barang: string;
        tipe_pelabelan: 'unit' | 'boks' | 'bendera';
        denda_per_hari: string;
    } | null;
    items?: {
        id: number;
        barang_id: number;
        jumlah: number;
        barang: {
            nama_barang: string;
            denda_per_hari: string;
        } | null;
    }[];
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
const scanFeedbackStatus = ref<'idle' | 'success' | 'error'>('idle');
const scanFeedbackMessage = ref<string | null>(null);

const form = useForm({
    tgl_kembali: props.today,
    status_denda: 'belum_lunas' as 'belum_lunas' | 'lunas',
    status_pembayaran: props.penyewaan.status_pembayaran,
    status_deposit: (props.penyewaan.jenis_jaminan &&
    props.penyewaan.jenis_jaminan !== 'tanpa_jaminan'
        ? 'dikembalikan'
        : 'tidak_ada') as
        | 'tidak_ada'
        | 'ditahan'
        | 'dikembalikan'
        | 'dipotong_denda',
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

function selectCondition(
    unitRow: (typeof form.units)[number],
    choice: KondisiFisik | 'hilang',
): void {
    if (choice === 'hilang') {
        unitRow.is_hilang = true;
        return;
    }

    unitRow.is_hilang = false;
    unitRow.kondisi_kembali = choice;
}

function handleScanReturn(kodeAset: string): void {
    const matched = form.units.find(
        (u) => u.kode_aset.toUpperCase() === kodeAset.toUpperCase(),
    );

    if (!matched) {
        const msg = `Unit ${kodeAset} tidak terdaftar pada transaksi ${props.penyewaan.kode_transaksi}!`;
        scannerRef.value?.playErrorFeedback();
        scanFeedbackStatus.value = 'error';
        scanFeedbackMessage.value = msg;
        toast.error(msg);
        return;
    }

    if (!verifiedUnitIds.value.includes(matched.id_unit)) {
        verifiedUnitIds.value = [...verifiedUnitIds.value, matched.id_unit];
    }

    const okMsg = `Unit ${matched.kode_aset} terverifikasi kembali.`;
    scanFeedbackStatus.value = 'success';
    scanFeedbackMessage.value = okMsg;
    toast.success(okMsg);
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
    if (props.penyewaan.items && props.penyewaan.items.length > 0) {
        return props.penyewaan.items.reduce(
            (sum, item) =>
                sum +
                hariTerlambat.value *
                    item.jumlah *
                    Number(item.barang?.denda_per_hari ?? 0),
            0,
        );
    }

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

    <div class="flex flex-col gap-4 pb-6">
        <!-- Top Bar -->
        <div class="flex items-center justify-between gap-2">
            <Button
                as-child
                variant="ghost"
                size="sm"
                class="-ml-2 min-h-[40px] text-slate-600 hover:bg-slate-200/60 hover:text-slate-900"
            >
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    Kembali
                </Link>
            </Button>
            <AssetCodeTag :code="penyewaan.kode_transaksi" />
        </div>

        <!-- Transaction Summary Card -->
        <section
            class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h1 class="text-base font-bold text-slate-900">
                        {{ penyewaan.barang?.nama_barang ?? '-' }}
                        <span
                            class="text-sm font-medium text-slate-500 tabular-nums"
                        >
                            × {{ penyewaan.jumlah_sewa }} unit
                        </span>
                    </h1>
                    <div
                        class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500"
                    >
                        <span
                            class="flex items-center gap-1 font-medium text-slate-700"
                        >
                            <UserIcon class="size-3.5 text-slate-400" />
                            {{ penyewaan.penyewa?.name ?? '-' }}
                        </span>
                        <span class="flex items-center gap-1 tabular-nums">
                            <Calendar class="size-3.5 text-slate-400" />
                            Tenggat:
                            {{ formatTanggal(penyewaan.tgl_kembali_rencana) }}
                        </span>
                    </div>
                </div>
                <StatusBadge
                    :status="penyewaan.status_pembayaran"
                    :label="
                        penyewaan.status_pembayaran === 'lunas'
                            ? 'Sewa Lunas'
                            : 'Belum Bayar'
                    "
                />
            </div>
        </section>

        <!-- QR Scanner for Return Verification -->
        <section
            v-if="form.units.length > 0"
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Verifikasi QR Unit Kembali
                    </h2>
                    <p class="text-xs text-slate-500">
                        Pindai stiker QR unit untuk mencocokkan fisik alat.
                    </p>
                </div>
                <span
                    class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-bold tabular-nums"
                    :class="
                        verifiedUnitIds.length === form.units.length
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-blue-100 text-blue-800'
                    "
                >
                    {{ verifiedUnitIds.length }} / {{ form.units.length }}
                    terpindai
                </span>
            </div>

            <QrScanner
                ref="scannerRef"
                manual-placeholder="Ketik kode aset kembali (mis. CAM-0001)"
                manual-button-label="Cek"
                :feedback-status="scanFeedbackStatus"
                :feedback-message="scanFeedbackMessage"
                @scan="handleScanReturn"
            />
        </section>

        <!-- Per-Unit Condition Form -->
        <form @submit.prevent="submitReturn" class="flex flex-col gap-4">
            <section
                v-if="form.units.length > 0"
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Pencatatan Kondisi Fisik Per Unit
                    </h2>
                    <p class="text-xs text-slate-500">
                        Ketuk kondisi aktual masing-masing unit saat diterima
                        kembali.
                    </p>
                </div>

                <div
                    v-for="u in form.units"
                    :key="u.id_unit"
                    class="space-y-3 rounded-xl border p-3.5 transition-colors"
                    :class="
                        verifiedUnitIds.includes(u.id_unit)
                            ? 'border-emerald-300 bg-emerald-50/40'
                            : 'border-slate-200 bg-slate-50/60'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <AssetCodeTag :code="u.kode_aset" />
                            <StatusBadge
                                v-if="verifiedUnitIds.includes(u.id_unit)"
                                status="cocok"
                                label="Terpindai"
                            />
                        </div>
                        <span class="text-[11px] font-medium text-slate-500">
                            Keluar: {{ u.kondisi_keluar }}
                        </span>
                    </div>

                    <!-- 4 Large Thumb-Friendly Condition Toggle Cards -->
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            class="flex min-h-[48px] items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-all"
                            :class="
                                !u.is_hilang && u.kondisi_kembali === 'baik'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500/20'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            @click="selectCondition(u, 'baik')"
                        >
                            <CheckCircle2 class="size-4" />
                            Baik
                        </button>

                        <button
                            type="button"
                            class="flex min-h-[48px] items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-all"
                            :class="
                                !u.is_hilang &&
                                u.kondisi_kembali === 'rusak ringan'
                                    ? 'border-amber-500 bg-amber-50 text-amber-800 ring-2 ring-amber-500/20'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            @click="selectCondition(u, 'rusak ringan')"
                        >
                            Rusak Ringan
                        </button>

                        <button
                            type="button"
                            class="flex min-h-[48px] items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-all"
                            :class="
                                !u.is_hilang &&
                                u.kondisi_kembali === 'rusak berat'
                                    ? 'border-rose-600 bg-rose-50 text-rose-800 ring-2 ring-rose-500/20'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            @click="selectCondition(u, 'rusak berat')"
                        >
                            Rusak Berat
                        </button>

                        <button
                            type="button"
                            class="flex min-h-[48px] items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-all"
                            :class="
                                u.is_hilang
                                    ? 'border-rose-600 bg-rose-600 text-white ring-2 ring-rose-500/25'
                                    : 'border-slate-200 bg-white text-rose-600 hover:bg-rose-50'
                            "
                            @click="selectCondition(u, 'hilang')"
                        >
                            <AlertTriangle class="size-4" />
                            Hilang
                        </button>
                    </div>

                    <Input
                        v-model="u.catatan_unit"
                        placeholder="Catatan kerusakan/kelengkapan (opsional)"
                        class="min-h-[40px] border-slate-200 bg-white text-xs"
                    />

                    <div
                        v-if="
                            u.kondisi_kembali === 'rusak berat' || u.is_hilang
                        "
                        class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-[11px] font-medium text-rose-800"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-3.5 shrink-0 text-rose-600"
                        />
                        <span>
                            Status unit akan otomatis berubah menjadi
                            <strong>{{
                                u.is_hilang ? 'hilang' : 'rusak'
                            }}</strong>
                            dan tidak akan menambah stok tersedia barang.
                        </span>
                    </div>
                </div>
                <InputError :message="form.errors.units" />
            </section>

            <!-- Date & High-Contrast Automatic Fine Calculator -->
            <section
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Tanggal Kembali &amp; Perhitungan Denda
                </h2>

                <div class="grid gap-1.5">
                    <Label for="tgl-kembali" class="text-xs font-semibold">
                        Tanggal Kembali Aktual
                    </Label>
                    <Input
                        id="tgl-kembali"
                        v-model="form.tgl_kembali"
                        type="date"
                        required
                        class="min-h-[44px] border-slate-200 bg-slate-50 focus-visible:bg-white"
                    />
                    <InputError :message="form.errors.tgl_kembali" />
                </div>

                <!-- High-Contrast Automatic Fine Box -->
                <div
                    class="rounded-xl border p-4"
                    :class="
                        hariTerlambat > 0
                            ? 'border-rose-200 bg-rose-50 text-rose-900'
                            : 'border-emerald-200 bg-emerald-50 text-emerald-900'
                    "
                >
                    <div
                        class="flex items-center justify-between gap-2 text-xs"
                    >
                        <span class="font-medium opacity-85"
                            >Status Keterlambatan</span
                        >
                        <StatusBadge
                            :status="
                                hariTerlambat > 0 ? 'terlambat' : 'selesai'
                            "
                            :label="
                                hariTerlambat > 0
                                    ? `Terlambat ${hariTerlambat} hari`
                                    : 'Tepat Waktu (0 hari)'
                            "
                        />
                    </div>

                    <p
                        v-if="hariTerlambat > 0"
                        class="mt-2 text-xs tabular-nums opacity-85"
                    >
                        {{ hariTerlambat }} hari ×
                        {{ penyewaan.jumlah_sewa }} unit ×
                        <CurrencyText
                            :amount="penyewaan.barang?.denda_per_hari"
                        />
                    </p>

                    <div
                        class="mt-2.5 flex items-baseline justify-between border-t pt-2.5"
                        :class="
                            hariTerlambat > 0
                                ? 'border-rose-200/80'
                                : 'border-emerald-200/80'
                        "
                    >
                        <span class="text-sm font-bold">Total Denda</span>
                        <span class="text-xl font-bold">
                            <CurrencyText :amount="estimasiDenda" />
                        </span>
                    </div>
                </div>

                <!-- Fine Settlement Controls -->
                <div v-if="estimasiDenda > 0" class="grid gap-2">
                    <Label class="text-xs font-semibold">
                        Status Pelunasan Denda
                    </Label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            class="min-h-[44px] rounded-xl border px-3 text-xs font-bold transition-all"
                            :class="
                                form.status_denda === 'belum_lunas'
                                    ? 'border-amber-500 bg-amber-50 text-amber-900 ring-2 ring-amber-500/20'
                                    : 'border-slate-200 bg-white text-slate-600'
                            "
                            @click="form.status_denda = 'belum_lunas'"
                        >
                            Belum Lunas
                        </button>
                        <button
                            type="button"
                            class="min-h-[44px] rounded-xl border px-3 text-xs font-bold transition-all"
                            :class="
                                form.status_denda === 'lunas'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-500/20'
                                    : 'border-slate-200 bg-white text-slate-600'
                            "
                            @click="form.status_denda = 'lunas'"
                        >
                            Lunas Sekarang
                        </button>
                    </div>
                </div>

                <!-- Optional Rent Payment Settlement -->
                <label
                    v-if="penyewaan.status_pembayaran === 'belum_bayar'"
                    for="mark-rent-paid"
                    class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-medium text-slate-700"
                >
                    <input
                        id="mark-rent-paid"
                        type="checkbox"
                        :checked="form.status_pembayaran === 'lunas'"
                        class="size-4 shrink-0 rounded border-slate-300 accent-blue-600"
                        @change="
                            form.status_pembayaran = (
                                $event.target as HTMLInputElement
                            ).checked
                                ? 'lunas'
                                : 'belum_bayar'
                        "
                    />
                    <span>
                        Sekaligus tandai biaya sewa (
                        <CurrencyText
                            :amount="penyewaan.total_biaya_sewa"
                            class="font-bold text-slate-900"
                        />
                        ) sudah Lunas
                    </span>
                </label>

                <!-- Deposit / Collateral Settlement Control -->
                <div
                    v-if="
                        penyewaan.jenis_jaminan &&
                        penyewaan.jenis_jaminan !== 'tanpa_jaminan'
                    "
                    class="grid gap-2 rounded-xl border border-blue-200 bg-blue-50/60 p-3.5"
                >
                    <Label class="text-xs font-bold text-blue-900">
                        Status Pengembalian Jaminan (
                        {{
                            penyewaan.jenis_jaminan === 'deposit_uang'
                                ? 'Deposit Uang'
                                : 'KTP / SIM Asli'
                        }}
                        <span v-if="penyewaan.jenis_jaminan === 'deposit_uang'">
                            ·
                            <CurrencyText
                                :amount="penyewaan.nominal_deposit ?? 0"
                            />
                        </span>
                        )
                    </Label>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            class="min-h-[42px] rounded-xl border px-2 text-xs font-semibold transition"
                            :class="
                                form.status_deposit === 'dikembalikan'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500/20'
                                    : 'border-slate-200 bg-white text-slate-600'
                            "
                            @click="form.status_deposit = 'dikembalikan'"
                        >
                            Dikembalikan
                        </button>
                        <button
                            type="button"
                            class="min-h-[42px] rounded-xl border px-2 text-xs font-semibold transition"
                            :class="
                                form.status_deposit === 'dipotong_denda'
                                    ? 'border-amber-600 bg-amber-50 text-amber-800 ring-2 ring-amber-500/20'
                                    : 'border-slate-200 bg-white text-slate-600'
                            "
                            @click="form.status_deposit = 'dipotong_denda'"
                        >
                            Dipotong Denda
                        </button>
                        <button
                            type="button"
                            class="min-h-[42px] rounded-xl border px-2 text-xs font-semibold transition"
                            :class="
                                form.status_deposit === 'ditahan'
                                    ? 'border-blue-600 bg-blue-100 text-blue-800 ring-2 ring-blue-500/20'
                                    : 'border-slate-200 bg-white text-slate-600'
                            "
                            @click="form.status_deposit = 'ditahan'"
                        >
                            Masih Ditahan
                        </button>
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="catatan-pengembalian"
                        class="text-xs font-semibold"
                    >
                        Catatan Pengembalian (Opsional)
                    </Label>
                    <textarea
                        id="catatan-pengembalian"
                        v-model="form.catatan_pengembalian"
                        rows="2"
                        placeholder="Catatan tambahan saat pemeriksaan alat..."
                        class="flex min-h-20 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-blue-500/20"
                    />
                </div>
            </section>

            <Button
                type="submit"
                class="min-h-[48px] w-full rounded-xl bg-blue-600 text-sm font-bold text-white shadow-sm hover:bg-blue-700 active:scale-[0.99]"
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
