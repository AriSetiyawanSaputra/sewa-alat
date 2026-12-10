<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Boxes,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    Clock,
    FileText,
    MapPin,
    PackageCheck,
    QrCode,
    Wrench,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { index as antreanIndex } from '@/routes/petugas/antrean';
import { index as laporanIndex } from '@/routes/petugas/laporan';
import { index as pengembalianIndex } from '@/routes/petugas/pengembalian';
import { index as scannerIndex } from '@/routes/petugas/scanner';
import { index as stockOpnameIndex } from '@/routes/petugas/stock-opname';

type PetugasStats = {
    antreanMenunggu: number;
    sedangDisewa: number;
    unitTersedia: number;
    unitDipinjam: number;
    unitRusak: number;
    opnameBerjalan: number;
};

type LokasiGudang = {
    lokasi_gudang: string;
    total_unit: number;
};

defineProps<{
    stats: PetugasStats;
    lokasiGudang: LokasiGudang[];
}>();

defineOptions({
    layout: {
        title: 'Dashboard Petugas',
    },
});
</script>

<template>
    <Head title="Dashboard Petugas" />

    <div class="flex flex-col gap-4">
        <!-- Primary Mobile-First Quick Scan CTA Banner -->
        <section
            class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 to-blue-700 p-5 text-white shadow-sm"
        >
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0 space-y-1">
                    <p
                        class="text-[11px] font-semibold tracking-wider text-blue-100 uppercase"
                    >
                        Operasional Lapangan
                    </p>
                    <h1 class="text-lg leading-tight font-bold">
                        Pindai QR Unit Instan
                    </h1>
                    <p class="text-xs leading-relaxed text-blue-50/90">
                        Cek status unit, proses serah terima, atau pengembalian
                        alat langsung satu tangan.
                    </p>
                </div>
                <Button
                    as-child
                    class="min-h-[48px] shrink-0 rounded-xl bg-white px-4 font-bold text-blue-700 shadow-sm hover:bg-blue-50 active:scale-95"
                >
                    <Link :href="scannerIndex()">
                        <QrCode class="size-5" />
                        Scan
                    </Link>
                </Button>
            </div>
        </section>

        <!-- Compact 2x2 Operational KPIs -->
        <section class="grid grid-cols-2 gap-3">
            <div
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">
                        Antrean Menunggu
                    </p>
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600"
                    >
                        <Clock class="size-4" />
                    </span>
                </div>
                <p
                    class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                >
                    {{ stats.antreanMenunggu }}
                </p>
                <p class="mt-0.5 text-[11px] text-slate-500">
                    Perlu verifikasi
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">
                        Sedang Disewa
                    </p>
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <ClipboardList class="size-4" />
                    </span>
                </div>
                <p
                    class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                >
                    {{ stats.sedangDisewa }}
                </p>
                <p class="mt-0.5 text-[11px] text-slate-500">Transaksi aktif</p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">
                        Unit Tersedia
                    </p>
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                    >
                        <Boxes class="size-4" />
                    </span>
                </div>
                <p
                    class="mt-2 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums"
                >
                    {{ stats.unitTersedia }}
                </p>
                <p class="mt-0.5 text-[11px] text-slate-500 tabular-nums">
                    {{ stats.unitDipinjam }} dipinjam
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">
                        Rusak / Opname
                    </p>
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600"
                    >
                        <Wrench class="size-4" />
                    </span>
                </div>
                <p
                    class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                >
                    {{ stats.unitRusak }}
                </p>
                <p class="mt-0.5 text-[11px] text-slate-500 tabular-nums">
                    {{ stats.opnameBerjalan }} sesi opname aktif
                </p>
            </div>
        </section>

        <!-- Thumb-Friendly Action Menu Tiles -->
        <section class="flex flex-col gap-2.5">
            <h2
                class="px-0.5 text-xs font-semibold tracking-wider text-slate-500 uppercase"
            >
                Tugas Operasional
            </h2>

            <Link
                :href="antreanIndex()"
                class="flex min-h-[64px] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 shadow-2xs transition-colors hover:border-blue-300 active:scale-[0.99]"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
                    >
                        <ClipboardList class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">
                            Antrean &amp; Serah Terima
                        </p>
                        <p class="truncate text-xs text-slate-500">
                            Verifikasi pengajuan &amp; scan unit keluar
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span
                        v-if="stats.antreanMenunggu > 0"
                        class="inline-flex min-w-6 items-center justify-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800 tabular-nums"
                    >
                        {{ stats.antreanMenunggu }}
                    </span>
                    <ChevronRight class="size-4 text-slate-400" />
                </div>
            </Link>

            <Link
                :href="pengembalianIndex()"
                class="flex min-h-[64px] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 shadow-2xs transition-colors hover:border-blue-300 active:scale-[0.99]"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
                    >
                        <PackageCheck class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">
                            Pengembalian Alat
                        </p>
                        <p class="truncate text-xs text-slate-500">
                            Scan kembali, cek kondisi fisik &amp; hitung denda
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span
                        v-if="stats.sedangDisewa > 0"
                        class="inline-flex min-w-6 items-center justify-center rounded-full bg-blue-100 px-2 py-0.5 text-xs font-bold text-blue-800 tabular-nums"
                    >
                        {{ stats.sedangDisewa }}
                    </span>
                    <ChevronRight class="size-4 text-slate-400" />
                </div>
            </Link>

            <Link
                :href="stockOpnameIndex()"
                class="flex min-h-[64px] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 shadow-2xs transition-colors hover:border-blue-300 active:scale-[0.99]"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600"
                    >
                        <ClipboardCheck class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">
                            Stock Opname Gudang
                        </p>
                        <p class="truncate text-xs text-slate-500">
                            Audit massal per gudang (aman offline localStorage)
                        </p>
                    </div>
                </div>
                <ChevronRight class="size-4 shrink-0 text-slate-400" />
            </Link>

            <Link
                :href="laporanIndex()"
                class="flex min-h-[64px] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 shadow-2xs transition-colors hover:border-blue-300 active:scale-[0.99]"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"
                    >
                        <FileText class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">
                            Laporan &amp; Cetak Struk
                        </p>
                        <p class="truncate text-xs text-slate-500">
                            Riwayat transaksi, struk 80mm / A5, &amp; ekspor PDF
                        </p>
                    </div>
                </div>
                <ChevronRight class="size-4 shrink-0 text-slate-400" />
            </Link>
        </section>

        <!-- Warehouse Summary -->
        <section
            class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
        >
            <div class="mb-3 flex items-center gap-2">
                <MapPin class="size-4 text-blue-600" />
                <h2 class="text-sm font-bold text-slate-900">
                    Sebaran Lokasi Gudang
                </h2>
            </div>

            <div class="flex flex-col gap-2">
                <div
                    v-for="gudang in lokasiGudang"
                    :key="gudang.lokasi_gudang"
                    class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm"
                >
                    <span class="font-medium text-slate-800">
                        {{ gudang.lokasi_gudang }}
                    </span>
                    <span
                        class="inline-flex items-center rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-slate-700 tabular-nums shadow-2xs ring-1 ring-slate-200"
                    >
                        {{ gudang.total_unit }} unit
                    </span>
                </div>
                <p
                    v-if="lokasiGudang.length === 0"
                    class="py-2 text-center text-xs text-slate-500"
                >
                    Belum ada unit fisik terdaftar di gudang.
                </p>
            </div>
        </section>
    </div>
</template>
