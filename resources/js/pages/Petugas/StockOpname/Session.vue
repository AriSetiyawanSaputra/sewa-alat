<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CloudUpload,
    Download,
    ExternalLink,
    FileText,
    HardDrive,
    Lock,
    Trash2,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import QrScanner from '@/components/QrScanner.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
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
import { Label } from '@/components/ui/label';
import { finalize, index, pdf, sync } from '@/routes/petugas/stock-opname';
import { formatTanggal } from '@/utils/format';

type ExpectedUnit = {
    id_unit: number;
    kode_aset: string;
    kode_rak: string | null;
    status_unit: string;
    kondisi_fisik: string;
    lokasi_gudang: string;
    barang: {
        nama_barang: string;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
};

type OpnameDetail = {
    id: number;
    id_unit: number;
    status_temuan: 'cocok' | 'salah_lokasi' | 'hilang';
    waktu_scan: string | null;
    unit: {
        id_unit: number;
        kode_aset: string;
        lokasi_gudang: string;
        kode_rak: string | null;
        barang: {
            nama_barang: string;
        } | null;
    } | null;
};

type OpnameSession = {
    id_opname: number;
    lokasi_gudang: string;
    tgl_opname: string;
    status: 'berjalan' | 'selesai';
    catatan: string | null;
    petugas: { name: string } | null;
    details: OpnameDetail[];
};

const props = defineProps<{
    opname: OpnameSession;
    expectedUnits: ExpectedUnit[];
    borrowedCount: number;
}>();

defineOptions({
    layout: {
        title: 'Sesi Stock Opname',
    },
});

const storageKey = `sewaalat_opname_scans_${props.opname.id_opname}`;
const localScannedCodes = ref<string[]>([]);
const catatan = ref(props.opname.catatan ?? '');
const isFinalizeDialogOpen = ref(false);
const scanFeedbackStatus = ref<'idle' | 'success' | 'error'>('idle');
const scanFeedbackMessage = ref<string | null>(null);

const syncedCodesSet = computed(() => {
    const set = new Set<string>();
    for (const d of props.opname.details) {
        if (d.unit?.kode_aset && d.status_temuan !== 'hilang') {
            set.add(d.unit.kode_aset.toUpperCase());
        }
    }
    return set;
});

const expectedCodeSet = computed(
    () => new Set(props.expectedUnits.map((u) => u.kode_aset.toUpperCase())),
);

const allScannedCodesSet = computed(() => {
    const merged = new Set<string>(syncedCodesSet.value);
    for (const code of localScannedCodes.value) {
        merged.add(code.toUpperCase());
    }
    return merged;
});

const unsyncedLocalCodes = computed(() =>
    localScannedCodes.value.filter(
        (code) => !syncedCodesSet.value.has(code.toUpperCase()),
    ),
);

const liveCocokCount = computed(
    () =>
        props.expectedUnits.filter((u) =>
            allScannedCodesSet.value.has(u.kode_aset.toUpperCase()),
        ).length,
);

const liveBelumTerpindaiCount = computed(
    () => props.expectedUnits.length - liveCocokCount.value,
);

const liveSalahLokasiCodes = computed(() =>
    Array.from(allScannedCodesSet.value).filter(
        (code) => !expectedCodeSet.value.has(code),
    ),
);

const scanProgressPercent = computed(() => {
    if (props.expectedUnits.length === 0) {
        return 100;
    }
    return Math.min(
        100,
        Math.round((liveCocokCount.value / props.expectedUnits.length) * 100),
    );
});

onMounted(() => {
    if (props.opname.status === 'selesai') {
        try {
            window.localStorage.removeItem(storageKey);
        } catch {
            // ignore storage errors
        }
        return;
    }

    try {
        const raw = window.localStorage.getItem(storageKey);
        if (raw) {
            const parsed = JSON.parse(raw) as unknown;
            if (Array.isArray(parsed)) {
                localScannedCodes.value = parsed.filter(
                    (item): item is string => typeof item === 'string',
                );
            }
        }
    } catch {
        localScannedCodes.value = [];
    }
});

watch(
    localScannedCodes,
    (codes) => {
        if (props.opname.status !== 'berjalan') {
            return;
        }
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(codes));
        } catch {
            // ignore storage quota errors
        }
    },
    { deep: true },
);

function handleScan(code: string): void {
    const normalized = code.trim().toUpperCase();
    if (!normalized || props.opname.status !== 'berjalan') {
        return;
    }

    if (allScannedCodesSet.value.has(normalized)) {
        const msg = `Unit ${normalized} sudah tercatat terpindai.`;
        scanFeedbackStatus.value = 'success';
        scanFeedbackMessage.value = msg;
        toast.info(msg);
        return;
    }

    localScannedCodes.value = [normalized, ...localScannedCodes.value];

    if (expectedCodeSet.value.has(normalized)) {
        const msg = `${normalized} — Cocok di ${props.opname.lokasi_gudang}`;
        scanFeedbackStatus.value = 'success';
        scanFeedbackMessage.value = msg;
        toast.success(msg);
    } else {
        const msg = `${normalized} — Terdeteksi di luar daftar ${props.opname.lokasi_gudang} (Salah Lokasi / Tidak Terdaftar)`;
        scanFeedbackStatus.value = 'error';
        scanFeedbackMessage.value = msg;
        toast.warning(msg);
    }
}

function removeLocalCode(code: string): void {
    localScannedCodes.value = localScannedCodes.value.filter((c) => c !== code);
}

const syncForm = useForm({
    kode_asets: [] as string[],
    catatan: '',
});

function handleSync(): void {
    syncForm.kode_asets = Array.from(allScannedCodesSet.value);
    syncForm.catatan = catatan.value;

    syncForm.post(sync.url(props.opname.id_opname), {
        preserveScroll: true,
        onSuccess: () => {
            localScannedCodes.value = [];
            try {
                window.localStorage.removeItem(storageKey);
            } catch {
                // ignore
            }
        },
    });
}

const finalizeForm = useForm({
    kode_asets: [] as string[],
    catatan: '',
});

function handleFinalize(): void {
    finalizeForm.kode_asets = Array.from(allScannedCodesSet.value);
    finalizeForm.catatan = catatan.value;

    finalizeForm.post(finalize.url(props.opname.id_opname), {
        preserveScroll: true,
        onSuccess: () => {
            isFinalizeDialogOpen.value = false;
            localScannedCodes.value = [];
            try {
                window.localStorage.removeItem(storageKey);
            } catch {
                // ignore
            }
        },
    });
}

const finishedSummary = computed(() => ({
    cocok: props.opname.details.filter((d) => d.status_temuan === 'cocok')
        .length,
    salah_lokasi: props.opname.details.filter(
        (d) => d.status_temuan === 'salah_lokasi',
    ).length,
    hilang: props.opname.details.filter((d) => d.status_temuan === 'hilang')
        .length,
}));
</script>

<template>
    <Head :title="`Stock Opname #${opname.id_opname}`" />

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
                    Daftar Opname
                </Link>
            </Button>
            <div class="flex items-center gap-1.5">
                <AssetCodeTag :code="`OPN-#${opname.id_opname}`" />
                <StatusBadge :status="opname.status" />
            </div>
        </div>

        <!-- Session Status & Progress Summary Card -->
        <section
            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h1 class="text-base font-bold text-slate-900">
                        {{ opname.lokasi_gudang }}
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-500 tabular-nums">
                        {{ formatTanggal(opname.tgl_opname) }} · Petugas:
                        {{ opname.petugas?.name ?? '-' }}
                    </p>
                    <p
                        v-if="borrowedCount > 0"
                        class="mt-1 text-[11px] font-medium text-blue-700 tabular-nums"
                    >
                        {{ borrowedCount }} unit sedang dipinjam (dikecualikan
                        dari daftar hilang)
                    </p>
                </div>
                <span
                    v-if="opname.status === 'berjalan'"
                    class="inline-flex shrink-0 items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700"
                >
                    <HardDrive class="size-3" />
                    <span>Auto-Save Lokal</span>
                </span>
            </div>

            <!-- Live Progress Bar -->
            <div v-if="opname.status === 'berjalan'" class="space-y-1.5">
                <div
                    class="flex items-center justify-between text-xs tabular-nums"
                >
                    <span class="font-medium text-slate-600">
                        Progres Pindaian Gudang
                    </span>
                    <span class="font-bold text-emerald-700">
                        {{ liveCocokCount }} / {{ expectedUnits.length }} unit
                        ({{ scanProgressPercent }}%)
                    </span>
                </div>
                <div
                    class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100"
                >
                    <div
                        class="h-full rounded-full bg-blue-600 transition-all"
                        :style="{ width: `${scanProgressPercent}%` }"
                    />
                </div>
            </div>

            <!-- 3-Column Semantic Stats -->
            <div class="grid grid-cols-3 gap-2.5 text-center">
                <div
                    class="rounded-xl border border-emerald-200 bg-emerald-50 p-2.5"
                >
                    <p class="text-xl font-bold text-emerald-800 tabular-nums">
                        {{
                            opname.status === 'berjalan'
                                ? liveCocokCount
                                : finishedSummary.cocok
                        }}
                    </p>
                    <p class="text-[11px] font-semibold text-emerald-700/80">
                        Cocok
                    </p>
                </div>
                <div
                    class="rounded-xl border border-amber-200 bg-amber-50 p-2.5"
                >
                    <p class="text-xl font-bold text-amber-800 tabular-nums">
                        {{
                            opname.status === 'berjalan'
                                ? liveSalahLokasiCodes.length
                                : finishedSummary.salah_lokasi
                        }}
                    </p>
                    <p class="text-[11px] font-semibold text-amber-700/80">
                        Salah Lokasi
                    </p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-2.5">
                    <p class="text-xl font-bold text-rose-800 tabular-nums">
                        {{
                            opname.status === 'berjalan'
                                ? liveBelumTerpindaiCount
                                : finishedSummary.hilang
                        }}
                    </p>
                    <p class="text-[11px] font-semibold text-rose-700/80">
                        {{
                            opname.status === 'berjalan'
                                ? 'Belum Scan'
                                : 'Hilang'
                        }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Active Scanning Mode -->
        <template v-if="opname.status === 'berjalan'">
            <section
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Scan QR Unit Gudang
                        </h2>
                        <p class="text-xs text-slate-500">
                            Progres disimpan otomatis di
                            <code>localStorage</code> agar aman jika koneksi
                            terputus.
                        </p>
                    </div>
                    <span
                        v-if="unsyncedLocalCodes.length > 0"
                        class="inline-flex shrink-0 items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 tabular-nums"
                    >
                        {{ unsyncedLocalCodes.length }} lokal
                    </span>
                </div>

                <QrScanner
                    manual-placeholder="Ketik kode aset (mis. CAM-0001)"
                    manual-button-label="Scan"
                    :feedback-status="scanFeedbackStatus"
                    :feedback-message="scanFeedbackMessage"
                    @scan="handleScan"
                />

                <!-- Unsynced Local Scans -->
                <div
                    v-if="unsyncedLocalCodes.length > 0"
                    class="space-y-2 rounded-xl border border-amber-200 bg-amber-50/70 p-3"
                >
                    <p class="text-xs font-bold text-amber-900">
                        Antrean Tersimpan di Perangkat (Belum Disinkronkan):
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-for="code in unsyncedLocalCodes"
                            :key="code"
                            class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-white px-2 py-1 font-mono text-xs font-semibold tracking-wider text-slate-800"
                        >
                            {{ code }}
                            <button
                                type="button"
                                class="ml-0.5 rounded p-0.5 text-rose-600 hover:bg-rose-50"
                                title="Hapus dari antrean lokal"
                                @click="removeLocalCode(code)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </span>
                    </div>
                </div>
            </section>

            <!-- Live Out-of-Location Feed -->
            <section
                v-if="liveSalahLokasiCodes.length > 0"
                class="space-y-2 rounded-xl border border-rose-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="text-sm font-bold text-rose-800">
                    Terdeteksi di Luar Daftar {{ opname.lokasi_gudang }} ({{
                        liveSalahLokasiCodes.length
                    }})
                </h2>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="code in liveSalahLokasiCodes"
                        :key="code"
                        class="flex items-center justify-between gap-2 py-2.5"
                    >
                        <AssetCodeTag :code="code" />
                        <StatusBadge status="salah_lokasi" />
                    </div>
                </div>
            </section>

            <!-- Real-Time Expected Warehouse Units Checklist -->
            <section
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="mb-2 text-sm font-bold text-slate-900 tabular-nums">
                    Daftar Unit di {{ opname.lokasi_gudang }} ({{
                        liveCocokCount
                    }}
                    / {{ expectedUnits.length }})
                </h2>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="u in expectedUnits"
                        :key="u.id_unit"
                        class="flex items-center justify-between gap-2 py-3 text-xs"
                    >
                        <div class="min-w-0 space-y-1">
                            <AssetCodeTag
                                :code="u.kode_aset"
                                :color-hex="u.barang?.kategori?.kode_warna"
                            />
                            <p class="truncate font-medium text-slate-700">
                                {{ u.barang?.nama_barang ?? '-' }}
                                <span
                                    v-if="u.kode_rak"
                                    class="font-mono text-slate-500"
                                >
                                    · {{ u.kode_rak }}
                                </span>
                            </p>
                        </div>
                        <StatusBadge
                            v-if="
                                allScannedCodesSet.has(
                                    u.kode_aset.toUpperCase(),
                                )
                            "
                            status="cocok"
                            label="Cocok"
                        />
                        <StatusBadge
                            v-else
                            status="menunggu"
                            label="Belum Scan"
                        />
                    </div>
                </div>
            </section>

            <!-- Audit Note -->
            <section
                class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <Label for="session-catatan" class="text-xs font-semibold">
                    Catatan Audit (Opsional)
                </Label>
                <textarea
                    id="session-catatan"
                    v-model="catatan"
                    rows="2"
                    placeholder="Catatan temuan di lapangan..."
                    class="flex min-h-20 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-blue-500/20"
                />
            </section>

            <!-- Thumb-Friendly Bottom Action Buttons -->
            <div class="grid grid-cols-2 gap-2.5">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-[48px] rounded-xl border-slate-300 bg-white font-semibold text-slate-700 hover:bg-slate-50"
                    :disabled="syncForm.processing"
                    @click="handleSync"
                >
                    <CloudUpload class="size-4" />
                    {{
                        syncForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan Sementara'
                    }}
                </Button>
                <Button
                    type="button"
                    class="min-h-[48px] rounded-xl bg-blue-600 font-bold text-white shadow-sm hover:bg-blue-700"
                    :disabled="finalizeForm.processing"
                    @click="isFinalizeDialogOpen = true"
                >
                    <Lock class="size-4" />
                    Selesaikan Opname
                </Button>
            </div>
        </template>

        <!-- Finalized Result Mode -->
        <template v-else>
            <div class="grid grid-cols-2 gap-2.5">
                <Button
                    as-child
                    variant="outline"
                    class="min-h-[48px] rounded-xl border-slate-300 bg-white font-semibold text-slate-700 hover:bg-slate-50"
                >
                    <a :href="`${pdf.url(opname.id_opname)}?mode=download`">
                        <Download class="size-4" />
                        Unduh PDF
                    </a>
                </Button>
                <Button
                    as-child
                    class="min-h-[48px] rounded-xl bg-blue-600 font-bold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                >
                    <a
                        :href="pdf.url(opname.id_opname)"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <FileText class="size-4" />
                        Pratinjau PDF
                        <ExternalLink class="size-3.5" />
                    </a>
                </Button>
            </div>

            <section
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <h2 class="mb-2 text-sm font-bold text-slate-900 tabular-nums">
                    Rincian Temuan Audit ({{ opname.details.length }} unit)
                </h2>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="detail in opname.details"
                        :key="detail.id"
                        class="flex items-center justify-between gap-2 py-3 text-xs"
                    >
                        <div class="min-w-0 space-y-1">
                            <AssetCodeTag
                                :code="detail.unit?.kode_aset ?? '-'"
                            />
                            <p class="truncate font-medium text-slate-700">
                                {{ detail.unit?.barang?.nama_barang ?? '-' }} ·
                                {{ detail.unit?.lokasi_gudang ?? '-' }}
                            </p>
                        </div>
                        <StatusBadge :status="detail.status_temuan" />
                    </div>
                </div>
            </section>
        </template>

        <!-- Confirm Finalize Dialog with Audit Summary -->
        <Dialog v-model:open="isFinalizeDialogOpen">
            <DialogContent class="border-slate-200 bg-white sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Finalisasi Sesi Stock Opname?</DialogTitle>
                    <DialogDescription>
                        Ringkasan hasil audit untuk
                        <strong class="text-slate-900">{{
                            opname.lokasi_gudang
                        }}</strong>
                        sebelum disimpan permanen. Sesi yang sudah difinalisasi
                        tidak dapat diubah kembali.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid grid-cols-3 gap-2 text-center">
                    <div
                        class="rounded-xl border border-emerald-200 bg-emerald-50 p-2.5"
                    >
                        <p
                            class="text-lg font-bold text-emerald-800 tabular-nums"
                        >
                            {{ liveCocokCount }}
                        </p>
                        <p class="text-[11px] font-semibold text-emerald-700">
                            Cocok
                        </p>
                    </div>
                    <div
                        class="rounded-xl border border-amber-200 bg-amber-50 p-2.5"
                    >
                        <p
                            class="text-lg font-bold text-amber-800 tabular-nums"
                        >
                            {{ liveSalahLokasiCodes.length }}
                        </p>
                        <p class="text-[11px] font-semibold text-amber-700">
                            Salah Lokasi
                        </p>
                    </div>
                    <div
                        class="rounded-xl border border-rose-200 bg-rose-50 p-2.5"
                    >
                        <p class="text-lg font-bold text-rose-800 tabular-nums">
                            {{ liveBelumTerpindaiCount }}
                        </p>
                        <p class="text-[11px] font-semibold text-rose-700">
                            Akan Hilang
                        </p>
                    </div>
                </div>

                <div
                    v-if="liveBelumTerpindaiCount > 0"
                    class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"
                >
                    <AlertTriangle
                        class="mt-0.5 size-4 shrink-0 text-amber-600"
                    />
                    <span>
                        Sebanyak
                        <strong>{{ liveBelumTerpindaiCount }} unit</strong>
                        yang belum terpindai (selain unit dipinjam) akan
                        otomatis ditandai sebagai <strong>Hilang</strong>.
                    </span>
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        variant="outline"
                        class="min-h-[44px]"
                        @click="isFinalizeDialogOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        class="min-h-[44px] bg-blue-600 font-bold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                        :disabled="finalizeForm.processing"
                        @click="handleFinalize"
                    >
                        {{
                            finalizeForm.processing
                                ? 'Menyelesaikan...'
                                : 'Ya, Finalisasi Opname'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
