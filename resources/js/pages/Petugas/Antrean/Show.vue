<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    PackageCheck,
    Phone,
    Plus,
    Trash2,
    User as UserIcon,
    XCircle,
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { unitLookup } from '@/routes/petugas';
import { approve, index, payment, reject } from '@/routes/petugas/antrean';
import { show as pengembalianShow } from '@/routes/petugas/pengembalian';
import { formatRupiah, formatTanggal } from '@/utils/format';

type AvailableUnit = {
    id_unit: number;
    kode_aset: string;
    nomor_seri: string | null;
    lokasi_gudang: string;
    kode_rak: string | null;
    kondisi_fisik: string;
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
    status: 'menunggu' | 'disetujui' | 'dikembalikan' | 'ditolak';
    keperluan: string;
    catatan_penolakan: string | null;
    penyewa: {
        name: string;
        email: string;
        no_hp: string | null;
        nik_identitas: string | null;
        alamat: string | null;
    } | null;
    barang: {
        id_barang: number;
        nama_barang: string;
        merk_model: string | null;
        tipe_pelabelan: 'unit' | 'boks' | 'bendera';
        stok_tersedia: number;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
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
    }[];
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
const isLookingUp = ref(false);

const requiresUnitScan = computed(
    () =>
        props.penyewaan.barang?.tipe_pelabelan === 'unit' ||
        props.penyewaan.barang?.tipe_pelabelan === 'bendera',
);

const canApprove = computed(() => {
    if (props.penyewaan.status !== 'menunggu') {
        return false;
    }

    if (!requiresUnitScan.value) {
        return true;
    }

    return scannedUnits.value.length === props.penyewaan.jumlah_sewa;
});

async function handleScanCode(kodeAset: string): Promise<void> {
    if (!requiresUnitScan.value || isLookingUp.value) {
        return;
    }

    if (scannedUnits.value.length >= props.penyewaan.jumlah_sewa) {
        scannerRef.value?.playErrorFeedback();
        toast.error(
            `Jumlah unit sudah lengkap (${props.penyewaan.jumlah_sewa} unit).`,
        );
        return;
    }

    if (scannedUnits.value.some((u) => u.kode_aset === kodeAset)) {
        scannerRef.value?.playErrorFeedback();
        toast.error(`Unit ${kodeAset} sudah ada di daftar serah terima.`);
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
            scannerRef.value?.playErrorFeedback();
            toast.error(data.message ?? `Unit ${kodeAset} tidak ditemukan.`);
            return;
        }

        if (data.unit.id_barang !== props.penyewaan.id_barang) {
            scannerRef.value?.playErrorFeedback();
            toast.error(
                `Unit ${kodeAset} bukan merupakan ${props.penyewaan.barang?.nama_barang ?? 'barang yang diminta'}.`,
            );
            return;
        }

        if (data.unit.status_unit !== 'tersedia') {
            scannerRef.value?.playErrorFeedback();
            toast.error(
                `Unit ${kodeAset} sedang tidak tersedia (status: ${data.unit.status_unit})!`,
            );
            return;
        }

        scannedUnits.value = [
            ...scannedUnits.value,
            {
                id_unit: data.unit.id_unit,
                kode_aset: data.unit.kode_aset,
                nomor_seri: data.unit.nomor_seri,
                lokasi_gudang: data.unit.lokasi_gudang,
                kode_rak: data.unit.kode_rak,
                kondisi_fisik: data.unit.kondisi_fisik,
            },
        ];
        toast.success(`${kodeAset} berhasil ditambahkan ke serah terima.`);
    } catch {
        scannerRef.value?.playErrorFeedback();
        toast.error('Gagal memeriksa kode aset ke server.');
    } finally {
        isLookingUp.value = false;
    }
}

function quickAddAvailableUnit(unit: AvailableUnit): void {
    if (scannedUnits.value.some((u) => u.id_unit === unit.id_unit)) {
        return;
    }

    if (scannedUnits.value.length >= props.penyewaan.jumlah_sewa) {
        toast.error(
            `Maksimal ${props.penyewaan.jumlah_sewa} unit untuk transaksi ini.`,
        );
        return;
    }

    scannedUnits.value = [...scannedUnits.value, unit];
    scannerRef.value?.playSuccessFeedback();
    toast.success(`${unit.kode_aset} ditambahkan.`);
}

function removeScannedUnit(idUnit: number): void {
    scannedUnits.value = scannedUnits.value.filter((u) => u.id_unit !== idUnit);
}

const approveForm = useForm({
    unit_ids: [] as number[],
    status_pembayaran: 'belum_bayar' as 'belum_bayar' | 'lunas',
});

function submitApprove(): void {
    approveForm.unit_ids = scannedUnits.value.map((u) => u.id_unit);
    approveForm.post(approve.url(props.penyewaan.id_penyewaan), {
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

    <div class="flex flex-col gap-4 pb-8">
        <div class="flex items-center justify-between gap-2">
            <Button as-child variant="ghost" size="sm" class="-ml-2">
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    Kembali ke Antrean
                </Link>
            </Button>
            <Badge variant="secondary" class="font-mono text-xs">
                {{ penyewaan.kode_transaksi }}
            </Badge>
        </div>

        <!-- Ringkasan Transaksi -->
        <Card>
            <CardHeader class="p-4 pb-2">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <CardTitle class="text-base">
                            {{ penyewaan.barang?.nama_barang ?? '-' }}
                        </CardTitle>
                        <CardDescription>
                            {{ penyewaan.jumlah_sewa }} unit ·
                            {{ penyewaan.durasi_hari }} hari ({{
                                formatTanggal(penyewaan.tgl_sewa)
                            }}
                            –
                            {{ formatTanggal(penyewaan.tgl_kembali_rencana) }})
                        </CardDescription>
                    </div>
                    <Badge variant="secondary" class="capitalize">
                        {{ penyewaan.status }}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent class="space-y-3 p-4 pt-2 text-xs">
                <div class="grid gap-1.5 rounded-lg border bg-muted/30 p-3">
                    <div class="flex items-center gap-1.5 font-medium">
                        <UserIcon class="size-3.5 text-muted-foreground" />
                        <span>{{ penyewaan.penyewa?.name ?? '-' }}</span>
                        <span
                            v-if="penyewaan.penyewa?.nik_identitas"
                            class="font-mono text-muted-foreground"
                        >
                            (NIK: {{ penyewaan.penyewa.nik_identitas }})
                        </span>
                    </div>
                    <div
                        v-if="penyewaan.penyewa?.no_hp"
                        class="flex items-center gap-1.5 text-muted-foreground"
                    >
                        <Phone class="size-3.5" />
                        <span>{{ penyewaan.penyewa.no_hp }}</span>
                    </div>
                    <p class="text-muted-foreground">
                        Keperluan: {{ penyewaan.keperluan }}
                    </p>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-muted-foreground">Total Biaya Sewa</span>
                    <span class="text-base font-bold">
                        {{ formatRupiah(penyewaan.total_biaya_sewa) }}
                    </span>
                </div>
            </CardContent>
        </Card>

        <!-- Handover Flow for status === 'menunggu' -->
        <template v-if="penyewaan.status === 'menunggu'">
            <Card v-if="requiresUnitScan">
                <CardHeader class="p-4 pb-2">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-base">
                            Scan QR Unit Fisik
                        </CardTitle>
                        <Badge
                            :variant="
                                scannedUnits.length === penyewaan.jumlah_sewa
                                    ? 'default'
                                    : 'secondary'
                            "
                        >
                            {{ scannedUnits.length }} /
                            {{ penyewaan.jumlah_sewa }} unit
                        </Badge>
                    </div>
                    <CardDescription class="text-xs">
                        Pindai stiker QR atau ketik kode aset unit yang
                        diserahkan ke penyewa.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4 p-4 pt-2">
                    <QrScanner
                        ref="scannerRef"
                        manual-placeholder="Ketik kode aset (mis. CAM-0001)"
                        manual-button-label="Tambah"
                        :disabled="isLookingUp"
                        @scan="handleScanCode"
                    />

                    <InputError :message="approveForm.errors.unit_ids" />

                    <!-- Scanned Units List -->
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-muted-foreground">
                            Unit Siap Diserahkan ({{ scannedUnits.length }}/{{
                                penyewaan.jumlah_sewa
                            }})
                        </p>
                        <div
                            v-for="u in scannedUnits"
                            :key="u.id_unit"
                            class="flex items-center justify-between rounded-lg border border-emerald-500/40 bg-emerald-500/5 px-3 py-2 text-xs"
                        >
                            <div>
                                <span class="font-mono text-sm font-bold">
                                    {{ u.kode_aset }}
                                </span>
                                <p class="text-muted-foreground">
                                    {{ u.lokasi_gudang }}
                                    {{ u.kode_rak ? `· ${u.kode_rak}` : '' }} ·
                                    Kondisi: {{ u.kondisi_fisik }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                size="icon"
                                variant="ghost"
                                class="size-8 text-destructive"
                                @click="removeScannedUnit(u.id_unit)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>

                    <!-- Quick Pick Available Units -->
                    <div
                        v-if="
                            availableUnits.length > 0 &&
                            scannedUnits.length < penyewaan.jumlah_sewa
                        "
                        class="space-y-1.5 border-t pt-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Unit tersedia di gudang (ketuk untuk pilih cepat):
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <Button
                                v-for="avail in availableUnits"
                                :key="avail.id_unit"
                                type="button"
                                size="sm"
                                variant="outline"
                                class="h-7 font-mono text-xs"
                                :disabled="
                                    scannedUnits.some(
                                        (s) => s.id_unit === avail.id_unit,
                                    )
                                "
                                @click="quickAddAvailableUnit(avail)"
                            >
                                <Plus class="size-3" />
                                {{ avail.kode_aset }}
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Payment Status Selection at Handover -->
            <Card>
                <CardContent class="space-y-2 p-4">
                    <Label class="text-xs font-semibold">
                        Status Pembayaran Sewa Saat Serah Terima
                    </Label>
                    <div class="grid grid-cols-2 gap-2">
                        <Button
                            type="button"
                            size="sm"
                            :variant="
                                approveForm.status_pembayaran === 'belum_bayar'
                                    ? 'default'
                                    : 'outline'
                            "
                            @click="
                                approveForm.status_pembayaran = 'belum_bayar'
                            "
                        >
                            Belum Bayar
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            :variant="
                                approveForm.status_pembayaran === 'lunas'
                                    ? 'default'
                                    : 'outline'
                            "
                            @click="approveForm.status_pembayaran = 'lunas'"
                        >
                            Sudah Lunas
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Thumb-Friendly Action Bar -->
            <div class="grid grid-cols-3 gap-2">
                <Button
                    type="button"
                    variant="destructive"
                    class="h-11"
                    @click="isRejectOpen = true"
                >
                    <XCircle class="size-4" />
                    Tolak
                </Button>
                <Button
                    type="button"
                    class="col-span-2 h-11 font-semibold"
                    :disabled="!canApprove || approveForm.processing"
                    @click="submitApprove"
                >
                    <CheckCircle2 class="size-4" />
                    {{
                        approveForm.processing
                            ? 'Memproses...'
                            : 'Konfirmasi Serah Terima'
                    }}
                </Button>
            </div>
        </template>

        <!-- Active Loan View for status === 'disetujui' -->
        <template v-else-if="penyewaan.status === 'disetujui'">
            <Card>
                <CardHeader class="p-4 pb-2">
                    <CardTitle class="text-base">
                        Unit Fisik Sedang Disewa
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 p-4 pt-2">
                    <div
                        v-for="u in penyewaan.units"
                        :key="u.id"
                        class="flex items-center justify-between rounded-lg border px-3 py-2 text-xs"
                    >
                        <span class="font-mono text-sm font-bold">
                            {{ u.unit?.kode_aset ?? '-' }}
                        </span>
                        <Badge variant="outline" class="capitalize">
                            Keluar: {{ u.kondisi_keluar }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <Button
                    type="button"
                    variant="outline"
                    class="h-11"
                    @click="togglePaymentStatus"
                >
                    {{
                        penyewaan.status_pembayaran === 'lunas'
                            ? 'Ubah ke Belum Bayar'
                            : 'Konfirmasi Sewa Lunas'
                    }}
                </Button>
                <Button as-child class="h-11 font-semibold">
                    <Link :href="pengembalianShow(penyewaan.id_penyewaan)">
                        <PackageCheck class="size-4" />
                        Proses Pengembalian
                    </Link>
                </Button>
            </div>
        </template>

        <!-- Reject Dialog -->
        <Dialog v-model:open="isRejectOpen">
            <DialogContent class="sm:max-w-md">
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
                            class="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        />
                        <InputError
                            :message="rejectForm.errors.catatan_penolakan"
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="isRejectOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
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
