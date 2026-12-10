<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    ClipboardList,
    Clock,
    PackagePlus,
} from '@lucide/vue';
import { computed } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/penyewa/penyewaan';
import { formatTanggal } from '@/utils/format';

type PenyewaanRow = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    durasi_hari: number;
    total_biaya_sewa: string;
    status_pembayaran: 'belum_bayar' | 'lunas';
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
    units: {
        id: number;
        kondisi_keluar: string;
        kondisi_kembali: string | null;
        catatan_unit: string | null;
        unit: {
            kode_aset: string;
        } | null;
    }[];
    pengembalian: {
        tgl_kembali: string;
        hari_terlambat: number;
        total_denda: string;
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
</script>

<template>
    <Head title="Penyewaan Saya" />

    <div class="flex flex-1 flex-col gap-6">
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
                    Pantau status persetujuan, tenggat pengembalian, unit fisik
                    yang diserahkan, serta rincian biaya dan denda.
                </p>
            </div>
            <Button
                v-if="!quotaReached"
                as-child
                class="bg-blue-600 text-white hover:bg-blue-700"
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
                class="overflow-hidden rounded-xl border bg-white shadow-2xs transition-colors"
                :class="isOverdue(trx) ? 'border-rose-300' : 'border-slate-200'"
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
                                v-if="isOverdue(trx)"
                                status="terlambat"
                                label="Melewati Tenggat"
                            />
                        </div>

                        <h2 class="text-base font-bold text-slate-900">
                            {{ trx.barang?.nama_barang ?? '-' }}
                            <span
                                class="ml-1 text-sm font-medium text-slate-500 tabular-nums"
                            >
                                · {{ trx.jumlah_sewa }} unit ·
                                {{ trx.durasi_hari }} hari
                            </span>
                        </h2>
                        <p class="text-xs text-slate-500">
                            Keperluan: {{ trx.keperluan }}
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
                                    ? 'border-rose-200 bg-rose-50 font-semibold text-rose-800'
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
                    <!-- Overdue Warning Callout -->
                    <div
                        v-if="isOverdue(trx)"
                        class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs text-rose-800"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0 text-rose-600"
                        />
                        <span>
                            Penyewaan ini telah melewati tanggal rencana
                            pengembalian ({{
                                formatTanggal(trx.tgl_kembali_rencana)
                            }}). Segera kembalikan alat ke petugas gudang untuk
                            menghentikan akumulasi denda harian.
                        </span>
                    </div>

                    <!-- Assigned Physical Units -->
                    <div
                        v-if="trx.units.length > 0"
                        class="flex flex-wrap items-center gap-2"
                    >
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
                                :color-hex="trx.barang?.kategori?.kode_warna"
                            />
                            <StatusBadge
                                v-if="u.kondisi_kembali"
                                :status="u.kondisi_kembali"
                                :show-dot="false"
                            />
                        </div>
                    </div>

                    <!-- Rejection Box -->
                    <div
                        v-if="trx.status === 'ditolak' && trx.catatan_penolakan"
                        class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800"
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

                    <!-- Financial Summary Panel (Side-by-Side Biaya Sewa & Denda) -->
                    <div
                        class="rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                    >
                        <div
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:divide-x sm:divide-slate-200"
                        >
                            <div
                                class="flex items-center justify-between sm:pr-4"
                            >
                                <div>
                                    <p
                                        class="text-[11px] font-medium text-slate-500 uppercase"
                                    >
                                        Total Biaya Sewa
                                    </p>
                                    <p
                                        class="mt-0.5 text-base font-bold text-slate-900"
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
                                class="flex items-center justify-between border-t border-slate-200 pt-3 sm:border-t-0 sm:pt-0 sm:pl-4"
                            >
                                <div>
                                    <p
                                        class="text-[11px] font-medium text-slate-500 uppercase"
                                    >
                                        Total Denda Keterlambatan
                                    </p>
                                    <p
                                        class="mt-0.5 text-base font-bold"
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

                                <div v-if="trx.pengembalian">
                                    <StatusBadge
                                        :status="trx.pengembalian.status_denda"
                                        :label="
                                            trx.pengembalian.status_denda ===
                                            'belum_lunas'
                                                ? 'Denda Belum Lunas'
                                                : trx.pengembalian
                                                        .status_denda ===
                                                    'lunas'
                                                  ? 'Denda Lunas'
                                                  : 'Tepat Waktu'
                                        "
                                        :show-dot="false"
                                    />
                                </div>
                                <span v-else class="text-xs text-slate-400">
                                    {{
                                        trx.status === 'ditolak'
                                            ? '-'
                                            : 'Belum dikembalikan'
                                    }}
                                </span>
                            </div>
                        </div>

                        <!-- Return Meta Details -->
                        <div
                            v-if="trx.pengembalian"
                            class="mt-3 border-t border-slate-200/80 pt-2.5 text-xs text-slate-600"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span>
                                    Dikembalikan pada
                                    <strong class="text-slate-900 tabular-nums">
                                        {{
                                            formatTanggal(
                                                trx.pengembalian.tgl_kembali,
                                            )
                                        }}
                                    </strong>
                                </span>
                                <span
                                    v-if="trx.pengembalian.hari_terlambat > 0"
                                    class="font-semibold text-rose-700 tabular-nums"
                                >
                                    (Terlambat
                                    {{ trx.pengembalian.hari_terlambat }} hari)
                                </span>
                                <span
                                    v-else
                                    class="font-semibold text-blue-700"
                                >
                                    (Tepat waktu)
                                </span>
                            </div>
                            <p
                                v-if="trx.pengembalian.catatan_pengembalian"
                                class="mt-1 text-slate-500"
                            >
                                Catatan petugas:
                                {{ trx.pengembalian.catatan_pengembalian }}
                            </p>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <!-- Empty State -->
        <div
            v-else
            class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-2xs"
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
    </div>
</template>
