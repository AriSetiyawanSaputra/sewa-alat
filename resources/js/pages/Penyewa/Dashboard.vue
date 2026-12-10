<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Boxes,
    ClipboardList,
    History,
    PackagePlus,
    Receipt,
    Store,
} from '@lucide/vue';
import { computed } from 'vue';
import BarangCard from '@/components/shared/BarangCard.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import {
    create as ajukanSewaCreate,
    index as penyewaanSayaIndex,
} from '@/routes/penyewa/penyewaan';

type PenyewaStats = {
    transaksiAktif: number;
    kuotaMaksimal: number;
    totalRiwayat: number;
    katalogTersedia: number;
    tagihanBelumLunas: number;
};

type KatalogPreviewItem = {
    id_barang: number;
    nama_barang: string;
    merk_model: string | null;
    tarif_sewa_harian: string;
    denda_per_hari?: string | null;
    stok_tersedia: number;
    deskripsi?: string | null;
    foto?: string | null;
    foto_url?: string | null;
    kategori: {
        kode_kategori: string;
        nama_kategori: string;
        kode_warna: string;
    } | null;
};

const props = defineProps<{
    stats: PenyewaStats;
    katalogPreview: KatalogPreviewItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard Penyewa',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const quotaReached = computed(
    () => props.stats.transaksiAktif >= props.stats.kuotaMaksimal,
);
const quotaPercent = computed(() =>
    Math.min(
        100,
        Math.round(
            (props.stats.transaksiAktif /
                Math.max(1, props.stats.kuotaMaksimal)) *
                100,
        ),
    ),
);
</script>

<template>
    <Head title="Dashboard Penyewa" />

    <div class="flex flex-1 flex-col gap-6">
        <!-- Greeting & Quota Summary Banner -->
        <section
            class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 to-blue-700 p-6 text-white shadow-sm"
        >
            <div
                class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center"
            >
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-2.5 py-0.5 text-xs font-semibold text-white backdrop-blur-xs"
                        >
                            Portal Penyewa
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold tabular-nums"
                            :class="
                                quotaReached
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            "
                        >
                            <span
                                class="size-1.5 rounded-full"
                                :class="
                                    quotaReached
                                        ? 'bg-rose-600'
                                        : 'bg-emerald-600'
                                "
                            />
                            {{
                                quotaReached
                                    ? `Kuota Penuh (${stats.transaksiAktif}/${stats.kuotaMaksimal})`
                                    : `Kuota Aktif: ${stats.transaksiAktif} / ${stats.kuotaMaksimal}`
                            }}
                        </span>
                    </div>
                    <h1
                        class="text-2xl font-bold tracking-tight text-white sm:text-3xl"
                    >
                        Halo, {{ user.name }}
                    </h1>
                    <p class="max-w-2xl text-sm text-blue-100">
                        Temukan peralatan siap pakai dengan stok real-time,
                        hitung estimasi sewa secara transparan, dan pantau
                        status transaksi Anda dari satu tempat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Button
                        as-child
                        variant="outline"
                        class="border-white/30 bg-white/10 text-white hover:bg-white/20 hover:text-white"
                    >
                        <Link :href="katalogIndex()">
                            <Store class="size-4" />
                            Jelajahi Katalog
                        </Link>
                    </Button>
                    <Button
                        v-if="!quotaReached"
                        as-child
                        class="bg-white font-semibold text-blue-700 shadow-sm hover:bg-blue-50"
                    >
                        <Link :href="ajukanSewaCreate()">
                            <PackagePlus class="size-4" />
                            Ajukan Sewa
                        </Link>
                    </Button>
                    <Button
                        v-else
                        disabled
                        class="cursor-not-allowed border border-rose-200 bg-rose-50 text-rose-700 opacity-95"
                    >
                        <PackagePlus class="size-4" />
                        Kuota Penuh ({{ stats.transaksiAktif }}/{{
                            stats.kuotaMaksimal
                        }})
                    </Button>
                </div>
            </div>
        </section>

        <!-- 4-Column KPI Summary Cards -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-shadow hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Kuota Sewa Aktif
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                        >
                            {{ stats.transaksiAktif }}
                            <span class="text-base font-normal text-slate-400">
                                / {{ stats.kuotaMaksimal }}
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg"
                        :class="
                            quotaReached
                                ? 'bg-rose-50 text-rose-600'
                                : 'bg-blue-50 text-blue-600'
                        "
                    >
                        <ClipboardList class="size-5" />
                    </div>
                </div>
                <div class="mt-3">
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100"
                    >
                        <div
                            class="h-full rounded-full transition-all"
                            :class="
                                quotaReached ? 'bg-rose-600' : 'bg-blue-600'
                            "
                            :style="{ width: `${quotaPercent}%` }"
                        />
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500">
                        Maksimal {{ stats.kuotaMaksimal }} transaksi aktif
                        bersamaan
                    </p>
                </div>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-shadow hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Total Riwayat Sewa
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                        >
                            {{ stats.totalRiwayat }}
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700"
                    >
                        <History class="size-5" />
                    </div>
                </div>
                <p
                    class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    Seluruh pengajuan yang pernah Anda buat
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-shadow hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Alat Siap Sewa
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                        >
                            {{ stats.katalogTersedia }}
                            <span class="text-sm font-medium text-slate-400">
                                jenis
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                    >
                        <Store class="size-5" />
                    </div>
                </div>
                <p
                    class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    Stok tersedia di gudang saat ini
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-shadow hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Tagihan Belum Lunas
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight"
                            :class="
                                stats.tagihanBelumLunas > 0
                                    ? 'text-amber-700'
                                    : 'text-slate-900'
                            "
                        >
                            <CurrencyText :amount="stats.tagihanBelumLunas" />
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg"
                        :class="
                            stats.tagihanBelumLunas > 0
                                ? 'bg-amber-50 text-amber-600'
                                : 'bg-blue-50 text-blue-600'
                        "
                    >
                        <Receipt class="size-5" />
                    </div>
                </div>
                <p
                    class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    Akumulasi biaya sewa &amp; denda aktif
                </p>
            </div>
        </section>

        <!-- Preview Katalog Tersedia -->
        <section class="space-y-4">
            <div
                class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
            >
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900">
                        Peralatan Siap Sewa
                    </h2>
                    <p class="text-xs text-slate-500">
                        Pilihan peralatan yang saat ini memiliki unit fisik
                        tersedia di gudang.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        <Link :href="penyewaanSayaIndex()">
                            Riwayat &amp; Tagihan
                        </Link>
                    </Button>
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="text-blue-600 hover:bg-blue-50 hover:text-blue-700"
                    >
                        <Link :href="katalogIndex()">
                            Semua Katalog
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                </div>
            </div>

            <div
                v-if="katalogPreview.length > 0"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4"
            >
                <BarangCard
                    v-for="(item, idx) in katalogPreview"
                    :key="item.id_barang"
                    :nama-barang="item.nama_barang"
                    :merk-model="item.merk_model"
                    :deskripsi="item.deskripsi"
                    :foto-url="item.foto_url"
                    :tarif-sewa-harian="item.tarif_sewa_harian"
                    :denda-per-hari="item.denda_per_hari"
                    :stok-tersedia="item.stok_tersedia"
                    :kategori="item.kategori"
                    :stagger-index="idx"
                >
                    <template #actions>
                        <Button
                            v-if="item.stok_tersedia > 0 && !quotaReached"
                            as-child
                            class="min-h-[42px] w-full rounded-xl bg-blue-600 font-semibold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                        >
                            <Link
                                :href="
                                    ajukanSewaCreate({
                                        query: {
                                            id_barang: item.id_barang,
                                        },
                                    })
                                "
                            >
                                <PackagePlus class="size-4" />
                                Ajukan Sewa
                            </Link>
                        </Button>
                        <Button
                            v-else
                            disabled
                            class="min-h-[42px] w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 text-slate-400"
                        >
                            {{
                                item.stok_tersedia === 0
                                    ? 'Stok Habis'
                                    : 'Kuota Aktif Penuh'
                            }}
                        </Button>
                    </template>
                </BarangCard>
            </div>

            <div
                v-else
                class="flex flex-col items-center justify-center rounded-xl border border-slate-200/80 bg-white px-6 py-12 text-center shadow-sm"
            >
                <Boxes class="mb-2 size-10 text-slate-300" />
                <p class="font-semibold text-slate-900">
                    Belum ada alat tersedia saat ini
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Silakan periksa kembali katalog lengkap secara berkala.
                </p>
            </div>
        </section>
    </div>
</template>
