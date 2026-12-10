<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    ClipboardList,
    Clock,
    CreditCard,
    ExternalLink,
    PackagePlus,
    ShieldCheck,
    UploadCloud,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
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
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import {
    buktiBayar as uploadBuktiRoute,
    create,
    index,
} from '@/routes/penyewa/penyewaan';
import { buktiBayar as privateBuktiBayar } from '@/routes/private-files';
import { formatTanggal } from '@/utils/format';

type PenyewaanItemRow = {
    id: number;
    barang_id: number;
    nama_paket_snapshot: string | null;
    jumlah: number;
    tarif_harian_snapshot: string;
    subtotal: string;
    barang: {
        nama_barang: string;
        merk_model: string | null;
    } | null;
};

type InspeksiRecord = {
    id: number;
    tipe: 'serah_terima' | 'pengembalian';
    checklist_kelengkapan: { item: string; ada: boolean }[] | null;
    kondisi: string;
    catatan: string | null;
    foto_url: string | null;
};

type PenyewaanRow = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    durasi_hari: number;
    total_biaya_sewa: string;
    denda_kerusakan?: string;
    status_pembayaran: 'belum_bayar' | 'lunas';
    metode_pembayaran: 'tunai' | 'transfer' | 'qris';
    bukti_bayar_path: string | null;
    status_verifikasi_bayar:
        | 'belum_upload'
        | 'menunggu'
        | 'terverifikasi'
        | 'ditolak';
    catatan_verifikasi_bayar: string | null;
    jenis_jaminan: 'tanpa_jaminan' | 'ktp_sim' | 'deposit_uang';
    nominal_deposit: string;
    status_deposit: 'tidak_ada' | 'ditahan' | 'dikembalikan' | 'dipotong_denda';
    status: 'menunggu' | 'disetujui' | 'dikembalikan' | 'ditolak';
    keperluan: string;
    catatan_penolakan: string | null;
    barang: {
        nama_barang: string;
        merk_model: string | null;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
    items?: PenyewaanItemRow[];
    units: {
        id: number;
        kondisi_keluar: string;
        kondisi_kembali: string | null;
        catatan_unit: string | null;
        unit: {
            kode_aset: string;
        } | null;
        inspeksi_before?: InspeksiRecord | null;
        inspeksi_after?: InspeksiRecord | null;
    }[];
    pengembalian: {
        tgl_kembali: string;
        hari_terlambat: number;
        total_denda: string;
        denda_kerusakan?: string;
        keterangan_denda_kerusakan?: string | null;
        status_denda: 'tidak_ada' | 'belum_lunas' | 'lunas';
        catatan_pengembalian: string | null;
    } | null;
};

type PaginatedPenyewaan = {
    data: PenyewaanRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    penyewaans: PaginatedPenyewaan;
    quota: {
        active: number;
        max: number;
    };
    filters: {
        status: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Penyewaan Saya', href: index() },
        ],
    },
});

const page = usePage();
const appSettings = computed(() => page.props.appSettings);

const statusTabs = [
    { value: '', label: 'Semua' },
    { value: 'menunggu', label: 'Menunggu' },
    { value: 'disetujui', label: 'Disetujui' },
    { value: 'dikembalikan', label: 'Dikembalikan' },
    { value: 'ditolak', label: 'Ditolak' },
];

const quotaReached = computed(() => props.quota.active >= props.quota.max);

const todayStart = (() => {
    const now = new Date();
    now.setHours(0, 0, 0, 0);
    return now.getTime();
})();

function isOverdue(trx: PenyewaanRow): boolean {
    if (trx.status !== 'disetujui' || !trx.tgl_kembali_rencana) {
        return false;
    }
    const due = new Date(`${trx.tgl_kembali_rencana.slice(0, 10)}T00:00:00`);
    return !Number.isNaN(due.getTime()) && due.getTime() < todayStart;
}

function setStatusFilter(status: string): void {
    router.get(
        index.url(),
        { status: status || undefined },
        { preserveState: true, replace: true },
    );
}

// Upload Bukti Pembayaran Modal
const uploadingTrx = ref<PenyewaanRow | null>(null);
const uploadForm = useForm({
    metode_pembayaran: 'transfer' as 'tunai' | 'transfer' | 'qris',
    bukti_bayar: null as File | null,
});

function openUploadModal(trx: PenyewaanRow): void {
    uploadingTrx.value = trx;
    uploadForm.clearErrors();
    uploadForm.metode_pembayaran =
        trx.metode_pembayaran === 'qris' ? 'qris' : 'transfer';
    uploadForm.bukti_bayar = null;
}

function handleProofFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    uploadForm.bukti_bayar = input.files?.[0] ?? null;
}

function submitProof(): void {
    if (!uploadingTrx.value) {
        return;
    }

    uploadForm.post(uploadBuktiRoute.url(uploadingTrx.value.id_penyewaan), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadingTrx.value = null;
            uploadForm.reset();
        },
    });
}

function verifikasiLabel(
    status: PenyewaanRow['status_verifikasi_bayar'],
): string {
    switch (status) {
        case 'menunggu':
            return 'Bukti Menunggu Verifikasi';
        case 'terverifikasi':
            return 'Bukti Terverifikasi';
        case 'ditolak':
            return 'Bukti Ditolak';
        default:
            return 'Belum Unggah Bukti';
    }
}

function jaminanLabel(trx: PenyewaanRow): string {
    if (trx.jenis_jaminan === 'deposit_uang') {
        return 'Deposit Uang';
    }
    if (trx.jenis_jaminan === 'ktp_sim') {
        return 'KTP / SIM Asli';
    }
    return 'Tanpa Jaminan';
}
</script>

<template>
    <div class="flex flex-1 flex-col gap-6">
        <Head title="Penyewaan Saya" />

        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center"
        >
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-slate-900"
                    >
                        Riwayat &amp; Status Penyewaan
                    </h1>
                    <StatusBadge
                        :status="quotaReached ? 'terlambat' : 'tersedia'"
                        :label="`Kuota: ${quota.active} / ${quota.max} Aktif`"
                    />
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau status persetujuan, unggah bukti pembayaran transfer
                    atau QRIS, cek jaminan/deposit, dan rincian denda.
                </p>
            </div>
            <Button
                v-if="!quotaReached"
                as-child
                class="bg-blue-600 text-white shadow-sm hover:bg-blue-700"
            >
                <Link :href="create()">
                    <PackagePlus class="size-4" />
                    Ajukan Sewa
                </Link>
            </Button>
            <Button
                v-else
                disabled
                class="cursor-not-allowed bg-slate-100 text-slate-400"
            >
                <PackagePlus class="size-4" />
                Kuota Penuh ({{ quota.active }}/{{ quota.max }})
            </Button>
        </div>

        <!-- Status Filter Chips -->
        <div class="flex flex-wrap items-center gap-2">
            <button
                v-for="tab in statusTabs"
                :key="tab.value"
                type="button"
                class="rounded-full border px-4 py-1.5 text-xs font-semibold transition-all"
                :class="
                    filters.status === tab.value
                        ? 'border-blue-600 bg-blue-600 text-white shadow-2xs'
                        : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                "
                @click="setStatusFilter(tab.value)"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Transaction Cards -->
        <div v-if="penyewaans.data.length > 0" class="flex flex-col gap-4">
            <article
                v-for="trx in penyewaans.data"
                :key="trx.id_penyewaan"
                class="overflow-hidden rounded-xl border bg-white shadow-sm transition-colors"
                :class="
                    isOverdue(trx) ? 'border-rose-300' : 'border-slate-200/80'
                "
            >
                <!-- Card Header -->
                <div
                    class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-start"
                >
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <AssetCodeTag
                                :code="trx.kode_transaksi"
                                :color-hex="trx.barang?.kategori?.kode_warna"
                            />
                            <StatusBadge :status="trx.status" />
                            <StatusBadge
                                v-if="trx.status !== 'ditolak'"
                                :status="trx.status_pembayaran"
                                :label="
                                    trx.status_pembayaran === 'lunas'
                                        ? 'Sewa Lunas'
                                        : 'Belum Bayar'
                                "
                            />
                            <StatusBadge
                                v-if="
                                    trx.status !== 'ditolak' &&
                                    trx.metode_pembayaran !== 'tunai'
                                "
                                :status="
                                    trx.status_verifikasi_bayar ===
                                    'terverifikasi'
                                        ? 'lunas'
                                        : trx.status_verifikasi_bayar ===
                                            'ditolak'
                                          ? 'ditolak'
                                          : 'menunggu'
                                "
                                :label="
                                    verifikasiLabel(trx.status_verifikasi_bayar)
                                "
                                :show-dot="false"
                            />
                            <StatusBadge
                                v-if="isOverdue(trx)"
                                status="terlambat"
                                label="Melewati Tenggat"
                            />
                        </div>

                        <h2 class="text-base font-bold text-slate-900">
                            {{
                                trx.items && trx.items.length > 1
                                    ? `${trx.items[0]?.barang?.nama_barang ?? trx.barang?.nama_barang ?? '-'} + ${trx.items.length - 1} alat lainnya`
                                    : (trx.barang?.nama_barang ?? '-')
                            }}
                            <span
                                class="ml-1 text-sm font-medium text-slate-500 tabular-nums"
                            >
                                · {{ trx.jumlah_sewa }} unit ·
                                {{ trx.durasi_hari }} hari
                            </span>
                        </h2>
                        <p class="text-xs text-slate-500">
                            Metode:
                            <strong class="text-slate-700 uppercase">{{
                                trx.metode_pembayaran
                            }}</strong>
                            · Keperluan: {{ trx.keperluan }}
                        </p>
                    </div>

                    <!-- Period Badges -->
                    <div
                        class="flex flex-wrap items-center gap-2 sm:flex-col sm:items-end"
                    >
                        <div
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-600 tabular-nums"
                        >
                            <Calendar class="size-3.5 text-slate-400" />
                            <span>Sewa:</span>
                            <strong class="text-slate-900">{{
                                formatTanggal(trx.tgl_sewa)
                            }}</strong>
                        </div>
                        <div
                            class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs tabular-nums"
                            :class="
                                isOverdue(trx)
                                    ? 'border-rose-200 bg-rose-50 font-semibold text-rose-700'
                                    : 'border-slate-200 bg-slate-50 text-slate-600'
                            "
                        >
                            <Clock
                                class="size-3.5"
                                :class="
                                    isOverdue(trx)
                                        ? 'text-rose-600'
                                        : 'text-slate-400'
                                "
                            />
                            <span>Tenggat:</span>
                            <strong>{{
                                formatTanggal(trx.tgl_kembali_rencana)
                            }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Card Body -->
                <div class="space-y-4 px-5 py-4">
                    <!-- Multi-Item Breakdown -->
                    <div
                        v-if="trx.items && trx.items.length > 0"
                        class="space-y-1.5 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 text-xs"
                    >
                        <p
                            class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                        >
                            Rincian Item Sewa ({{ trx.items.length }} item)
                        </p>
                        <div
                            v-for="item in trx.items"
                            :key="item.id"
                            class="flex items-center justify-between gap-2 border-t border-slate-200/60 pt-1.5 first:border-t-0 first:pt-0"
                        >
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-800">{{
                                    item.barang?.nama_barang ?? '-'
                                }}</span>
                                <span
                                    v-if="item.nama_paket_snapshot"
                                    class="ml-1.5 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700"
                                >
                                    {{ item.nama_paket_snapshot }}
                                </span>
                                <span class="ml-1 text-slate-500 tabular-nums">
                                    × {{ item.jumlah }}
                                </span>
                            </div>
                            <span
                                class="shrink-0 font-semibold text-slate-900 tabular-nums"
                            >
                                <CurrencyText :amount="item.subtotal" />
                            </span>
                        </div>
                    </div>

                    <!-- Payment Proof Action Strip -->
                    <div
                        v-if="trx.status !== 'ditolak'"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200/70 bg-blue-50/40 px-3.5 py-3 text-xs"
                    >
                        <div class="space-y-0.5">
                            <p
                                class="flex items-center gap-1.5 font-semibold text-slate-800"
                            >
                                <CreditCard class="size-3.5 text-blue-600" />
                                Pembayaran ({{
                                    trx.metode_pembayaran.toUpperCase()
                                }})
                            </p>
                            <p
                                v-if="
                                    trx.status_verifikasi_bayar === 'ditolak' &&
                                    trx.catatan_verifikasi_bayar
                                "
                                class="font-medium text-rose-700"
                            >
                                Bukti ditolak:
                                {{ trx.catatan_verifikasi_bayar }}
                            </p>
                            <p
                                v-else-if="
                                    trx.jenis_jaminan !== 'tanpa_jaminan'
                                "
                                class="flex items-center gap-1 text-slate-600"
                            >
                                <ShieldCheck class="size-3.5 text-blue-600" />
                                Jaminan:
                                <strong>{{ jaminanLabel(trx) }}</strong>
                                <span
                                    v-if="trx.jenis_jaminan === 'deposit_uang'"
                                >
                                    (<CurrencyText
                                        :amount="trx.nominal_deposit"
                                    />)
                                </span>
                                · Status:
                                <span class="uppercase">{{
                                    trx.status_deposit.replace('_', ' ')
                                }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                v-if="trx.bukti_bayar_path"
                                :href="privateBuktiBayar.url(trx.id_penyewaan)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                <ExternalLink class="size-3.5" />
                                Lihat Bukti
                            </a>
                            <Button
                                v-if="
                                    trx.status_verifikasi_bayar !==
                                        'terverifikasi' &&
                                    trx.status_pembayaran !== 'lunas'
                                "
                                size="sm"
                                class="h-8 bg-blue-600 text-xs text-white hover:bg-blue-700"
                                @click="openUploadModal(trx)"
                            >
                                <UploadCloud class="size-3.5" />
                                {{
                                    trx.bukti_bayar_path
                                        ? 'Unggah Ulang Bukti'
                                        : 'Unggah Bukti Bayar'
                                }}
                            </Button>
                        </div>
                    </div>

                    <!-- Overdue Warning Callout -->
                    <div
                        v-if="isOverdue(trx)"
                        class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs text-rose-700"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0 text-rose-600"
                        />
                        <span>
                            Penyewaan ini telah melewati tanggal rencana
                            pengembalian ({{
                                formatTanggal(trx.tgl_kembali_rencana)
                            }}). Segera kembalikan alat ke petugas gudang.
                        </span>
                    </div>

                    <!-- Assigned Physical Units -->
                    <div v-if="trx.units.length > 0" class="space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-slate-500">
                                Unit Fisik Diserahkan:
                            </span>
                            <div
                                v-for="u in trx.units"
                                :key="u.id"
                                class="inline-flex items-center gap-1.5"
                            >
                                <AssetCodeTag
                                    :code="u.unit?.kode_aset ?? '-'"
                                    :color-hex="
                                        trx.barang?.kategori?.kode_warna
                                    "
                                />
                                <StatusBadge
                                    v-if="u.kondisi_kembali"
                                    :status="u.kondisi_kembali"
                                    :show-dot="false"
                                />
                            </div>
                        </div>

                        <!-- Before-After Inspection Comparison -->
                        <div
                            v-if="
                                trx.units.some(
                                    (u) =>
                                        u.inspeksi_before || u.inspeksi_after,
                                )
                            "
                            class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs"
                        >
                            <p
                                class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                            >
                                Dokumentasi Inspeksi Before &ndash; After
                            </p>
                            <div
                                v-for="u in trx.units.filter(
                                    (row) =>
                                        row.inspeksi_before ||
                                        row.inspeksi_after,
                                )"
                                :key="`insp-${u.id}`"
                                class="grid gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 sm:grid-cols-2"
                            >
                                <div class="space-y-1">
                                    <p
                                        class="text-[11px] font-semibold text-blue-700"
                                    >
                                        Before (Serah Terima) ·
                                        {{ u.unit?.kode_aset ?? '-' }}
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
                                            alt="Foto inspeksi serah terima"
                                            class="mt-1 max-h-28 w-full rounded-lg border border-slate-200 object-cover"
                                        />
                                    </template>
                                    <p v-else class="text-slate-400 italic">
                                        Tidak ada catatan inspeksi keluar.
                                    </p>
                                </div>
                                <div class="space-y-1">
                                    <p
                                        class="text-[11px] font-semibold text-emerald-700"
                                    >
                                        After (Pengembalian) ·
                                        {{ u.unit?.kode_aset ?? '-' }}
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
                                            alt="Foto inspeksi pengembalian"
                                            class="mt-1 max-h-28 w-full rounded-lg border border-slate-200 object-cover"
                                        />
                                    </template>
                                    <p v-else class="text-slate-400 italic">
                                        Belum dikembalikan.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Rejection Box -->
                    <div
                        v-if="trx.status === 'ditolak' && trx.catatan_penolakan"
                        class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0 text-rose-600"
                        />
                        <div>
                            <p class="font-semibold">Alasan Penolakan</p>
                            <p class="mt-0.5 leading-relaxed">
                                {{ trx.catatan_penolakan }}
                            </p>
                        </div>
                    </div>

                    <!-- Financial Summary Panel -->
                    <div
                        class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                    >
                        <div
                            class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:divide-x sm:divide-slate-200"
                        >
                            <div
                                class="flex items-center justify-between sm:pr-3"
                            >
                                <div>
                                    <p
                                        class="text-[11px] font-medium text-slate-500 uppercase"
                                    >
                                        Biaya Sewa
                                    </p>
                                    <p
                                        class="mt-0.5 text-base font-bold text-slate-900 tabular-nums"
                                    >
                                        <CurrencyText
                                            :amount="trx.total_biaya_sewa"
                                            free-label="Gratis"
                                        />
                                    </p>
                                </div>
                                <StatusBadge
                                    v-if="trx.status !== 'ditolak'"
                                    :status="trx.status_pembayaran"
                                    :label="
                                        trx.status_pembayaran === 'lunas'
                                            ? 'Lunas'
                                            : 'Belum Bayar'
                                    "
                                    :show-dot="false"
                                />
                            </div>

                            <div
                                class="flex items-center justify-between border-t border-slate-200 pt-3 sm:border-t-0 sm:px-3 sm:pt-0"
                            >
                                <div>
                                    <p
                                        class="text-[11px] font-medium text-slate-500 uppercase"
                                    >
                                        Denda Telat
                                    </p>
                                    <p
                                        class="mt-0.5 text-base font-bold tabular-nums"
                                        :class="
                                            trx.pengembalian &&
                                            Number(
                                                trx.pengembalian.total_denda,
                                            ) > 0
                                                ? 'text-rose-700'
                                                : 'text-slate-900'
                                        "
                                    >
                                        <CurrencyText
                                            :amount="
                                                trx.pengembalian?.total_denda ??
                                                0
                                            "
                                        />
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex items-center justify-between border-t border-slate-200 pt-3 sm:border-t-0 sm:pt-0 sm:pl-3"
                            >
                                <div>
                                    <p
                                        class="text-[11px] font-medium text-slate-500 uppercase"
                                    >
                                        Denda Kerusakan
                                    </p>
                                    <p
                                        class="mt-0.5 text-base font-bold tabular-nums"
                                        :class="
                                            Number(
                                                trx.pengembalian
                                                    ?.denda_kerusakan ??
                                                    trx.denda_kerusakan ??
                                                    0,
                                            ) > 0
                                                ? 'text-rose-700'
                                                : 'text-slate-900'
                                        "
                                    >
                                        <CurrencyText
                                            :amount="
                                                trx.pengembalian
                                                    ?.denda_kerusakan ??
                                                trx.denda_kerusakan ??
                                                0
                                            "
                                        />
                                    </p>
                                </div>

                                <div v-if="trx.pengembalian">
                                    <StatusBadge
                                        :status="trx.pengembalian.status_denda"
                                        :label="
                                            trx.pengembalian.status_denda ===
                                            'belum_lunas'
                                                ? 'Belum Lunas'
                                                : trx.pengembalian
                                                        .status_denda ===
                                                    'lunas'
                                                  ? 'Lunas'
                                                  : 'Tanpa Denda'
                                        "
                                        :show-dot="false"
                                    />
                                </div>
                                <span v-else class="text-xs text-slate-400">
                                    {{
                                        trx.status === 'ditolak'
                                            ? '-'
                                            : 'Belum kembali'
                                    }}
                                </span>
                            </div>
                        </div>

                        <div
                            v-if="trx.pengembalian"
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-2.5 text-xs"
                        >
                            <span
                                v-if="
                                    trx.pengembalian.keterangan_denda_kerusakan
                                "
                                class="text-rose-700"
                            >
                                Ket. Kerusakan:
                                <strong>{{
                                    trx.pengembalian.keterangan_denda_kerusakan
                                }}</strong>
                            </span>
                            <span v-else class="text-slate-500">
                                Total Tagihan Akhir (Sewa + Denda
                                {{
                                    trx.status_deposit === 'dipotong_denda'
                                        ? '- Potongan Deposit'
                                        : ''
                                }})
                            </span>
                            <span
                                class="text-sm font-bold text-blue-700 tabular-nums"
                            >
                                <CurrencyText
                                    :amount="
                                        Math.max(
                                            0,
                                            Number(trx.total_biaya_sewa) +
                                                Number(
                                                    trx.pengembalian
                                                        .total_denda ?? 0,
                                                ) +
                                                Number(
                                                    trx.pengembalian
                                                        .denda_kerusakan ??
                                                        trx.denda_kerusakan ??
                                                        0,
                                                ) -
                                                (trx.status_deposit ===
                                                'dipotong_denda'
                                                    ? Math.min(
                                                          Number(
                                                              trx.nominal_deposit ??
                                                                  0,
                                                          ),
                                                          Number(
                                                              trx.pengembalian
                                                                  .total_denda ??
                                                                  0,
                                                          ) +
                                                              Number(
                                                                  trx
                                                                      .pengembalian
                                                                      .denda_kerusakan ??
                                                                      trx.denda_kerusakan ??
                                                                      0,
                                                              ),
                                                      )
                                                    : 0),
                                        )
                                    "
                                />
                            </span>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <!-- Empty State -->
        <div
            v-else
            class="flex flex-col items-center justify-center rounded-xl border border-slate-200/80 bg-white px-6 py-14 text-center shadow-sm"
        >
            <div
                class="mb-3 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"
            >
                <ClipboardList class="size-6" />
            </div>
            <p class="text-base font-semibold text-slate-900">
                Belum ada transaksi penyewaan
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Mulai jelajahi katalog alat untuk mengajukan penyewaan pertama
                Anda.
            </p>
            <Button
                v-if="!quotaReached"
                as-child
                size="sm"
                class="mt-4 bg-blue-600 text-white hover:bg-blue-700"
            >
                <Link :href="create()">
                    <PackagePlus class="size-4" />
                    Ajukan Sewa Sekarang
                </Link>
            </Button>
        </div>

        <PaginationLinks
            :links="penyewaans.links"
            :from="penyewaans.from"
            :to="penyewaans.to"
            :total="penyewaans.total"
        />

        <!-- Upload Bukti Bayar Dialog -->
        <Dialog
            :open="uploadingTrx !== null"
            @update:open="(o) => !o && (uploadingTrx = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Unggah Bukti Pembayaran</DialogTitle>
                    <DialogDescription>
                        Transaksi
                        <span class="font-mono font-semibold text-slate-900">{{
                            uploadingTrx?.kode_transaksi
                        }}</span>
                        · Total:
                        <CurrencyText
                            :amount="uploadingTrx?.total_biaya_sewa ?? 0"
                            class="font-bold text-slate-900"
                        />
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitProof" class="space-y-4">
                    <div
                        class="rounded-xl border border-blue-200 bg-blue-50/70 p-3 text-xs text-slate-700"
                    >
                        <p class="font-semibold text-blue-800">
                            {{ appSettings?.nama_bank || 'Rekening Toko' }}:
                            <span class="font-mono">{{
                                appSettings?.nomor_rekening || '-'
                            }}</span>
                        </p>
                        <p>a.n. {{ appSettings?.atas_nama_rekening || '-' }}</p>
                        <img
                            v-if="
                                uploadForm.metode_pembayaran === 'qris' &&
                                appSettings?.qris_url
                            "
                            :src="appSettings.qris_url"
                            alt="QRIS Toko"
                            class="mt-2 size-32 rounded-lg border border-slate-200 bg-white object-contain p-1"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="upload-metode">Metode Pembayaran</Label>
                        <select
                            id="upload-metode"
                            v-model="uploadForm.metode_pembayaran"
                            class="flex h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS Toko</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="proof-file"
                            >Foto Bukti Bayar (JPG/PNG/WEBP, maks 2 MB)</Label
                        >
                        <input
                            id="proof-file"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            required
                            class="block w-full rounded-lg border border-slate-300 bg-white p-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                            @change="handleProofFileChange"
                        />
                        <p class="text-[11px] text-slate-500">
                            File disimpan secara privat &amp; hanya dapat
                            dilihat oleh Anda, Petugas, dan Admin.
                        </p>
                        <InputError :message="uploadForm.errors.bukti_bayar" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="uploadingTrx = null"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="bg-blue-600 text-white hover:bg-blue-700"
                            :disabled="uploadForm.processing"
                        >
                            {{
                                uploadForm.processing
                                    ? 'Mengunggah...'
                                    : 'Kirim Bukti Bayar'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
