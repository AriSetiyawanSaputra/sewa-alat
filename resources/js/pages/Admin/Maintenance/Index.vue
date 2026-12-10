<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock,
    Download,
    Play,
    Plus,
    Search,
    TrendingUp,
    Wallet,
    Wrench,
} from '@lucide/vue';
import { ref } from 'vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { csv as maintenanceCsv } from '@/routes/admin/laporan/maintenance';
import {
    complete as completeRoute,
    index,
    start as startRoute,
    store as storeRoute,
} from '@/routes/admin/maintenance';
import { formatTanggal } from '@/utils/format';

type MaintenanceRow = {
    id: number;
    unit_barang_id: number;
    tanggal_masuk: string;
    tanggal_selesai: string | null;
    jenis_kerusakan: string;
    vendor: string | null;
    biaya: string;
    status: 'dijadwalkan' | 'dalam_servis' | 'selesai';
    catatan: string | null;
    unit: {
        id_unit: number;
        kode_aset: string;
        lokasi_gudang: string;
        status_unit: string;
        barang: {
            nama_barang: string;
            kategori: {
                kode_kategori: string;
                kode_warna: string;
            } | null;
        } | null;
    } | null;
    creator: { name: string } | null;
};

type EligibleUnit = {
    id_unit: number;
    kode_aset: string;
    lokasi_gudang: string;
    status_unit: string;
    kondisi_fisik: string;
    barang: {
        nama_barang: string;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
};

type RoiRow = {
    id_unit: number;
    kode_aset: string;
    nama_barang: string;
    kode_kategori: string;
    kode_warna: string;
    lokasi_gudang: string;
    status_unit: string;
    frekuensi_sewa: number;
    pendapatan_sewa: number;
    frekuensi_servis: number;
    biaya_servis: number;
    margin_bersih: number;
    roi_persen: number | null;
};

const props = defineProps<{
    logs: {
        data: MaintenanceRow[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    eligibleUnits: EligibleUnit[];
    lokasiOptions: string[];
    roiAnalytics: {
        rows: RoiRow[];
        totals: {
            total_pendapatan: number;
            total_biaya_servis: number;
            total_margin_bersih: number;
            total_servis: number;
        };
    };
    summary: {
        dalamServis: number;
        dijadwalkan: number;
        selesai: number;
        totalBiaya: number;
    };
    filters: {
        search: string;
        status: string;
        lokasi_gudang: string;
    };
    today: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Perawatan & Servis Aset', href: index() },
        ],
    },
});

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const lokasiFilter = ref(props.filters.lokasi_gudang);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            lokasi_gudang: lokasiFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    statusFilter.value = '';
    lokasiFilter.value = '';
    applyFilters();
}

const isCreateOpen = ref(false);
const createForm = useForm({
    unit_barang_id: (props.eligibleUnits[0]?.id_unit ?? '') as string | number,
    tanggal_masuk: props.today,
    jenis_kerusakan: '',
    vendor: '',
    biaya: 0,
    status: 'dalam_servis' as 'dijadwalkan' | 'dalam_servis',
    catatan: '',
});

function openCreateModal(): void {
    createForm.reset();
    createForm.clearErrors();
    createForm.unit_barang_id = props.eligibleUnits[0]?.id_unit ?? '';
    createForm.tanggal_masuk = props.today;
    createForm.status = 'dalam_servis';
    createForm.biaya = 0;
    isCreateOpen.value = true;
}

function submitCreate(): void {
    createForm.post(storeRoute.url(), {
        preserveScroll: true,
        onSuccess: () => {
            isCreateOpen.value = false;
        },
    });
}

function handleStartService(log: MaintenanceRow): void {
    router.patch(startRoute.url(log.id), {}, { preserveScroll: true });
}

const completingLog = ref<MaintenanceRow | null>(null);
const completeForm = useForm({
    tanggal_selesai: props.today,
    biaya: 0,
    catatan: '',
});

function openCompleteModal(log: MaintenanceRow): void {
    completingLog.value = log;
    completeForm.clearErrors();
    completeForm.tanggal_selesai = props.today;
    completeForm.biaya = Number(log.biaya ?? 0);
    completeForm.catatan = log.catatan ?? '';
}

function submitComplete(): void {
    if (!completingLog.value) {
        return;
    }
    completeForm.patch(completeRoute.url(completingLog.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            completingLog.value = null;
        },
    });
}
</script>

<template>
    <div class="flex min-w-0 flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Perawatan & Servis Aset" />

        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Perawatan &amp; Servis Aset
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Catat riwayat perbaikan unit fisik, sinkronisasi status
                    perawatan otomatis, dan pantau profitabilitas ROI per unit.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    :href="
                        maintenanceCsv.url({
                            query: {
                                status: statusFilter || undefined,
                                lokasi_gudang: lokasiFilter || undefined,
                            },
                        })
                    "
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-blue-50 hover:text-blue-700"
                >
                    <Download class="size-4" />
                    Ekspor CSV
                </a>
                <Button
                    class="bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    :disabled="eligibleUnits.length === 0"
                    @click="openCreateModal"
                >
                    <Plus class="size-4" />
                    Catat Servis Baru
                </Button>
            </div>
        </div>

        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 uppercase">
                            Sedang Dalam Servis
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold text-slate-900 tabular-nums"
                        >
                            {{ summary.dalamServis }}
                            <span class="text-sm font-medium text-slate-400">
                                unit
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600"
                    >
                        <Wrench class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500 tabular-nums">
                    Dijadwalkan: <strong>{{ summary.dijadwalkan }}</strong> log
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 uppercase">
                            Servis Selesai
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold text-slate-900 tabular-nums"
                        >
                            {{ summary.selesai }}
                        </p>
                    </div>
                    <div
                        class="flex size-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                    >
                        <CheckCircle2 class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Unit otomatis kembali ke stok tersedia
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 uppercase">
                            Total Biaya Servis
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold text-rose-700 tabular-nums"
                        >
                            <CurrencyText :amount="summary.totalBiaya" />
                        </p>
                    </div>
                    <div
                        class="flex size-10 items-center justify-center rounded-lg bg-rose-50 text-rose-600"
                    >
                        <Wallet class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Akumulasi biaya perawatan aset
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 uppercase">
                            Margin Bersih Aset
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tabular-nums"
                            :class="
                                roiAnalytics.totals.total_margin_bersih >= 0
                                    ? 'text-blue-700'
                                    : 'text-rose-700'
                            "
                        >
                            <CurrencyText
                                :amount="
                                    roiAnalytics.totals.total_margin_bersih
                                "
                            />
                        </p>
                    </div>
                    <div
                        class="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <TrendingUp class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Pendapatan sewa dikurangi biaya servis
                </p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form
                class="grid gap-3 md:grid-cols-12"
                @submit.prevent="applyFilters"
            >
                <div class="relative md:col-span-5">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari kode aset, barang, kerusakan, atau vendor..."
                        class="border-slate-200 bg-slate-50/70 pl-9 focus-visible:bg-white"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 text-sm text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-3"
                    @change="applyFilters"
                >
                    <option value="">Semua Status Servis</option>
                    <option value="dalam_servis">Dalam Servis</option>
                    <option value="dijadwalkan">Dijadwalkan</option>
                    <option value="selesai">Selesai</option>
                </select>
                <select
                    v-model="lokasiFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 text-sm text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-2"
                    @change="applyFilters"
                >
                    <option value="">Semua Gudang</option>
                    <option
                        v-for="loc in lokasiOptions"
                        :key="loc"
                        :value="loc"
                    >
                        {{ loc }}
                    </option>
                </select>
                <div class="flex gap-2 md:col-span-2">
                    <Button
                        type="submit"
                        variant="outline"
                        class="flex-1 border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        Filter
                    </Button>
                    <Button
                        v-if="search || statusFilter || lokasiFilter"
                        type="button"
                        variant="ghost"
                        class="text-slate-500"
                        @click="resetFilters"
                    >
                        Reset
                    </Button>
                </div>
            </form>
        </div>

        <!-- Maintenance Logs Table -->
        <div class="rounded-xl border border-slate-200/80 bg-white shadow-sm">
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Riwayat Log Perawatan &amp; Servis
                    </h2>
                    <p class="text-xs text-slate-500">
                        Unit berstatus Dalam Servis otomatis dikecualikan dari
                        stok &amp; jadwal booking.
                    </p>
                </div>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    Total {{ logs.total }} catatan
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Unit Aset</th>
                            <th class="px-5 py-3">Kerusakan &amp; Vendor</th>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3 text-right">Biaya</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="row in logs.data"
                            :key="row.id"
                            class="transition-colors hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="space-y-1">
                                    <AssetCodeTag
                                        :code="row.unit?.kode_aset ?? '-'"
                                        :color-hex="
                                            row.unit?.barang?.kategori
                                                ?.kode_warna
                                        "
                                    />
                                    <p
                                        class="text-xs font-medium text-slate-700"
                                    >
                                        {{
                                            row.unit?.barang?.nama_barang ?? '-'
                                        }}
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ row.unit?.lokasi_gudang ?? '-' }}
                                    </p>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">
                                    {{ row.jenis_kerusakan }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Vendor:
                                    {{ row.vendor || 'Teknisi Internal' }}
                                </p>
                                <p
                                    v-if="row.catatan"
                                    class="mt-0.5 max-w-xs truncate text-xs text-slate-400"
                                >
                                    {{ row.catatan }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                                <div
                                    class="flex items-center gap-1 text-slate-700 tabular-nums"
                                >
                                    <Clock class="size-3.5 text-slate-400" />
                                    Masuk:
                                    {{ formatTanggal(row.tanggal_masuk) }}
                                </div>
                                <div
                                    v-if="row.tanggal_selesai"
                                    class="mt-0.5 text-emerald-700 tabular-nums"
                                >
                                    Selesai:
                                    {{ formatTanggal(row.tanggal_selesai) }}
                                </div>
                            </td>
                            <td
                                class="px-5 py-3.5 text-right font-semibold whitespace-nowrap text-slate-900"
                            >
                                <CurrencyText :amount="row.biaya" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <StatusBadge :status="row.status" />
                            </td>
                            <td
                                class="px-5 py-3.5 text-right whitespace-nowrap"
                            >
                                <div
                                    class="flex items-center justify-end gap-1.5"
                                >
                                    <Button
                                        v-if="row.status === 'dijadwalkan'"
                                        size="sm"
                                        variant="outline"
                                        class="border-blue-200 text-blue-700 hover:bg-blue-50"
                                        @click="handleStartService(row)"
                                    >
                                        <Play class="size-3.5" />
                                        Mulai
                                    </Button>
                                    <Button
                                        v-if="row.status !== 'selesai'"
                                        size="sm"
                                        class="bg-blue-600 text-white hover:bg-blue-700"
                                        @click="openCompleteModal(row)"
                                    >
                                        <CheckCircle2 class="size-3.5" />
                                        Selesaikan
                                    </Button>
                                    <span v-else class="text-xs text-slate-400">
                                        Tuntas
                                    </span>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Belum ada catatan perawatan aset.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 pb-4">
                <PaginationLinks
                    :links="logs.links"
                    :from="logs.from"
                    :to="logs.to"
                    :total="logs.total"
                />
            </div>
        </div>

        <!-- Owner Analytics: Unit ROI (Revenue vs Maintenance Cost) -->
        <div class="rounded-xl border border-slate-200/80 bg-white shadow-sm">
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Analitik Profitabilitas &amp; ROI per Unit
                    </h2>
                    <p class="text-xs text-slate-500">
                        Perbandingan total pendapatan sewa vs biaya perawatan
                        serta frekuensi servis tiap unit fisik.
                    </p>
                </div>
                <div class="flex items-center gap-3 text-xs tabular-nums">
                    <span class="text-slate-600">
                        Pendapatan:
                        <strong class="text-emerald-700">
                            <CurrencyText
                                :amount="roiAnalytics.totals.total_pendapatan"
                            />
                        </strong>
                    </span>
                    <span class="text-slate-600">
                        Servis:
                        <strong class="text-rose-700">
                            <CurrencyText
                                :amount="roiAnalytics.totals.total_biaya_servis"
                            />
                        </strong>
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Unit Aset</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Frek. Sewa</th>
                            <th class="px-5 py-3 text-right">
                                Pendapatan Sewa
                            </th>
                            <th class="px-5 py-3 text-right">Frek. Servis</th>
                            <th class="px-5 py-3 text-right">Biaya Servis</th>
                            <th class="px-5 py-3 text-right">Margin Bersih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="row in roiAnalytics.rows"
                            :key="row.id_unit"
                            class="hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <AssetCodeTag
                                        :code="row.kode_aset"
                                        :color-hex="row.kode_warna"
                                    />
                                    <span
                                        class="text-xs font-medium text-slate-800"
                                    >
                                        {{ row.nama_barang }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <StatusBadge :status="row.status_unit" />
                            </td>
                            <td
                                class="px-5 py-3 text-right text-xs text-slate-600 tabular-nums"
                            >
                                {{ row.frekuensi_sewa }}×
                            </td>
                            <td
                                class="px-5 py-3 text-right font-semibold whitespace-nowrap text-emerald-700"
                            >
                                <CurrencyText :amount="row.pendapatan_sewa" />
                            </td>
                            <td
                                class="px-5 py-3 text-right text-xs text-slate-600 tabular-nums"
                            >
                                {{ row.frekuensi_servis }}×
                            </td>
                            <td
                                class="px-5 py-3 text-right font-semibold whitespace-nowrap text-rose-700"
                            >
                                <CurrencyText :amount="row.biaya_servis" />
                            </td>
                            <td
                                class="px-5 py-3 text-right font-bold whitespace-nowrap"
                                :class="
                                    row.margin_bersih >= 0
                                        ? 'text-blue-700'
                                        : 'text-rose-700'
                                "
                            >
                                <CurrencyText :amount="row.margin_bersih" />
                            </td>
                        </tr>
                        <tr v-if="roiAnalytics.rows.length === 0">
                            <td
                                colspan="7"
                                class="px-5 py-8 text-center text-xs text-slate-500"
                            >
                                Belum ada data transaksi atau perawatan untuk
                                analitik ROI unit.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Catat Servis Baru -->
        <Dialog v-model:open="isCreateOpen">
            <DialogContent class="border-slate-200 bg-white sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Catat Log Perawatan / Servis Baru</DialogTitle>
                    <DialogDescription>
                        Unit yang masuk status
                        <strong>Dalam Servis</strong> otomatis berubah menjadi
                        <em>Perawatan</em> dan dikecualikan dari stok tersedia.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div class="space-y-1.5">
                        <Label for="maint-unit">Unit Fisik</Label>
                        <select
                            id="maint-unit"
                            v-model="createForm.unit_barang_id"
                            required
                            class="flex h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option
                                v-for="u in eligibleUnits"
                                :key="u.id_unit"
                                :value="u.id_unit"
                            >
                                {{ u.kode_aset }} —
                                {{ u.barang?.nama_barang }} ({{
                                    u.status_unit
                                }})
                            </option>
                        </select>
                        <InputError
                            :message="createForm.errors.unit_barang_id"
                        />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="maint-date">Tanggal Masuk</Label>
                            <Input
                                id="maint-date"
                                v-model="createForm.tanggal_masuk"
                                type="date"
                                required
                            />
                            <InputError
                                :message="createForm.errors.tanggal_masuk"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="maint-status">Status Awal</Label>
                            <select
                                id="maint-status"
                                v-model="createForm.status"
                                class="flex h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option value="dalam_servis">
                                    Langsung Dalam Servis (Perawatan)
                                </option>
                                <option value="dijadwalkan">Dijadwalkan</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="maint-issue"
                            >Jenis / Deskripsi Kerusakan</Label
                        >
                        <Input
                            id="maint-issue"
                            v-model="createForm.jenis_kerusakan"
                            required
                            placeholder="Contoh: Pembersihan sensor & kalibrasi autofokus"
                        />
                        <InputError
                            :message="createForm.errors.jenis_kerusakan"
                        />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="maint-vendor">Vendor / Teknisi</Label>
                            <Input
                                id="maint-vendor"
                                v-model="createForm.vendor"
                                placeholder="Contoh: Sony Service Center"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="maint-cost">Estimasi Biaya (Rp)</Label>
                            <Input
                                id="maint-cost"
                                v-model.number="createForm.biaya"
                                type="number"
                                min="0"
                                step="10000"
                                class="font-mono tabular-nums"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="maint-notes">Catatan (Opsional)</Label>
                        <textarea
                            id="maint-notes"
                            v-model="createForm.catatan"
                            rows="2"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="isCreateOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="bg-blue-600 text-white hover:bg-blue-700"
                            :disabled="createForm.processing"
                        >
                            {{
                                createForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Log Servis'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Modal Selesaikan Servis -->
        <Dialog
            :open="completingLog !== null"
            @update:open="(open) => !open && (completingLog = null)"
        >
            <DialogContent class="border-slate-200 bg-white sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Selesaikan Perawatan Aset</DialogTitle>
                    <DialogDescription>
                        Unit
                        <strong>{{ completingLog?.unit?.kode_aset }}</strong>
                        akan diperbarui ke kondisi <strong>Baik</strong> dan
                        status <strong>Tersedia</strong>.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitComplete">
                    <div class="space-y-1.5">
                        <Label for="complete-date">Tanggal Selesai</Label>
                        <Input
                            id="complete-date"
                            v-model="completeForm.tanggal_selesai"
                            type="date"
                            required
                        />
                        <InputError
                            :message="completeForm.errors.tanggal_selesai"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="complete-cost"
                            >Biaya Final Servis (Rp)</Label
                        >
                        <Input
                            id="complete-cost"
                            v-model.number="completeForm.biaya"
                            type="number"
                            min="0"
                            step="10000"
                            required
                            class="font-mono tabular-nums"
                        />
                        <InputError :message="completeForm.errors.biaya" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="complete-notes"
                            >Catatan Hasil Perbaikan</Label
                        >
                        <textarea
                            id="complete-notes"
                            v-model="completeForm.catatan"
                            rows="2"
                            placeholder="Contoh: Sensor bersih dan lulus uji fungsi."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="completingLog = null"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="bg-blue-600 text-white hover:bg-blue-700"
                            :disabled="completeForm.processing"
                        >
                            {{
                                completeForm.processing
                                    ? 'Menyimpan...'
                                    : 'Tandai Selesai & Tersedia'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
