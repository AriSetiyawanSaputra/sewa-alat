<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    CloudUpload,
    Download,
    ExternalLink,
    FileText,
    Lock,
    Trash2,
    WifiOff,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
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
        toast.info(`Unit ${normalized} sudah tercatat terpindai.`);
        return;
    }

    localScannedCodes.value = [normalized, ...localScannedCodes.value];

    if (expectedCodeSet.value.has(normalized)) {
        toast.success(`${normalized} — Cocok di ${props.opname.lokasi_gudang}`);
    } else {
        toast.warning(
            `${normalized} — Terdeteksi di luar daftar ${props.opname.lokasi_gudang} (Salah Lokasi / Tidak Terdaftar)`,
        );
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

    <div class="flex flex-col gap-4 pb-8">
        <div class="flex items-center justify-between gap-2">
            <Button as-child variant="ghost" size="sm" class="-ml-2">
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    Daftar Opname
                </Link>
            </Button>
            <div class="flex items-center gap-1.5">
                <Badge variant="outline" class="font-mono text-xs">
                    OPN-#{{ opname.id_opname }}
                </Badge>
                <Badge
                    :variant="
                        opname.status === 'berjalan' ? 'default' : 'secondary'
                    "
                    class="capitalize"
                >
                    {{ opname.status }}
                </Badge>
            </div>
        </div>

        <!-- Session Header Summary -->
        <Card>
            <CardHeader class="p-4 pb-2">
                <CardTitle class="text-base">
                    {{ opname.lokasi_gudang }}
                </CardTitle>
                <CardDescription class="text-xs">
                    Tanggal: {{ formatTanggal(opname.tgl_opname) }} · Petugas:
                    {{ opname.petugas?.name ?? '-' }}
                    <span v-if="borrowedCount > 0">
                        · {{ borrowedCount }} unit sedang dipinjam (dikecualikan
                        dari daftar hilang)
                    </span>
                </CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-3 gap-2 p-4 pt-2 text-center">
                <div class="rounded-lg border bg-emerald-500/10 p-2">
                    <p
                        class="text-lg font-bold text-emerald-700 dark:text-emerald-300"
                    >
                        {{
                            opname.status === 'berjalan'
                                ? liveCocokCount
                                : finishedSummary.cocok
                        }}
                    </p>
                    <p class="text-[10px] text-muted-foreground">Cocok</p>
                </div>
                <div class="rounded-lg border bg-amber-500/10 p-2">
                    <p
                        class="text-lg font-bold text-amber-700 dark:text-amber-300"
                    >
                        {{
                            opname.status === 'berjalan'
                                ? liveSalahLokasiCodes.length
                                : finishedSummary.salah_lokasi
                        }}
                    </p>
                    <p class="text-[10px] text-muted-foreground">
                        Salah Lokasi
                    </p>
                </div>
                <div class="rounded-lg border bg-destructive/10 p-2">
                    <p class="text-lg font-bold text-destructive">
                        {{
                            opname.status === 'berjalan'
                                ? liveBelumTerpindaiCount
                                : finishedSummary.hilang
                        }}
                    </p>
                    <p class="text-[10px] text-muted-foreground">
                        {{
                            opname.status === 'berjalan'
                                ? 'Belum Scan'
                                : 'Hilang'
                        }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- Active Scanning Mode -->
        <template v-if="opname.status === 'berjalan'">
            <Card>
                <CardHeader class="p-4 pb-2">
                    <div class="flex items-center justify-between gap-2">
                        <CardTitle class="text-base">
                            Scan QR Unit Gudang
                        </CardTitle>
                        <Badge
                            v-if="unsyncedLocalCodes.length > 0"
                            variant="secondary"
                            class="bg-amber-500/15 text-[10px] text-amber-700 dark:text-amber-300"
                        >
                            <WifiOff class="size-3" />
                            {{ unsyncedLocalCodes.length }} lokal
                        </Badge>
                    </div>
                    <CardDescription class="text-xs">
                        Hasil pindaian tersimpan otomatis di memori perangkat
                        (<code>localStorage</code>) agar aman saat sinyal gudang
                        terputus.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-3 p-4 pt-2">
                    <QrScanner
                        manual-placeholder="Ketik kode aset (mis. CAM-0001)"
                        manual-button-label="Scan"
                        @scan="handleScan"
                    />

                    <!-- Unsynced Local Scans -->
                    <div
                        v-if="unsyncedLocalCodes.length > 0"
                        class="space-y-1.5 rounded-lg border bg-muted/30 p-3"
                    >
                        <p class="text-xs font-semibold">
                            Antrean Pindaian Lokal (Belum Disinkronkan):
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <Badge
                                v-for="code in unsyncedLocalCodes"
                                :key="code"
                                variant="secondary"
                                class="gap-1 font-mono text-xs"
                            >
                                {{ code }}
                                <button
                                    type="button"
                                    class="ml-0.5 text-destructive"
                                    title="Hapus dari antrean lokal"
                                    @click="removeLocalCode(code)"
                                >
                                    <Trash2 class="size-3" />
                                </button>
                            </Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Expected Warehouse Units Checklist -->
            <Card>
                <CardHeader class="p-4 pb-2">
                    <CardTitle class="text-sm">
                        Daftar Unit Terdaftar di {{ opname.lokasi_gudang }} ({{
                            liveCocokCount
                        }}/{{ expectedUnits.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent class="divide-y p-4 pt-0">
                    <div
                        v-for="u in expectedUnits"
                        :key="u.id_unit"
                        class="flex items-center justify-between gap-2 py-2.5 text-xs"
                    >
                        <div class="min-w-0">
                            <p class="font-mono font-bold">{{ u.kode_aset }}</p>
                            <p class="truncate text-muted-foreground">
                                {{ u.barang?.nama_barang ?? '-' }}
                                {{ u.kode_rak ? `· ${u.kode_rak}` : '' }}
                            </p>
                        </div>
                        <Badge
                            v-if="
                                allScannedCodesSet.has(
                                    u.kode_aset.toUpperCase(),
                                )
                            "
                            variant="secondary"
                            class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                        >
                            <CheckCircle2 class="size-3" />
                            Cocok
                        </Badge>
                        <Badge v-else variant="outline">Belum Scan</Badge>
                    </div>
                </CardContent>
            </Card>

            <!-- Notes & Bottom Action Buttons -->
            <Card>
                <CardContent class="space-y-2 p-4">
                    <Label for="session-catatan" class="text-xs">
                        Catatan Audit (Opsional)
                    </Label>
                    <textarea
                        id="session-catatan"
                        v-model="catatan"
                        rows="2"
                        placeholder="Catatan temuan di lapangan..."
                        class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                    />
                </CardContent>
            </Card>

            <div class="grid grid-cols-2 gap-2">
                <Button
                    type="button"
                    variant="outline"
                    class="h-11"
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
                    class="h-11 font-semibold"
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
            <div class="grid grid-cols-2 gap-2">
                <Button as-child variant="outline" class="h-11">
                    <a :href="`${pdf.url(opname.id_opname)}?mode=download`">
                        <Download class="size-4" />
                        Unduh Berita Acara
                    </a>
                </Button>
                <Button as-child class="h-11 font-semibold">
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

            <Card>
                <CardHeader class="p-4 pb-2">
                    <CardTitle class="text-sm">
                        Rincian Temuan ({{ opname.details.length }} unit)
                    </CardTitle>
                </CardHeader>
                <CardContent class="divide-y p-4 pt-0">
                    <div
                        v-for="detail in opname.details"
                        :key="detail.id"
                        class="flex items-center justify-between gap-2 py-2.5 text-xs"
                    >
                        <div class="min-w-0">
                            <p class="font-mono font-bold">
                                {{ detail.unit?.kode_aset ?? '-' }}
                            </p>
                            <p class="truncate text-muted-foreground">
                                {{ detail.unit?.barang?.nama_barang ?? '-' }} ·
                                {{ detail.unit?.lokasi_gudang ?? '-' }}
                            </p>
                        </div>
                        <Badge
                            variant="secondary"
                            :class="
                                detail.status_temuan === 'cocok'
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                    : detail.status_temuan === 'salah_lokasi'
                                      ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                      : 'bg-destructive/15 text-destructive'
                            "
                        >
                            {{
                                detail.status_temuan === 'cocok'
                                    ? 'Cocok'
                                    : detail.status_temuan === 'salah_lokasi'
                                      ? 'Salah Lokasi'
                                      : 'Hilang'
                            }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>
        </template>

        <!-- Confirm Finalize Dialog -->
        <Dialog v-model:open="isFinalizeDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Selesaikan Sesi Stock Opname?</DialogTitle>
                    <DialogDescription>
                        Seluruh {{ liveBelumTerpindaiCount }} unit di
                        <strong>{{ opname.lokasi_gudang }}</strong> yang belum
                        terpindai (selain unit yang sedang dipinjam) akan
                        otomatis ditandai sebagai <strong>Hilang</strong>. Sesi
                        yang sudah selesai tidak dapat diubah lagi.
                    </DialogDescription>
                </DialogHeader>
                <div
                    v-if="liveBelumTerpindaiCount > 0"
                    class="flex items-start gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-300"
                >
                    <AlertTriangle class="mt-0.5 size-4 shrink-0" />
                    <span>
                        Pastikan seluruh rak di {{ opname.lokasi_gudang }} sudah
                        dipindai sebelum menutup sesi.
                    </span>
                </div>
                <DialogFooter>
                    <Button
                        variant="outline"
                        @click="isFinalizeDialogOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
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
