<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    Camera,
    CheckCircle2,
    ClipboardCheck,
    CreditCard,
    ExternalLink,
    FileText,
    MessageCircle,
    PackageCheck,
    Phone,
    Plus,
    Printer,
    ShieldCheck,
    Trash2,
    User as UserIcon,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import QrScanner from '@/components/QrScanner.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { unitLookup } from '@/routes/petugas';
import { approve, index, payment, reject } from '@/routes/petugas/antrean';
import { show as pengembalianShow } from '@/routes/petugas/pengembalian';
import {
    buktiBayar as privateBuktiBayar,
    kyc as privateKycRoute,
} from '@/routes/private-files';
import { review as reviewKycRoute } from '@/routes/kyc';
import { show as strukShow } from '@/routes/struk';
import {
    deposit as updateDepositRoute,
    verifikasiBayar,
} from '@/routes/transaksi';
import { formatTanggal } from '@/utils/format';

type InspeksiRecord = {
    id: number;
    tipe: 'serah_terima' | 'pengembalian';
    checklist_kelengkapan: { item: string; ada: boolean }[] | null;
    kondisi: string;
    catatan: string | null;
    foto_url: string | null;
};

type BeforeInspectionDraft = {
    checklist: { item: string; ada: boolean }[];
    catatan: string;
    foto: File | null;
    previewUrl: string | null;
};

type AvailableUnit = {
    id_unit: number;
    id_barang: number;
    kode_aset: string;
    nomor_seri: string | null;
    lokasi_gudang: string;
    kode_rak: string | null;
    kondisi_fisik: string;
    barang?: {
        id_barang: number;
        nama_barang: string;
        kelengkapan_standar?: string[] | null;
    } | null;
};

type PenyewaanItemDetail = {
    id: number;
    barang_id: number;
    nama_paket_snapshot: string | null;
    jumlah: number;
    tarif_harian_snapshot: string;
    subtotal: string;
    barang: {
        id_barang: number;
        nama_barang: string;
        tipe_pelabelan: 'unit' | 'boks' | 'bendera';
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
};

type PenyewaanDetail = {
    id_penyewaan: number;
    kode_transaksi: string;
    id_barang: number;
    jumlah_sewa: number;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    durasi_hari: number;
    total_biaya_sewa: string;
    status_pembayaran: 'belum_bayar' | 'lunas';
    metode_pembayaran?: 'tunai' | 'transfer' | 'qris';
    bukti_bayar_path?: string | null;
    status_verifikasi_bayar?:
        | 'belum_upload'
        | 'menunggu'
        | 'terverifikasi'
        | 'ditolak';
    catatan_verifikasi_bayar?: string | null;
    jenis_jaminan?: 'tanpa_jaminan' | 'ktp_sim' | 'deposit_uang';
    nominal_deposit?: string;
    status_deposit?:
        | 'tidak_ada'
        | 'ditahan'
        | 'dikembalikan'
        | 'dipotong_denda';
    status: 'menunggu' | 'disetujui' | 'dikembalikan' | 'ditolak';
    keperluan: string;
    catatan_penolakan: string | null;
    denda_kerusakan?: string;
    wa_reminder_url?: string | null;
    penyewa: {
        id: number;
        name: string;
        email: string;
        no_hp: string | null;
        no_whatsapp?: string | null;
        nik_identitas: string | null;
        alamat: string | null;
        kyc_status?: string;
        kyc_catatan?: string | null;
        has_kyc_foto?: boolean;
        is_blacklisted?: boolean;
    } | null;
    barang: {
        id_barang: number;
        nama_barang: string;
        merk_model: string | null;
        tipe_pelabelan: 'unit' | 'boks' | 'bendera';
        stok_tersedia: number;
        kelengkapan_standar?: string[] | null;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
    items?: PenyewaanItemDetail[];
    units: {
        id: number;
        kondisi_keluar: string;
        kondisi_kembali: string | null;
        unit: {
            id_unit: number;
            kode_aset: string;
            lokasi_gudang: string;
            kode_rak: string | null;
        } | null;
        inspeksi_before?: InspeksiRecord | null;
        inspeksi_after?: InspeksiRecord | null;
    }[];
    pengembalian?: {
        id_pengembalian: number;
        tgl_kembali: string;
        hari_terlambat: number;
        total_denda: string;
        denda_kerusakan?: string;
        keterangan_denda_kerusakan?: string | null;
        status_denda: 'tidak_ada' | 'belum_lunas' | 'lunas';
        catatan_pengembalian: string | null;
    } | null;
};

const props = defineProps<{
    penyewaan: PenyewaanDetail;
    availableUnits: AvailableUnit[];
}>();

defineOptions({
    layout: {
        title: 'Verifikasi & Serah Terima',
    },
});

const scannerRef = ref<InstanceType<typeof QrScanner> | null>(null);
const scannedUnits = ref<AvailableUnit[]>([]);
const inspectionDrafts = ref<Record<number, BeforeInspectionDraft>>({});
const isLookingUp = ref(false);

const DEFAULT_CHECKLIST = [
    'Bodi Utama',
    'Baterai / Power',
    'Charger / Kabel',
    'Tas / Case',
];

function getKelengkapanForBarang(barangId: number): string[] {
    const availMatch = props.availableUnits.find(
        (u) => u.id_barang === barangId,
    );
    const fromAvail = availMatch?.barang?.kelengkapan_standar;
    if (Array.isArray(fromAvail) && fromAvail.length > 0) {
        return fromAvail;
    }
    if (
        props.penyewaan.barang?.id_barang === barangId &&
        Array.isArray(props.penyewaan.barang.kelengkapan_standar) &&
        props.penyewaan.barang.kelengkapan_standar.length > 0
    ) {
        return props.penyewaan.barang.kelengkapan_standar;
    }
    return DEFAULT_CHECKLIST;
}

function ensureInspectionDraft(unit: AvailableUnit): void {
    if (inspectionDrafts.value[unit.id_unit]) {
        return;
    }
    inspectionDrafts.value[unit.id_unit] = {
        checklist: getKelengkapanForBarang(unit.id_barang).map((item) => ({
            item,
            ada: true,
        })),
        catatan: '',
        foto: null,
        previewUrl: null,
    };
}

function handleBeforePhotoChange(idUnit: number, event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    const draft = inspectionDrafts.value[idUnit];
    if (!draft) {
        return;
    }
    if (draft.previewUrl) {
        URL.revokeObjectURL(draft.previewUrl);
        draft.previewUrl = null;
    }
    draft.foto = file;
    if (file) {
        draft.previewUrl = URL.createObjectURL(file);
    }
}

function quickApproveKyc(): void {
    if (!props.penyewaan.penyewa?.id) {
        return;
    }
    router.post(
        reviewKycRoute.url(props.penyewaan.penyewa.id),
        { keputusan: 'terverifikasi' },
        { preserveScroll: true },
    );
}
const scanFeedbackStatus = ref<'idle' | 'success' | 'error'>('idle');
const scanFeedbackMessage = ref<string | null>(null);

const requiredUnitsByBarang = computed<Record<number, number>>(() => {
    const map: Record<number, number> = {};
    if (props.penyewaan.items && props.penyewaan.items.length > 0) {
        for (const item of props.penyewaan.items) {
            if (
                item.barang?.tipe_pelabelan === 'unit' ||
                item.barang?.tipe_pelabelan === 'bendera'
            ) {
                map[item.barang_id] = (map[item.barang_id] ?? 0) + item.jumlah;
            }
        }
        return map;
    }

    if (
        props.penyewaan.barang?.tipe_pelabelan === 'unit' ||
        props.penyewaan.barang?.tipe_pelabelan === 'bendera'
    ) {
        map[props.penyewaan.id_barang] = props.penyewaan.jumlah_sewa;
    }

    return map;
});

const totalRequiredUnits = computed<number>(() =>
    Object.values(requiredUnitsByBarang.value).reduce((sum, n) => sum + n, 0),
);

const requiresUnitScan = computed(() => totalRequiredUnits.value > 0);

const scanProgressPercent = computed(() =>
    Math.min(
        100,
        Math.round(
            (scannedUnits.value.length /
                Math.max(1, totalRequiredUnits.value)) *
                100,
        ),
    ),
);

const canApprove = computed(() => {
    if (props.penyewaan.status !== 'menunggu') {
        return false;
    }

    if (!requiresUnitScan.value) {
        return true;
    }

    if (scannedUnits.value.length !== totalRequiredUnits.value) {
        return false;
    }

    for (const [barangIdStr, expected] of Object.entries(
        requiredUnitsByBarang.value,
    )) {
        const barangId = Number(barangIdStr);
        const actual = scannedUnits.value.filter(
            (u) => u.id_barang === barangId,
        ).length;
        if (actual !== expected) {
            return false;
        }
    }

    return true;
});

function setFeedback(status: 'success' | 'error', message: string): void {
    scanFeedbackStatus.value = status;
    scanFeedbackMessage.value = message;
}

async function handleScanCode(kodeAset: string): Promise<void> {
    if (!requiresUnitScan.value || isLookingUp.value) {
        return;
    }

    if (scannedUnits.value.length >= totalRequiredUnits.value) {
        const msg = `Jumlah unit sudah lengkap (${totalRequiredUnits.value} unit).`;
        scannerRef.value?.playErrorFeedback();
        setFeedback('error', msg);
        toast.error(msg);
        return;
    }

    if (scannedUnits.value.some((u) => u.kode_aset === kodeAset)) {
        const msg = `Unit ${kodeAset} sudah ada di daftar serah terima.`;
        scannerRef.value?.playErrorFeedback();
        setFeedback('error', msg);
        toast.error(msg);
        return;
    }

    isLookingUp.value = true;

    try {
        const response = await fetch(unitLookup.url(kodeAset), {
            headers: { Accept: 'application/json' },
        });
        const data = (await response.json()) as {
            found?: boolean;
            message?: string;
            unit?: AvailableUnit & {
                id_barang: number;
                status_unit: string;
            };
        };

        if (!response.ok || !data.found || !data.unit) {
            const msg = data.message ?? `Unit ${kodeAset} tidak ditemukan.`;
            scannerRef.value?.playErrorFeedback();
            setFeedback('error', msg);
            toast.error(msg);
            return;
        }

        const requiredForBarang =
            requiredUnitsByBarang.value[data.unit.id_barang] ?? 0;
        if (requiredForBarang <= 0) {
            const msg = `Unit ${kodeAset} tidak termasuk dalam daftar barang pada transaksi ini.`;
            scannerRef.value?.playErrorFeedback();
            setFeedback('error', msg);
            toast.error(msg);
            return;
        }

        const alreadyScannedForBarang = scannedUnits.value.filter(
            (u) => u.id_barang === data.unit!.id_barang,
        ).length;
        if (alreadyScannedForBarang >= requiredForBarang) {
            const msg = `Kuota unit untuk barang tersebut sudah terpenuhi (${requiredForBarang} unit).`;
            scannerRef.value?.playErrorFeedback();
            setFeedback('error', msg);
            toast.error(msg);
            return;
        }

        if (data.unit.status_unit !== 'tersedia') {
            const msg = `Unit ${kodeAset} sedang tidak tersedia (status: ${data.unit.status_unit})!`;
            scannerRef.value?.playErrorFeedback();
            setFeedback('error', msg);
            toast.error(msg);
            return;
        }

        const addedUnit: AvailableUnit = {
            id_unit: data.unit.id_unit,
            id_barang: data.unit.id_barang,
            kode_aset: data.unit.kode_aset,
            nomor_seri: data.unit.nomor_seri,
            lokasi_gudang: data.unit.lokasi_gudang,
            kode_rak: data.unit.kode_rak,
            kondisi_fisik: data.unit.kondisi_fisik,
        };
        scannedUnits.value = [...scannedUnits.value, addedUnit];
        ensureInspectionDraft(addedUnit);
        const okMsg = `${kodeAset} berhasil ditambahkan ke daftar serah terima.`;
        setFeedback('success', okMsg);
        toast.success(okMsg);
    } catch {
        const msg = 'Gagal memeriksa kode aset ke server.';
        scannerRef.value?.playErrorFeedback();
        setFeedback('error', msg);
        toast.error(msg);
    } finally {
        isLookingUp.value = false;
    }
}

function quickAddAvailableUnit(unit: AvailableUnit): void {
    if (scannedUnits.value.some((u) => u.id_unit === unit.id_unit)) {
        return;
    }

    const requiredForBarang = requiredUnitsByBarang.value[unit.id_barang] ?? 0;
    const alreadyForBarang = scannedUnits.value.filter(
        (u) => u.id_barang === unit.id_barang,
    ).length;

    if (
        scannedUnits.value.length >= totalRequiredUnits.value ||
        alreadyForBarang >= requiredForBarang
    ) {
        const msg = `Kuota unit fisik untuk barang ini sudah lengkap.`;
        setFeedback('error', msg);
        toast.error(msg);
        return;
    }

    scannedUnits.value = [...scannedUnits.value, unit];
    ensureInspectionDraft(unit);
    scannerRef.value?.playSuccessFeedback();
    const okMsg = `${unit.kode_aset} ditambahkan ke serah terima.`;
    setFeedback('success', okMsg);
    toast.success(okMsg);
}

function removeScannedUnit(idUnit: number): void {
    scannedUnits.value = scannedUnits.value.filter((u) => u.id_unit !== idUnit);
}

const approveForm = useForm({
    unit_ids: [] as number[],
    status_pembayaran: props.penyewaan.status_pembayaran,
    jenis_jaminan: (props.penyewaan.jenis_jaminan ?? 'tanpa_jaminan') as
        | 'tanpa_jaminan'
        | 'ktp_sim'
        | 'deposit_uang',
    nominal_deposit: Number(props.penyewaan.nominal_deposit ?? 0),
    inspeksi: [] as {
        id_unit: number;
        checklist: { item: string; ada: boolean }[];
        kondisi: string;
        catatan: string;
        foto: File | null;
    }[],
});

const isRejectProofOpen = ref(false);
const verifyProofForm = useForm({
    keputusan: 'terverifikasi' as 'terverifikasi' | 'ditolak',
    catatan_verifikasi_bayar: '',
});

function approvePaymentProof(): void {
    verifyProofForm.keputusan = 'terverifikasi';
    verifyProofForm.catatan_verifikasi_bayar = '';
    verifyProofForm.post(verifikasiBayar.url(props.penyewaan.id_penyewaan), {
        preserveScroll: true,
    });
}

function rejectPaymentProof(): void {
    verifyProofForm.keputusan = 'ditolak';
    verifyProofForm.post(verifikasiBayar.url(props.penyewaan.id_penyewaan), {
        preserveScroll: true,
        onSuccess: () => {
            isRejectProofOpen.value = false;
        },
    });
}

const depositForm = useForm({
    jenis_jaminan: (props.penyewaan.jenis_jaminan ?? 'tanpa_jaminan') as
        | 'tanpa_jaminan'
        | 'ktp_sim'
        | 'deposit_uang',
    nominal_deposit: Number(props.penyewaan.nominal_deposit ?? 0),
    status_deposit: (props.penyewaan.status_deposit ?? 'tidak_ada') as
        | 'tidak_ada'
        | 'ditahan'
        | 'dikembalikan'
        | 'dipotong_denda',
});

function saveDeposit(): void {
    if (depositForm.jenis_jaminan === 'tanpa_jaminan') {
        depositForm.nominal_deposit = 0;
        depositForm.status_deposit = 'tidak_ada';
    } else if (depositForm.status_deposit === 'tidak_ada') {
        depositForm.status_deposit = 'ditahan';
    }

    depositForm.patch(updateDepositRoute.url(props.penyewaan.id_penyewaan), {
        preserveScroll: true,
    });
}

function submitApprove(): void {
    approveForm.unit_ids = scannedUnits.value.map((u) => u.id_unit);
    approveForm.inspeksi = scannedUnits.value.map((u) => {
        const draft = inspectionDrafts.value[u.id_unit];
        return {
            id_unit: u.id_unit,
            checklist: draft?.checklist ?? [],
            kondisi: u.kondisi_fisik,
            catatan: draft?.catatan ?? '',
            foto: draft?.foto ?? null,
        };
    });
    approveForm.post(approve.url(props.penyewaan.id_penyewaan), {
        forceFormData: true,
        preserveScroll: true,
    });
}

const isRejectOpen = ref(false);
const rejectForm = useForm({
    catatan_penolakan: '',
});

function submitReject(): void {
    rejectForm.post(reject.url(props.penyewaan.id_penyewaan), {
        preserveScroll: true,
        onSuccess: () => {
            isRejectOpen.value = false;
        },
    });
}

function togglePaymentStatus(): void {
    const nextStatus =
        props.penyewaan.status_pembayaran === 'lunas' ? 'belum_bayar' : 'lunas';

    router.patch(
        payment.url(props.penyewaan.id_penyewaan),
        { status_pembayaran: nextStatus },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="`Verifikasi ${penyewaan.kode_transaksi}`" />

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
                    Kembali ke Antrean
                </Link>
            </Button>
            <AssetCodeTag
                :code="penyewaan.kode_transaksi"
                :color-hex="penyewaan.barang?.kategori?.kode_warna"
            />
        </div>

        <!-- Ringkasan Transaksi Card -->
        <section
            class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
        >
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h1 class="text-base leading-snug font-bold text-slate-900">
                        {{ penyewaan.barang?.nama_barang ?? '-' }}
                    </h1>
                    <p
                        class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500 tabular-nums"
                    >
                        <Calendar class="size-3.5 shrink-0" />
                        <span>
                            {{ penyewaan.jumlah_sewa }} unit ·
                            {{ penyewaan.durasi_hari }} hari ({{
                                formatTanggal(penyewaan.tgl_sewa)
                            }}
                            –
                            {{ formatTanggal(penyewaan.tgl_kembali_rencana) }})
                        </span>
                    </p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <StatusBadge :status="penyewaan.status" />
                    <StatusBadge
                        v-if="penyewaan.status !== 'ditolak'"
                        :status="penyewaan.status_pembayaran"
                        :label="
                            penyewaan.status_pembayaran === 'lunas'
                                ? 'Lunas'
                                : 'Belum Bayar'
                        "
                        :show-dot="false"
                    />
                </div>
            </div>

            <div
                class="mt-3.5 space-y-1.5 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
            >
                <div
                    class="flex flex-wrap items-center gap-1.5 font-semibold text-slate-900"
                >
                    <UserIcon class="size-3.5 text-slate-400" />
                    <span>{{ penyewaan.penyewa?.name ?? '-' }}</span>
                    <span
                        v-if="penyewaan.penyewa?.nik_identitas"
                        class="font-mono text-[11px] font-normal tracking-wider text-slate-500"
                    >
                        · NIK {{ penyewaan.penyewa.nik_identitas }}
                    </span>
                </div>
                <div
                    v-if="penyewaan.penyewa?.no_hp"
                    class="flex items-center gap-1.5 text-slate-600 tabular-nums"
                >
                    <Phone class="size-3.5 text-slate-400" />
                    <span>{{ penyewaan.penyewa.no_hp }}</span>
                </div>
                <p class="text-slate-500">
                    Keperluan: {{ penyewaan.keperluan }}
                </p>
            </div>

            <div
                class="mt-3.5 flex items-center justify-between border-t border-slate-100 pt-3"
            >
                <span class="text-xs font-medium text-slate-500">
                    Total Biaya Sewa
                    <span
                        v-if="penyewaan.metode_pembayaran"
                        class="ml-1 text-blue-700 uppercase"
                    >
                        ({{ penyewaan.metode_pembayaran }})
                    </span>
                </span>
                <span class="text-lg font-bold text-slate-900">
                    <CurrencyText
                        :amount="penyewaan.total_biaya_sewa"
                        free-label="Gratis"
                    />
                </span>
            </div>

            <!-- Multi-Item Breakdown -->
            <div
                v-if="penyewaan.items && penyewaan.items.length > 0"
                class="mt-3 space-y-1.5 rounded-xl border border-slate-200/80 bg-slate-50 p-3 text-xs"
            >
                <p
                    class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                >
                    Rincian Item ({{ penyewaan.items.length }} item)
                </p>
                <div
                    v-for="item in penyewaan.items"
                    :key="item.id"
                    class="flex items-center justify-between gap-2"
                >
                    <span class="font-medium text-slate-800">
                        {{ item.barang?.nama_barang ?? '-' }}
                        <span
                            v-if="item.nama_paket_snapshot"
                            class="text-[10px] font-semibold text-blue-700"
                        >
                            ({{ item.nama_paket_snapshot }})
                        </span>
                        × {{ item.jumlah }}
                    </span>
                    <span class="font-semibold text-slate-900 tabular-nums">
                        <CurrencyText :amount="item.subtotal" />
                    </span>
                </div>
            </div>
        </section>

        <!-- Payment Proof Verification Panel -->
        <section
            v-if="penyewaan.status !== 'ditolak' && penyewaan.bukti_bayar_path"
            class="space-y-3 rounded-xl border border-blue-200 bg-white p-4 shadow-sm"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <CreditCard class="size-4 text-blue-600" />
                    <h2 class="text-sm font-bold text-slate-900">
                        Verifikasi Bukti Pembayaran
                    </h2>
                </div>
                <StatusBadge
                    :status="
                        penyewaan.status_verifikasi_bayar === 'terverifikasi'
                            ? 'lunas'
                            : penyewaan.status_verifikasi_bayar === 'ditolak'
                              ? 'ditolak'
                              : 'menunggu'
                    "
                    :label="
                        penyewaan.status_verifikasi_bayar === 'terverifikasi'
                            ? 'Terverifikasi'
                            : penyewaan.status_verifikasi_bayar === 'ditolak'
                              ? 'Bukti Ditolak'
                              : 'Menunggu Verifikasi'
                    "
                />
            </div>

            <div
                class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3"
            >
                <img
                    :src="privateBuktiBayar.url(penyewaan.id_penyewaan)"
                    alt="Bukti Pembayaran"
                    class="size-16 rounded-lg border border-slate-200 bg-white object-cover"
                />
                <div class="min-w-0 flex-1 text-xs">
                    <p class="font-semibold text-slate-800">
                        Metode:
                        {{
                            (
                                penyewaan.metode_pembayaran ?? 'transfer'
                            ).toUpperCase()
                        }}
                    </p>
                    <p
                        v-if="penyewaan.catatan_verifikasi_bayar"
                        class="mt-0.5 text-slate-600"
                    >
                        Catatan: {{ penyewaan.catatan_verifikasi_bayar }}
                    </p>
                </div>
                <a
                    :href="privateBuktiBayar.url(penyewaan.id_penyewaan)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-[38px] items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    <ExternalLink class="size-3.5" />
                    Buka
                </a>
            </div>

            <div
                v-if="penyewaan.status_verifikasi_bayar !== 'terverifikasi'"
                class="grid grid-cols-2 gap-2"
            >
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-[44px] rounded-xl border-rose-300 text-rose-700 hover:bg-rose-50"
                    :disabled="verifyProofForm.processing"
                    @click="isRejectProofOpen = true"
                >
                    <XCircle class="size-4" />
                    Tolak Bukti
                </Button>
                <Button
                    type="button"
                    class="min-h-[44px] rounded-xl bg-blue-600 font-bold text-white hover:bg-blue-700"
                    :disabled="verifyProofForm.processing"
                    @click="approvePaymentProof"
                >
                    <CheckCircle2 class="size-4" />
                    Verifikasi Lunas
                </Button>
            </div>
        </section>

        <!-- Handover Flow for status ==='menunggu' -->
        <template v-if="penyewaan.status === 'menunggu'">
            <section
                v-if="requiresUnitScan"
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Scan QR Unit Fisik
                            </h2>
                            <p class="text-xs text-slate-500">
                                Pindai stiker QR unit yang akan diserahkan ke
                                penyewa.
                            </p>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-bold tabular-nums"
                            :class="
                                scannedUnits.length === totalRequiredUnits
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-amber-100 text-amber-800'
                            "
                        >
                            {{ scannedUnits.length }} /
                            {{ totalRequiredUnits }} terpindai
                        </span>
                    </div>

                    <!-- Progress Bar -->
                    <div
                        class="h-2 w-full overflow-hidden rounded-full bg-slate-100"
                    >
                        <div
                            class="h-full rounded-full bg-blue-600 transition-all"
                            :style="{ width: `${scanProgressPercent}%` }"
                        />
                    </div>
                </div>

                <QrScanner
                    ref="scannerRef"
                    manual-placeholder="Ketik kode aset (mis. CAM-0001)"
                    manual-button-label="Tambah"
                    :disabled="isLookingUp"
                    :feedback-status="scanFeedbackStatus"
                    :feedback-message="scanFeedbackMessage"
                    @scan="handleScanCode"
                />

                <InputError :message="approveForm.errors.unit_ids" />

                <!-- Scanned Units List -->
                <div class="space-y-2">
                    <p
                        class="text-xs font-semibold text-slate-600 tabular-nums"
                    >
                        Unit Terpindai ({{ scannedUnits.length }} /
                        {{ penyewaan.jumlah_sewa }})
                    </p>
                    <div
                        v-for="u in scannedUnits"
                        :key="u.id_unit"
                        class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <AssetCodeTag
                                    :code="u.kode_aset"
                                    :color-hex="
                                        penyewaan.barang?.kategori?.kode_warna
                                    "
                                />
                                <p class="truncate text-xs text-slate-600">
                                    {{ u.lokasi_gudang }}
                                    {{ u.kode_rak ? `· ${u.kode_rak}` : '' }} ·
                                    {{ u.kondisi_fisik }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                size="icon"
                                variant="ghost"
                                class="size-10 shrink-0 text-rose-600 hover:bg-rose-100 hover:text-rose-700"
                                aria-label="Hapus unit dari serah terima"
                                @click="removeScannedUnit(u.id_unit)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>

                        <!-- Before-Handover Checklist & Optional Photo -->
                        <div
                            v-if="inspectionDrafts[u.id_unit]"
                            class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-3"
                        >
                            <p
                                class="flex items-center gap-1.5 text-[11px] font-bold text-blue-700 uppercase"
                            >
                                <ClipboardCheck class="size-3.5" />
                                Inspeksi Serah Terima (Before)
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <label
                                    v-for="(ck, cIdx) in inspectionDrafts[
                                        u.id_unit
                                    ].checklist"
                                    :key="`${u.id_unit}-ck-${cIdx}`"
                                    class="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 text-xs font-medium transition"
                                    :class="
                                        ck.ada
                                            ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                                            : 'border-slate-200 bg-slate-50 text-slate-500'
                                    "
                                >
                                    <input
                                        v-model="ck.ada"
                                        type="checkbox"
                                        class="size-3.5 accent-blue-600"
                                    />
                                    <span>{{ ck.item }}</span>
                                </label>
                            </div>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <Input
                                    v-model="
                                        inspectionDrafts[u.id_unit].catatan
                                    "
                                    placeholder="Catatan kondisi awal (opsional)"
                                    class="min-h-[38px] bg-slate-50 text-xs"
                                />
                                <label
                                    class="flex min-h-[38px] cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-dashed border-blue-300 bg-blue-50/50 px-3 text-xs font-semibold text-blue-700 transition hover:bg-blue-50"
                                >
                                    <Camera class="size-3.5" />
                                    <span>{{
                                        inspectionDrafts[u.id_unit].foto
                                            ? 'Ganti Foto Before'
                                            : 'Ambil / Unggah Foto'
                                    }}</span>
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        capture="environment"
                                        class="sr-only"
                                        @change="
                                            handleBeforePhotoChange(
                                                u.id_unit,
                                                $event,
                                            )
                                        "
                                    />
                                </label>
                            </div>
                            <img
                                v-if="inspectionDrafts[u.id_unit].previewUrl"
                                :src="inspectionDrafts[u.id_unit].previewUrl!"
                                alt="Pratinjau foto serah terima"
                                class="max-h-28 rounded-lg border border-slate-200 object-cover"
                            />
                        </div>
                    </div>
                    <p
                        v-if="scannedUnits.length === 0"
                        class="rounded-xl border border-dashed border-slate-200 py-4 text-center text-xs text-slate-400"
                    >
                        Belum ada unit fisik yang dipindai.
                    </p>
                </div>

                <!-- Quick Pick Available Units -->
                <div
                    v-if="
                        availableUnits.length > 0 &&
                        scannedUnits.length < penyewaan.jumlah_sewa
                    "
                    class="space-y-2 border-t border-slate-100 pt-3"
                >
                    <p class="text-xs font-medium text-slate-500">
                        Unit tersedia di gudang (ketuk untuk tambah cepat):
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-for="avail in availableUnits"
                            :key="avail.id_unit"
                            type="button"
                            variant="outline"
                            class="min-h-[38px] rounded-lg border-slate-200 bg-white font-mono text-xs font-semibold tracking-wider text-slate-800 hover:border-blue-400 hover:bg-blue-50"
                            :disabled="
                                scannedUnits.some(
                                    (s) => s.id_unit === avail.id_unit,
                                )
                            "
                            @click="quickAddAvailableUnit(avail)"
                        >
                            <Plus class="size-3.5 text-blue-600" />
                            {{ avail.kode_aset }}
                        </Button>
                    </div>
                </div>
            </section>

            <!-- Payment Status Selection at Handover -->
            <section
                class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <Label class="text-xs font-bold text-slate-700">
                    Status Pembayaran Sewa Saat Serah Terima
                </Label>
                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        class="flex min-h-[48px] items-center justify-center rounded-xl border px-3 text-sm font-semibold transition-all"
                        :class="
                            approveForm.status_pembayaran === 'belum_bayar'
                                ? 'border-amber-500 bg-amber-50 text-amber-900 ring-2 ring-amber-500/20'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                        "
                        @click="approveForm.status_pembayaran = 'belum_bayar'"
                    >
                        Belum Bayar
                    </button>
                    <button
                        type="button"
                        class="flex min-h-[48px] items-center justify-center rounded-xl border px-3 text-sm font-semibold transition-all"
                        :class="
                            approveForm.status_pembayaran === 'lunas'
                                ? 'border-emerald-600 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-500/20'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                        "
                        @click="approveForm.status_pembayaran = 'lunas'"
                    >
                        Sudah Lunas
                    </button>
                </div>
            </section>

            <!-- Collateral / Deposit Selection at Handover -->
            <section
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
            >
                <Label
                    class="flex items-center gap-1.5 text-xs font-bold text-slate-700"
                >
                    <ShieldCheck class="size-4 text-blue-600" />
                    Jaminan / Deposit Saat Serah Terima
                </Label>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        type="button"
                        class="min-h-[44px] rounded-xl border px-2 text-xs font-semibold transition"
                        :class="
                            approveForm.jenis_jaminan === 'tanpa_jaminan'
                                ? 'border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-500/20'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="
                            approveForm.jenis_jaminan = 'tanpa_jaminan';
                            approveForm.nominal_deposit = 0;
                        "
                    >
                        Tanpa Jaminan
                    </button>
                    <button
                        type="button"
                        class="min-h-[44px] rounded-xl border px-2 text-xs font-semibold transition"
                        :class="
                            approveForm.jenis_jaminan === 'ktp_sim'
                                ? 'border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-500/20'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="
                            approveForm.jenis_jaminan = 'ktp_sim';
                            approveForm.nominal_deposit = 0;
                        "
                    >
                        KTP / SIM Asli
                    </button>
                    <button
                        type="button"
                        class="min-h-[44px] rounded-xl border px-2 text-xs font-semibold transition"
                        :class="
                            approveForm.jenis_jaminan === 'deposit_uang'
                                ? 'border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-500/20'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="approveForm.jenis_jaminan = 'deposit_uang'"
                    >
                        Deposit Uang
                    </button>
                </div>
                <div
                    v-if="approveForm.jenis_jaminan === 'deposit_uang'"
                    class="space-y-1"
                >
                    <Label for="approve-deposit" class="text-xs text-slate-600"
                        >Nominal Deposit (Rp)</Label
                    >
                    <Input
                        id="approve-deposit"
                        v-model.number="approveForm.nominal_deposit"
                        type="number"
                        min="0"
                        step="10000"
                        placeholder="500000"
                        class="font-mono tabular-nums"
                    />
                </div>
            </section>

            <!-- Thumb-Friendly Action Bar -->
            <div class="grid grid-cols-3 gap-2.5">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-[48px] rounded-xl border-rose-300 bg-white font-semibold text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                    @click="isRejectOpen = true"
                >
                    <XCircle class="size-4" />
                    Tolak
                </Button>
                <Button
                    type="button"
                    class="col-span-2 min-h-[48px] rounded-xl bg-blue-600 font-bold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    :disabled="!canApprove || approveForm.processing"
                    @click="submitApprove"
                >
                    <CheckCircle2 class="size-5" />
                    {{
                        approveForm.processing
                            ? 'Memproses...'
                            : 'Konfirmasi Serah Terima'
                    }}
                </Button>
            </div>
        </template>

        <!-- Active Loan View for status ==='disetujui' -->
        <template v-else-if="penyewaan.status === 'disetujui'">
            <section
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Unit Fisik Sedang Disewa
                </h2>
                <div class="space-y-2">
                    <div
                        v-for="u in penyewaan.units"
                        :key="u.id"
                        class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5"
                    >
                        <AssetCodeTag
                            :code="u.unit?.kode_aset ?? '-'"
                            :color-hex="penyewaan.barang?.kategori?.kode_warna"
                        />
                        <StatusBadge
                            :status="u.kondisi_keluar"
                            :label="`Keluar: ${u.kondisi_keluar}`"
                        />
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-[48px] rounded-xl border-slate-300 bg-white font-semibold text-slate-700 hover:bg-slate-50"
                    @click="togglePaymentStatus"
                >
                    {{
                        penyewaan.status_pembayaran === 'lunas'
                            ? 'Ubah ke Belum Bayar'
                            : 'Konfirmasi Sewa Lunas'
                    }}
                </Button>
                <Button
                    as-child
                    class="min-h-[48px] rounded-xl bg-blue-600 font-bold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                >
                    <Link :href="pengembalianShow(penyewaan.id_penyewaan)">
                        <PackageCheck class="size-5" />
                        Proses Pengembalian
                    </Link>
                </Button>
            </div>

            <!-- 1-Click WhatsApp Reminder & KYC Status -->
            <div
                v-if="
                    penyewaan.wa_reminder_url ||
                    penyewaan.penyewa?.kyc_status === 'menunggu_verifikasi'
                "
                class="flex flex-wrap gap-2"
            >
                <a
                    v-if="penyewaan.wa_reminder_url"
                    :href="penyewaan.wa_reminder_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100"
                >
                    <MessageCircle class="size-4" />
                    Kirim Pengingat WA ke Penyewa
                </a>
                <a
                    v-if="
                        penyewaan.penyewa?.has_kyc_foto && penyewaan.penyewa?.id
                    "
                    :href="privateKycRoute.url(penyewaan.penyewa.id)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3.5 text-xs font-semibold text-blue-700 hover:bg-blue-100"
                >
                    <ExternalLink class="size-3.5" />
                    Lihat KTP KYC
                </a>
                <Button
                    v-if="
                        penyewaan.penyewa?.kyc_status === 'menunggu_verifikasi'
                    "
                    type="button"
                    class="min-h-[44px] rounded-xl bg-blue-600 text-xs font-bold text-white hover:bg-blue-700"
                    @click="quickApproveKyc"
                >
                    Verifikasi KYC
                </Button>
            </div>

            <!-- Deposit Management Card for Active Loan -->
            <section
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2
                        class="flex items-center gap-1.5 text-sm font-bold text-slate-900"
                    >
                        <ShieldCheck class="size-4 text-blue-600" />
                        Jaminan / Deposit Transaksi
                    </h2>
                    <StatusBadge
                        :status="
                            penyewaan.status_deposit === 'dikembalikan'
                                ? 'selesai'
                                : penyewaan.status_deposit === 'ditahan'
                                  ? 'aktif'
                                  : 'menunggu'
                        "
                        :label="
                            (penyewaan.status_deposit ?? 'tidak_ada').replace(
                                '_',
                                ' ',
                            )
                        "
                    />
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <select
                        v-model="depositForm.jenis_jaminan"
                        class="flex h-10 rounded-xl border border-slate-300 bg-white px-3 text-xs font-medium text-slate-900"
                    >
                        <option value="tanpa_jaminan">Tanpa Jaminan</option>
                        <option value="ktp_sim">KTP / SIM Asli</option>
                        <option value="deposit_uang">Deposit Uang</option>
                    </select>
                    <Input
                        v-if="depositForm.jenis_jaminan === 'deposit_uang'"
                        v-model.number="depositForm.nominal_deposit"
                        type="number"
                        min="0"
                        step="10000"
                        placeholder="Nominal (Rp)"
                        class="h-10 rounded-xl font-mono text-xs tabular-nums"
                    />
                    <select
                        v-if="depositForm.jenis_jaminan !== 'tanpa_jaminan'"
                        v-model="depositForm.status_deposit"
                        class="flex h-10 rounded-xl border border-slate-300 bg-white px-3 text-xs font-medium text-slate-900"
                    >
                        <option value="ditahan">Ditahan</option>
                        <option value="dikembalikan">Dikembalikan</option>
                        <option value="dipotong_denda">Dipotong Denda</option>
                    </select>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-[42px] w-full rounded-xl font-semibold"
                    :disabled="depositForm.processing"
                    @click="saveDeposit"
                >
                    {{
                        depositForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan Status Jaminan / Deposit'
                    }}
                </Button>
            </section>

            <!-- Cetak Struk Serah Terima -->
            <section
                class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">
                        Cetak Struk Serah Terima
                    </h2>
                    <span class="text-[11px] text-slate-500"
                        >PDF Siap Cetak</span
                    >
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <a
                        :href="
                            strukShow.url(penyewaan.id_penyewaan, {
                                query: { format: 'thermal' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[46px] items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <Printer class="size-4" />
                        Struk Thermal
                    </a>
                    <a
                        :href="
                            strukShow.url(penyewaan.id_penyewaan, {
                                query: { format: 'a5' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[46px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-50 active:scale-[0.98]"
                    >
                        <FileText class="size-4" />
                        Bukti A5
                    </a>
                </div>
            </section>
        </template>

        <!-- Completed Return View for status ==='dikembalikan' -->
        <template v-else-if="penyewaan.status === 'dikembalikan'">
            <section
                v-if="penyewaan.units.length > 0"
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Unit Fisik Dikembalikan
                </h2>
                <div class="space-y-2">
                    <div
                        v-for="u in penyewaan.units"
                        :key="u.id"
                        class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5"
                    >
                        <AssetCodeTag
                            :code="u.unit?.kode_aset ?? '-'"
                            :color-hex="penyewaan.barang?.kategori?.kode_warna"
                        />
                        <StatusBadge
                            :status="u.kondisi_kembali ?? u.kondisi_keluar"
                            :label="`Kembali: ${u.kondisi_kembali ?? u.kondisi_keluar}`"
                        />
                    </div>
                </div>
            </section>

            <section
                v-if="penyewaan.pengembalian"
                class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 text-xs shadow-2xs"
            >
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Tanggal Kembali Aktual</span>
                    <span class="font-semibold text-slate-900 tabular-nums">
                        {{ formatTanggal(penyewaan.pengembalian.tgl_kembali) }}
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Denda Keterlambatan</span>
                    <span class="font-bold text-slate-900">
                        <CurrencyText
                            :amount="penyewaan.pengembalian.total_denda"
                        />
                    </span>
                </div>
                <div
                    v-if="
                        Number(penyewaan.pengembalian.denda_kerusakan ?? 0) > 0
                    "
                    class="flex items-center justify-between"
                >
                    <span class="text-slate-500">Denda Kerusakan / Hilang</span>
                    <span class="font-bold text-rose-700">
                        <CurrencyText
                            :amount="
                                penyewaan.pengembalian.denda_kerusakan ?? 0
                            "
                        />
                    </span>
                </div>
                <p
                    v-if="penyewaan.pengembalian.keterangan_denda_kerusakan"
                    class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11px] text-rose-800"
                >
                    Ket. Kerusakan:
                    {{ penyewaan.pengembalian.keterangan_denda_kerusakan }}
                </p>
            </section>

            <!-- Side-by-Side Before vs After Inspection Photos -->
            <section
                v-if="
                    penyewaan.units.some(
                        (u) => u.inspeksi_before || u.inspeksi_after,
                    )
                "
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Perbandingan Inspeksi Before &ndash; After
                </h2>
                <div
                    v-for="u in penyewaan.units.filter(
                        (row) => row.inspeksi_before || row.inspeksi_after,
                    )"
                    :key="`ba-${u.id}`"
                    class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs sm:grid-cols-2"
                >
                    <div class="space-y-1.5">
                        <p class="font-bold text-blue-700">
                            Before · {{ u.unit?.kode_aset ?? '-' }}
                        </p>
                        <template v-if="u.inspeksi_before">
                            <p class="text-slate-600">
                                Kondisi:
                                <strong class="capitalize">{{
                                    u.inspeksi_before.kondisi
                                }}</strong>
                            </p>
                            <p
                                v-if="u.inspeksi_before.catatan"
                                class="text-slate-500"
                            >
                                {{ u.inspeksi_before.catatan }}
                            </p>
                            <img
                                v-if="u.inspeksi_before.foto_url"
                                :src="u.inspeksi_before.foto_url"
                                alt="Foto Before"
                                class="max-h-36 w-full rounded-lg border border-slate-200 object-cover"
                            />
                        </template>
                        <p v-else class="text-slate-400 italic">-</p>
                    </div>
                    <div class="space-y-1.5">
                        <p class="font-bold text-emerald-700">
                            After · {{ u.unit?.kode_aset ?? '-' }}
                        </p>
                        <template v-if="u.inspeksi_after">
                            <p class="text-slate-600">
                                Kondisi:
                                <strong class="capitalize">{{
                                    u.inspeksi_after.kondisi
                                }}</strong>
                            </p>
                            <p
                                v-if="u.inspeksi_after.catatan"
                                class="text-slate-500"
                            >
                                {{ u.inspeksi_after.catatan }}
                            </p>
                            <img
                                v-if="u.inspeksi_after.foto_url"
                                :src="u.inspeksi_after.foto_url"
                                alt="Foto After"
                                class="max-h-36 w-full rounded-lg border border-slate-200 object-cover"
                            />
                        </template>
                        <p v-else class="text-slate-400 italic">-</p>
                    </div>
                </div>
            </section>

            <section
                class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">
                        Cetak Struk Pengembalian
                    </h2>
                    <span class="text-[11px] text-slate-500"
                        >PDF Siap Cetak</span
                    >
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <a
                        :href="
                            strukShow.url(penyewaan.id_penyewaan, {
                                query: { format: 'thermal' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[46px] items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <Printer class="size-4" />
                        Struk Thermal
                    </a>
                    <a
                        :href="
                            strukShow.url(penyewaan.id_penyewaan, {
                                query: { format: 'a5' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[46px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-50 active:scale-[0.98]"
                    >
                        <FileText class="size-4" />
                        Bukti A5
                    </a>
                </div>
            </section>
        </template>

        <!-- Reject Payment Proof Dialog -->
        <Dialog v-model:open="isRejectProofOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Tolak Bukti Pembayaran</DialogTitle>
                    <DialogDescription>
                        Berikan alasan agar penyewa dapat mengunggah ulang bukti
                        bayar yang valid.
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="rejectPaymentProof" class="space-y-4">
                    <div class="space-y-1.5">
                        <Label for="reject-proof-note">Alasan Penolakan</Label>
                        <textarea
                            id="reject-proof-note"
                            v-model="verifyProofForm.catatan_verifikasi_bayar"
                            rows="3"
                            required
                            placeholder="Contoh: Nominal transfer tidak sesuai / foto buram tidak terbaca."
                            class="flex min-h-24 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus-visible:border-rose-500 focus-visible:ring-2 focus-visible:ring-rose-500/20"
                        />
                        <InputError
                            :message="
                                verifyProofForm.errors.catatan_verifikasi_bayar
                            "
                        />
                    </div>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isRejectProofOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="verifyProofForm.processing"
                        >
                            Tolak Bukti
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Reject Dialog -->
        <Dialog v-model:open="isRejectOpen">
            <DialogContent class="border-slate-200 bg-white sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Tolak Pengajuan Penyewaan</DialogTitle>
                    <DialogDescription>
                        Wajib cantumkan alasan penolakan agar penyewa menerima
                        informasi yang jelas.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitReject" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="reject-reason">Alasan Penolakan</Label>
                        <textarea
                            id="reject-reason"
                            v-model="rejectForm.catatan_penolakan"
                            rows="3"
                            required
                            placeholder="Contoh: Unit sedang dalam jadwal kalibrasi / identitas penyewa belum diverifikasi."
                            class="flex min-h-24 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm shadow-2xs outline-none focus-visible:border-rose-500 focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-rose-500/20"
                        />
                        <InputError
                            :message="rejectForm.errors.catatan_penolakan"
                        />
                    </div>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-[44px]"
                            @click="isRejectOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            class="min-h-[44px] bg-rose-600 text-white hover:bg-rose-700"
                            :disabled="rejectForm.processing"
                        >
                            {{
                                rejectForm.processing
                                    ? 'Menyimpan...'
                                    : 'Tolak Pengajuan'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
