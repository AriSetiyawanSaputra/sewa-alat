<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Boxes,
    Calendar,
    ClipboardList,
    Download,
    ExternalLink,
    FileText,
    Filter,
    Printer,
    Receipt,
    User as UserIcon,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show as antreanShow } from '@/routes/petugas/antrean';
import { index, pdf as laporanPdf } from '@/routes/petugas/laporan';
import { show as strukShow } from '@/routes/struk';
import { formatTanggal } from '@/utils/format';

type LaporanRow = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    durasi_hari: number;
    total_biaya_sewa: string;
    status_pembayaran: 'belum_bayar' | 'lunas';
    status: 'menunggu' | 'disetujui' | 'dikembalikan' | 'ditolak';
    penyewa: {
        name: string;
        no_hp: string | null;
        nik_identitas: string | null;
    } | null;
    petugas: {
        name: string;
    } | null;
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
        unit: {
            kode_aset: string;
        } | null;
    }[];
    pengembalian: {
        id_pengembalian: number;
        tgl_kembali: string;
        hari_terlambat: number;
        total_denda: string;
        status_denda: 'tidak_ada' | 'belum_lunas' | 'lunas';
    } | null;
};

type PaginatedTransaksi = {
    data: LaporanRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

type Summary = {
    total_transaksi: number;
    transaksi_disetujui: number;
    transaksi_dikembalikan: number;
    transaksi_ditolak: number;
    unit_disewa: number;
    unit_kembali: number;
    total_biaya_sewa: number;
    total_biaya_lunas: number;
    total_biaya_belum_bayar: number;
    total_denda: number;
    total_denda_lunas: number;
    total_denda_belum_lunas: number;
};

const props = defineProps<{
    transaksi: PaginatedTransaksi;
    summary: Summary;
    filters: {
        tanggal_mulai: string;
        tanggal_selesai: string;
        status: string;
        status_pembayaran: string;
    };
    today: string;
}>();

defineOptions({
    layout: {
        title: 'Laporan Operasional',
    },
});

const tanggalMulai = ref(props.filters.tanggal_mulai);
const tanggalSelesai = ref(props.filters.tanggal_selesai);
const status = ref(props.filters.status);
const statusPembayaran = ref(props.filters.status_pembayaran);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            tanggal_mulai: tanggalMulai.value || undefined,
            tanggal_selesai: tanggalSelesai.value || undefined,
            status: status.value || 'semua',
            status_pembayaran: statusPembayaran.value || 'semua',
        },
        { preserveState: true, replace: true },
    );
}

function setPresetRange(daysBack: number): void {
    const end = new Date(`${props.today}T00:00:00`);
    const start = new Date(end);
    start.setDate(end.getDate() - daysBack);

    const fmt = (d: Date): string => {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    };

    tanggalMulai.value = fmt(start);
    tanggalSelesai.value = props.today;
    applyFilters();
}

function setMonthRange(): void {
    const startOfMonth = `${props.today.slice(0, 7)}-01`;
    tanggalMulai.value = startOfMonth;
    tanggalSelesai.value = props.today;
    applyFilters();
}

const pdfDownloadUrl = computed(() =>
    laporanPdf.url({
        query: {
            tanggal_mulai: tanggalMulai.value,
            tanggal_selesai: tanggalSelesai.value,
            status: status.value,
            status_pembayaran: statusPembayaran.value,
            mode: 'download',
        },
    }),
);

const pdfStreamUrl = computed(() =>
    laporanPdf.url({
        query: {
            tanggal_mulai: tanggalMulai.value,
            tanggal_selesai: tanggalSelesai.value,
            status: status.value,
            status_pembayaran: statusPembayaran.value,
            mode: 'stream',
        },
    }),
);

function canPrintStruk(row: LaporanRow): boolean {
    return row.status === 'disetujui' || row.status === 'dikembalikan';
}
</script>

<template>
    <Head title="Laporan Operasional Petugas" />

    <div class="flex flex-col gap-4">
        <!-- Operational Filter Card -->
        <section
            class="space-y-3.5 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <Filter class="size-4" />
                    </div>
                    <div>
                        <h1 class="text-sm font-bold text-slate-900">
                            Riwayat &amp; Laporan Operasional
                        </h1>
                        <p class="text-[11px] text-slate-500">
                            Rekap transaksi, cetak struk, &amp; unduh laporan
                            PDF.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Quick Date Presets -->
            <div class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    class="min-h-[34px] rounded-full border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 active:scale-95"
                    @click="setPresetRange(0)"
                >
                    Hari Ini
                </button>
                <button
                    type="button"
                    class="min-h-[34px] rounded-full border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 active:scale-95"
                    @click="setPresetRange(6)"
                >
                    7 Hari Terakhir
                </button>
                <button
                    type="button"
                    class="min-h-[34px] rounded-full border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 active:scale-95"
                    @click="setMonthRange"
                >
                    Bulan Ini
                </button>
            </div>

            <form @submit.prevent="applyFilters" class="space-y-3">
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <Label
                            for="tgl-mulai"
                            class="text-[11px] text-slate-500"
                        >
                            Tanggal Mulai
                        </Label>
                        <Input
                            id="tgl-mulai"
                            v-model="tanggalMulai"
                            type="date"
                            class="min-h-[42px] rounded-xl border-slate-200 bg-slate-50/70 text-xs tabular-nums"
                        />
                    </div>
                    <div class="space-y-1">
                        <Label
                            for="tgl-selesai"
                            class="text-[11px] text-slate-500"
                        >
                            Tanggal Selesai
                        </Label>
                        <Input
                            id="tgl-selesai"
                            v-model="tanggalSelesai"
                            type="date"
                            class="min-h-[42px] rounded-xl border-slate-200 bg-slate-50/70 text-xs tabular-nums"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <Label
                            for="filter-status"
                            class="text-[11px] text-slate-500"
                        >
                            Status Transaksi
                        </Label>
                        <select
                            id="filter-status"
                            v-model="status"
                            class="flex min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs font-medium text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option value="semua">Semua Status</option>
                            <option value="disetujui">
                                Disetujui / Disewa
                            </option>
                            <option value="dikembalikan">Dikembalikan</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <Label
                            for="filter-bayar"
                            class="text-[11px] text-slate-500"
                        >
                            Status Pembayaran
                        </Label>
                        <select
                            id="filter-bayar"
                            v-model="statusPembayaran"
                            class="flex min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs font-medium text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option value="semua">Semua Pembayaran</option>
                            <option value="lunas">Lunas</option>
                            <option value="belum_bayar">Belum Bayar</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <Button
                        type="submit"
                        variant="outline"
                        class="min-h-[44px] rounded-xl border-slate-300 bg-white font-semibold text-slate-800 hover:bg-slate-50"
                    >
                        Terapkan Filter
                    </Button>
                    <a
                        :href="pdfDownloadUrl"
                        class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <Download class="size-4" />
                        Unduh Laporan PDF
                    </a>
                    <a
                        :href="pdfStreamUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50/70 px-3.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100/70 active:scale-[0.98]"
                    >
                        <ExternalLink class="size-4" />
                        Pratinjau PDF
                    </a>
                </div>
            </form>
        </section>

        <!-- Operational KPI Summary (2x2 Mobile, 4 cols Desktop) -->
        <section class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-medium text-slate-500">
                        Total Transaksi
                    </p>
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <ClipboardList class="size-3.5" />
                    </span>
                </div>
                <p
                    class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 tabular-nums"
                >
                    {{ summary.total_transaksi }}
                </p>
                <p class="mt-0.5 text-[10px] text-slate-500 tabular-nums">
                    {{ summary.transaksi_dikembalikan }} selesai ·
                    {{ summary.transaksi_ditolak }} ditolak
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-medium text-slate-500">
                        Unit Disewa / Kembali
                    </p>
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600"
                    >
                        <Boxes class="size-3.5" />
                    </span>
                </div>
                <p
                    class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 tabular-nums"
                >
                    {{ summary.unit_disewa }}
                    <span class="text-sm font-medium text-slate-400">/</span>
                    <span class="text-emerald-700">{{
                        summary.unit_kembali
                    }}</span>
                </p>
                <p class="mt-0.5 text-[10px] text-slate-500">
                    Aktif keluar / sudah kembali
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-medium text-slate-500">
                        Total Biaya Sewa
                    </p>
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                    >
                        <Wallet class="size-3.5" />
                    </span>
                </div>
                <p
                    class="mt-1.5 text-base font-bold tracking-tight break-words text-emerald-700"
                >
                    <CurrencyText :amount="summary.total_biaya_sewa" />
                </p>
                <p class="mt-0.5 text-[10px] text-slate-500">
                    Lunas:
                    <CurrencyText :amount="summary.total_biaya_lunas" />
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-medium text-slate-500">
                        Total Denda
                    </p>
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600"
                    >
                        <AlertTriangle class="size-3.5" />
                    </span>
                </div>
                <p
                    class="mt-1.5 text-base font-bold tracking-tight break-words"
                    :class="
                        summary.total_denda > 0
                            ? 'text-rose-700'
                            : 'text-slate-900'
                    "
                >
                    <CurrencyText :amount="summary.total_denda" />
                </p>
                <p class="mt-0.5 text-[10px] text-slate-500">
                    Lunas:
                    <CurrencyText :amount="summary.total_denda_lunas" />
                </p>
            </div>
        </section>

        <!-- Transaction List -->
        <section class="flex flex-col gap-3">
            <div class="flex items-center justify-between px-0.5">
                <h2
                    class="text-xs font-semibold tracking-wider text-slate-500 uppercase tabular-nums"
                >
                    Daftar Transaksi ({{ transaksi.total }})
                </h2>
            </div>

            <article
                v-for="item in transaksi.data"
                :key="item.id_penyewaan"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs"
            >
                <!-- Header -->
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3"
                >
                    <Link
                        :href="antreanShow(item.id_penyewaan)"
                        class="hover:opacity-80"
                    >
                        <AssetCodeTag
                            :code="item.kode_transaksi"
                            :color-hex="item.barang?.kategori?.kode_warna"
                        />
                    </Link>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <StatusBadge :status="item.status" />
                        <StatusBadge
                            v-if="item.status !== 'ditolak'"
                            :status="item.status_pembayaran"
                            :label="
                                item.status_pembayaran === 'lunas'
                                    ? 'Lunas'
                                    : 'Belum Bayar'
                            "
                            :show-dot="false"
                        />
                    </div>
                </div>

                <!-- Body -->
                <div class="space-y-2.5 px-4 py-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <Link
                                :href="antreanShow(item.id_penyewaan)"
                                class="text-sm leading-snug font-bold text-slate-900 hover:text-blue-700"
                            >
                                {{ item.barang?.nama_barang ?? '-' }}
                            </Link>
                            <p
                                class="mt-0.5 text-xs text-slate-500 tabular-nums"
                            >
                                {{ item.jumlah_sewa }} unit ·
                                {{ item.durasi_hari }} hari
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-[11px] text-slate-500">Biaya Sewa</p>
                            <p class="text-sm font-bold text-slate-900">
                                <CurrencyText
                                    :amount="item.total_biaya_sewa"
                                    free-label="Gratis"
                                />
                            </p>
                            <p
                                v-if="
                                    item.pengembalian &&
                                    Number(item.pengembalian.total_denda) > 0
                                "
                                class="text-[11px] font-semibold text-rose-700"
                            >
                                + Denda
                                <CurrencyText
                                    :amount="item.pengembalian.total_denda"
                                />
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600"
                    >
                        <span class="flex items-center gap-1.5 font-medium">
                            <UserIcon class="size-3.5 text-slate-400" />
                            {{ item.penyewa?.name ?? '-' }}
                        </span>
                        <span
                            class="flex items-center gap-1.5 text-slate-500 tabular-nums"
                        >
                            <Calendar class="size-3.5 text-slate-400" />
                            {{ formatTanggal(item.tgl_sewa) }} –
                            {{ formatTanggal(item.tgl_kembali_rencana) }}
                        </span>
                    </div>

                    <div
                        v-if="item.units.length > 0"
                        class="flex flex-wrap gap-1.5"
                    >
                        <AssetCodeTag
                            v-for="u in item.units"
                            :key="u.id"
                            :code="u.unit?.kode_aset ?? '-'"
                            :color-hex="item.barang?.kategori?.kode_warna"
                        />
                    </div>
                </div>

                <!-- Receipt Print Actions (Only for disetujui / dikembalikan) -->
                <div
                    v-if="canPrintStruk(item)"
                    class="grid grid-cols-2 gap-2 border-t border-slate-100 bg-slate-50/70 p-3"
                >
                    <a
                        :href="
                            strukShow.url(item.id_penyewaan, {
                                query: { format: 'thermal' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <Printer class="size-4" />
                        Struk 80mm
                    </a>
                    <a
                        :href="
                            strukShow.url(item.id_penyewaan, {
                                query: { format: 'a5' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-50 active:scale-[0.98]"
                    >
                        <FileText class="size-4" />
                        Bukti A5
                    </a>
                </div>
            </article>

            <!-- Empty State -->
            <div
                v-if="transaksi.data.length === 0"
                class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-12 text-center shadow-2xs"
            >
                <Receipt class="size-9 text-slate-300" />
                <p class="text-sm font-semibold text-slate-900">
                    Tidak ada transaksi pada periode ini
                </p>
                <p class="text-xs text-slate-500">
                    Ubah rentang tanggal atau filter status untuk melihat data
                    lainnya.
                </p>
            </div>
        </section>

        <PaginationLinks
            :links="transaksi.links"
            :from="transaksi.from"
            :to="transaksi.to"
            :total="transaksi.total"
        />
    </div>
</template>
