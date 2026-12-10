<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    Boxes,
    Clock,
    FileBarChart2,
    MessageCircle,
    QrCode,
    ShieldCheck,
    Tags,
    Users,
    Wallet,
} from '@lucide/vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index as barangIndex } from '@/routes/admin/barang';
import { index as cetakStikerIndex } from '@/routes/admin/cetak-stiker';
import { index as kategoriIndex } from '@/routes/admin/kategori';
import { index as laporanIndex } from '@/routes/admin/laporan';
import { index as logAktivitasIndex } from '@/routes/admin/log-aktivitas';
import { index as unitBarangIndex } from '@/routes/admin/unit-barang';
import { index as usersIndex } from '@/routes/admin/users';

type AdminStats = {
    totalUsers: number;
    totalKategori: number;
    totalBarang: number;
    totalUnit: number;
    unitTersedia: number;
    unitDipinjam: number;
    unitRusak: number;
    unitHilang: number;
    penyewaanMenunggu: number;
    penyewaanAktif: number;
    pendapatanLunas: number;
    dendaBelumLunas: number;
    kycMenunggu?: number;
};

type ActiveRentalItem = {
    id_penyewaan: number;
    kode_transaksi: string;
    penyewa_name: string;
    nama_barang: string;
    tgl_kembali_rencana: string;
    is_overdue: boolean;
    status_pembayaran: string;
    total_biaya_sewa: number;
    wa_reminder_url: string | null;
};

type KategoriSummary = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
    last_sequence: number;
    barang_count: number;
};

defineProps<{
    stats: AdminStats;
    kategoriSummary: KategoriSummary[];
    activeRentals?: ActiveRentalItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard Admin',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard Admin" />

    <div class="flex min-w-0 flex-1 flex-col gap-5 p-4 sm:gap-6 md:p-6">
        <!-- Responsive Page Header -->
        <div
            class="animate-fade-up flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Ringkasan Operasional SewaAlat
                </h1>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    Pantau status inventaris fisik, kategori aset, transaksi
                    aktif, dan pendapatan sewa secara real-time.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    class="flex-1 border-slate-300 bg-white text-slate-700 hover:bg-slate-50 sm:flex-initial"
                >
                    <Link :href="cetakStikerIndex()">
                        <QrCode class="size-4 shrink-0" />
                        <span>Cetak Stiker QR</span>
                    </Link>
                </Button>
                <Button
                    as-child
                    size="sm"
                    class="flex-1 bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800 sm:flex-initial"
                >
                    <Link :href="unitBarangIndex()">
                        <Boxes class="size-4 shrink-0" />
                        <span>Kelola Unit Fisik</span>
                    </Link>
                </Button>
            </div>
        </div>

        <!-- 4-Column Responsive KPI Grid -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                class="animate-fade-up min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md sm:p-5"
                style="animation-delay: 30ms"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Pendapatan Sewa Lunas
                        </p>
                        <p
                            class="mt-2 text-xl font-bold tracking-tight break-words text-slate-900 tabular-nums sm:text-2xl"
                        >
                            <CurrencyText :amount="stats.pendapatanLunas" />
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                    >
                        <Wallet class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    <span>Denda belum lunas</span>
                    <span
                        class="font-semibold"
                        :class="
                            stats.dendaBelumLunas > 0
                                ? 'text-amber-700'
                                : 'text-slate-700'
                        "
                    >
                        <CurrencyText :amount="stats.dendaBelumLunas" />
                    </span>
                </div>
            </div>

            <div
                class="animate-fade-up min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md sm:p-5"
                style="animation-delay: 70ms"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Total Unit Fisik
                        </p>
                        <p
                            class="mt-2 text-xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-2xl"
                        >
                            {{ stats.totalUnit }}
                            <span class="text-sm font-medium text-slate-400">
                                unit
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600"
                    >
                        <Boxes class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 border-t border-slate-100 pt-3 text-xs tabular-nums"
                >
                    <span class="font-medium text-emerald-700">
                        {{ stats.unitTersedia }} tersedia
                    </span>
                    <span class="text-slate-300">·</span>
                    <span class="font-medium text-blue-700">
                        {{ stats.unitDipinjam }} dipinjam
                    </span>
                    <span class="text-slate-300">·</span>
                    <span class="font-medium text-rose-700">
                        {{ stats.unitRusak }} rusak
                    </span>
                </div>
            </div>

            <div
                class="animate-fade-up min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md sm:p-5"
                style="animation-delay: 110ms"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Transaksi Aktif
                        </p>
                        <p
                            class="mt-2 text-xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-2xl"
                        >
                            {{ stats.penyewaanAktif }}
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <Clock class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    <span>Menunggu verifikasi</span>
                    <StatusBadge
                        :status="
                            stats.penyewaanMenunggu > 0 ? 'menunggu' : 'selesai'
                        "
                        :label="`${stats.penyewaanMenunggu} antrean`"
                        :show-dot="false"
                    />
                </div>
            </div>

            <div
                class="animate-fade-up min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md sm:p-5"
                style="animation-delay: 150ms"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Katalog &amp; Pengguna
                        </p>
                        <p
                            class="mt-2 text-xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-2xl"
                        >
                            {{ stats.totalBarang }}
                            <span class="text-sm font-medium text-slate-400">
                                alat
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700"
                    >
                        <Users class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500 tabular-nums"
                >
                    <span>{{ stats.totalKategori }} kategori aktif</span>
                    <span class="font-medium text-slate-700">
                        {{ stats.totalUsers }} pengguna
                    </span>
                </div>
            </div>
        </div>

        <!-- Adaptive 12-Column Main Overview Grid -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <!-- Kategori & Identitas Aset Panel -->
            <div
                class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs lg:col-span-8"
            >
                <div
                    class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-900">
                            Status Inventaris &amp; Identitas Kategori
                        </h2>
                        <p class="text-xs text-slate-500">
                            Prefiks kode aset, urutan monotonik terakhir, dan
                            warna strip stiker QR.
                        </p>
                    </div>
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="self-start text-blue-600 hover:bg-blue-50 hover:text-blue-700 sm:self-auto"
                    >
                        <Link :href="kategoriIndex()">
                            Kelola Kategori
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                </div>

                <!-- Distribusi Status Unit Fisik -->
                <div
                    class="grid grid-cols-2 gap-2.5 border-b border-slate-200 bg-slate-50/70 px-4 py-3.5 sm:grid-cols-4 sm:px-5"
                >
                    <div
                        class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2"
                    >
                        <StatusBadge status="tersedia" />
                        <span
                            class="text-sm font-bold text-slate-900 tabular-nums"
                        >
                            {{ stats.unitTersedia }}
                        </span>
                    </div>
                    <div
                        class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2"
                    >
                        <StatusBadge status="dipinjam" />
                        <span
                            class="text-sm font-bold text-slate-900 tabular-nums"
                        >
                            {{ stats.unitDipinjam }}
                        </span>
                    </div>
                    <div
                        class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2"
                    >
                        <StatusBadge status="rusak" />
                        <span
                            class="text-sm font-bold text-slate-900 tabular-nums"
                        >
                            {{ stats.unitRusak }}
                        </span>
                    </div>
                    <div
                        class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2"
                    >
                        <StatusBadge status="hilang" />
                        <span
                            class="text-sm font-bold text-slate-900 tabular-nums"
                        >
                            {{ stats.unitHilang }}
                        </span>
                    </div>
                </div>

                <!-- Mobile Card List (< md) -->
                <div class="divide-y divide-slate-100 md:hidden">
                    <div
                        v-for="item in kategoriSummary"
                        :key="item.id_kategori"
                        class="space-y-2 px-4 py-3.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <AssetCodeTag
                                    :code="item.kode_kategori"
                                    :color-hex="item.kode_warna"
                                />
                                <span
                                    class="truncate text-sm font-semibold text-slate-900"
                                >
                                    {{ item.nama_kategori }}
                                </span>
                            </div>
                            <span
                                class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700 tabular-nums"
                            >
                                {{ item.barang_count }} alat
                            </span>
                        </div>
                        <div
                            class="flex items-center justify-between gap-2 text-xs text-slate-500"
                        >
                            <span
                                class="inline-flex items-center gap-1.5 font-mono"
                            >
                                <span
                                    class="size-2.5 rounded-full ring-1 ring-black/10"
                                    :style="{
                                        backgroundColor: item.kode_warna,
                                    }"
                                />
                                {{ item.kode_warna }}
                            </span>
                            <span class="font-mono font-semibold tabular-nums">
                                Seq: {{ item.kode_kategori }}-{{
                                    String(item.last_sequence).padStart(4, '0')
                                }}
                            </span>
                        </div>
                    </div>
                    <p
                        v-if="kategoriSummary.length === 0"
                        class="px-4 py-8 text-center text-sm text-slate-500"
                    >
                        Belum ada kategori aset yang terdaftar.
                    </p>
                </div>

                <!-- Desktop/Tablet Scroll-Safe Table (>= md) -->
                <div class="hidden w-full overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                        >
                            <tr>
                                <th class="px-5 py-3 whitespace-nowrap">
                                    Kode Kategori
                                </th>
                                <th class="px-5 py-3">Nama Kategori</th>
                                <th class="px-5 py-3 whitespace-nowrap">
                                    Warna Hex
                                </th>
                                <th class="px-5 py-3 whitespace-nowrap">
                                    Sequence Terakhir
                                </th>
                                <th
                                    class="px-5 py-3 text-right whitespace-nowrap"
                                >
                                    Jumlah Barang
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="item in kategoriSummary"
                                :key="item.id_kategori"
                                class="transition-colors duration-150 hover:bg-blue-50/40"
                            >
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <AssetCodeTag
                                        :code="item.kode_kategori"
                                        :color-hex="item.kode_warna"
                                    />
                                </td>
                                <td
                                    class="px-5 py-3 font-medium text-slate-900"
                                >
                                    {{ item.nama_kategori }}
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-xs text-slate-700"
                                    >
                                        <span
                                            class="size-2.5 rounded-full ring-1 ring-black/10"
                                            :style="{
                                                backgroundColor:
                                                    item.kode_warna,
                                            }"
                                        />
                                        {{ item.kode_warna }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span
                                        class="font-mono text-xs font-semibold tracking-wider text-slate-600 tabular-nums"
                                    >
                                        {{ item.kode_kategori }}-{{
                                            String(item.last_sequence).padStart(
                                                4,
                                                '0',
                                            )
                                        }}
                                    </span>
                                </td>
                                <td
                                    class="px-5 py-3 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums"
                                >
                                    {{ item.barang_count }}
                                </td>
                            </tr>
                            <tr v-if="kategoriSummary.length === 0">
                                <td
                                    colspan="5"
                                    class="px-5 py-8 text-center text-sm text-slate-500"
                                >
                                    Belum ada kategori aset yang terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right Column: Quick Links & Alert -->
            <div
                class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white shadow-2xs lg:col-span-4"
            >
                <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        Akses Cepat Admin
                    </h2>
                    <p class="text-xs text-slate-500">
                        Navigasi langsung ke modul operasional utama.
                    </p>
                </div>

                <div class="flex flex-1 flex-col gap-2.5 p-4 sm:p-5">
                    <Link
                        :href="usersIndex()"
                        class="group flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-700 transition-all duration-150 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 active:scale-[0.99]"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <Users
                                class="size-4 shrink-0 text-slate-400 group-hover:text-blue-600"
                            />
                            <span class="truncate">Manajemen Pengguna</span>
                        </span>
                        <ArrowRight
                            class="size-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-blue-600"
                        />
                    </Link>

                    <Link
                        :href="barangIndex()"
                        class="group flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-700 transition-all duration-150 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 active:scale-[0.99]"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <Tags
                                class="size-4 shrink-0 text-slate-400 group-hover:text-blue-600"
                            />
                            <span class="truncate"
                                >Katalog Barang &amp; Tarif</span
                            >
                        </span>
                        <ArrowRight
                            class="size-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-blue-600"
                        />
                    </Link>

                    <Link
                        :href="laporanIndex()"
                        class="group flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-700 transition-all duration-150 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 active:scale-[0.99]"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <FileBarChart2
                                class="size-4 shrink-0 text-slate-400 group-hover:text-blue-600"
                            />
                            <span class="truncate">Pusat Laporan PDF</span>
                        </span>
                        <ArrowRight
                            class="size-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-blue-600"
                        />
                    </Link>

                    <Link
                        :href="logAktivitasIndex()"
                        class="group flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-700 transition-all duration-150 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 active:scale-[0.99]"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <Activity
                                class="size-4 shrink-0 text-slate-400 group-hover:text-blue-600"
                            />
                            <span class="truncate"
                                >Audit Trail (Log Aktivitas)</span
                            >
                        </span>
                        <ArrowRight
                            class="size-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-blue-600"
                        />
                    </Link>

                    <Link
                        v-if="(stats.kycMenunggu ?? 0) > 0"
                        :href="
                            usersIndex.url({
                                query: { kyc_status: 'menunggu_verifikasi' },
                            })
                        "
                        class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 transition hover:bg-amber-100/70"
                    >
                        <ShieldCheck
                            class="mt-0.5 size-4 shrink-0 text-amber-600"
                        />
                        <div class="min-w-0 leading-relaxed">
                            <p class="font-semibold">
                                Verifikasi KYC Menunggu ({{
                                    stats.kycMenunggu
                                }})
                            </p>
                            <p class="mt-0.5">
                                Klik untuk meninjau dokumen identitas penyewa.
                            </p>
                        </div>
                    </Link>

                    <div
                        v-if="stats.unitRusak > 0 || stats.unitHilang > 0"
                        class="mt-auto flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0 text-rose-600"
                        />
                        <div class="min-w-0 leading-relaxed">
                            <p class="font-semibold">
                                Perhatian Aset Bermasalah
                            </p>
                            <p class="mt-0.5 tabular-nums">
                                Terdapat
                                <strong>{{ stats.unitRusak }}</strong> unit
                                rusak dan
                                <strong>{{ stats.unitHilang }}</strong> unit
                                hilang yang dikecualikan dari stok tersedia.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaksi Aktif & Pengingat Cepat WhatsApp (Admin) -->
        <div
            v-if="activeRentals && activeRentals.length > 0"
            class="min-w-0 rounded-xl border border-slate-200/80 bg-white shadow-sm"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Transaksi Sedang Disewa &amp; Pengingat WhatsApp
                    </h2>
                    <p class="text-xs text-slate-500">
                        Kirim pengingat tenggat kembali atau tagihan 1-klik
                        langsung ke WhatsApp penyewa.
                    </p>
                </div>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    {{ activeRentals.length }} transaksi aktif
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Penyewa &amp; Alat</th>
                            <th class="px-5 py-3">Tenggat</th>
                            <th class="px-5 py-3 text-right">Biaya Sewa</th>
                            <th class="px-5 py-3 text-right">Pengingat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="row in activeRentals"
                            :key="row.id_penyewaan"
                            class="hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3 whitespace-nowrap">
                                <AssetCodeTag :code="row.kode_transaksi" />
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">
                                    {{ row.penyewa_name }}
                                </p>
                                <p
                                    class="max-w-xs truncate text-xs text-slate-500"
                                >
                                    {{ row.nama_barang }}
                                </p>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-xs font-medium text-slate-700 tabular-nums"
                                    >
                                        {{ row.tgl_kembali_rencana }}
                                    </span>
                                    <StatusBadge
                                        v-if="row.is_overdue"
                                        status="terlambat"
                                        label="Terlambat"
                                    />
                                </div>
                            </td>
                            <td
                                class="px-5 py-3 text-right font-semibold whitespace-nowrap text-slate-900"
                            >
                                <CurrencyText :amount="row.total_biaya_sewa" />
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a
                                    v-if="row.wa_reminder_url"
                                    :href="row.wa_reminder_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                >
                                    <MessageCircle class="size-3.5" />
                                    Kirim WA
                                </a>
                                <span
                                    v-else
                                    class="text-xs text-slate-400 italic"
                                >
                                    No. WA kosong
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
