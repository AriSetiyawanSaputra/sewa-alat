<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ClipboardList,
    PackagePlus,
    Receipt,
    Store,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import {
    create as ajukanSewaCreate,
    index as penyewaanSayaIndex,
} from '@/routes/penyewa/penyewaan';
import { formatRupiah } from '@/utils/format';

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
    stok_tersedia: number;
    kategori: {
        kode_kategori: string;
        nama_kategori: string;
        kode_warna: string;
    } | null;
};

defineProps<{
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
</script>

<template>
    <Head title="Dashboard Penyewa" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Halo, {{ user.name }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Jelajahi katalog alat yang tersedia dan pantau status
                    penyewaan Anda secara real-time.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <Link :href="katalogIndex()">
                        <Store class="size-4" />
                        Lihat Katalog
                    </Link>
                </Button>
                <Button as-child size="sm">
                    <Link :href="ajukanSewaCreate()">
                        <PackagePlus class="size-4" />
                        Ajukan Sewa
                    </Link>
                </Button>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Kuota Sewa Aktif</CardDescription>
                    <ClipboardList class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.transaksiAktif }} / {{ stats.kuotaMaksimal }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Maksimal {{ stats.kuotaMaksimal }} transaksi aktif
                        bersamaan
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Total Riwayat Sewa</CardDescription>
                    <ClipboardList class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.totalRiwayat }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Seluruh pengajuan yang pernah dibuat
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Alat Tersedia</CardDescription>
                    <Store class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.katalogTersedia }} Jenis
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Siap disewa dari gudang
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Tagihan Belum Lunas</CardDescription>
                    <Receipt class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ formatRupiah(stats.tagihanBelumLunas) }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Akumulasi biaya sewa & denda aktif
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Preview Katalog Tersedia -->
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between gap-2"
            >
                <div>
                    <CardTitle>Peralatan Siap Sewa</CardTitle>
                    <CardDescription>
                        Contoh peralatan dari katalog yang saat ini memiliki
                        stok tersedia.
                    </CardDescription>
                </div>
                <Button as-child variant="ghost" size="sm">
                    <Link :href="katalogIndex()">
                        Semua Katalog
                        <ArrowRight class="size-4" />
                    </Link>
                </Button>
            </CardHeader>
            <CardContent>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="item in katalogPreview"
                        :key="item.id_barang"
                        class="flex flex-col justify-between gap-3 rounded-xl border p-4"
                    >
                        <div class="space-y-1.5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <Badge
                                    v-if="item.kategori"
                                    variant="secondary"
                                    class="font-mono text-[11px]"
                                    :style="{
                                        borderLeft: `4px solid ${item.kategori.kode_warna}`,
                                    }"
                                >
                                    {{ item.kategori.kode_kategori }}
                                </Badge>
                                <span
                                    class="text-xs font-medium text-emerald-600 dark:text-emerald-400"
                                >
                                    Stok: {{ item.stok_tersedia }}
                                </span>
                            </div>
                            <h3 class="leading-snug font-semibold">
                                {{ item.nama_barang }}
                            </h3>
                            <p
                                v-if="item.merk_model"
                                class="text-xs text-muted-foreground"
                            >
                                {{ item.merk_model }}
                            </p>
                        </div>
                        <div
                            class="flex items-center justify-between border-t pt-2.5 text-sm"
                        >
                            <span class="font-bold">
                                {{ formatRupiah(item.tarif_sewa_harian) }}
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                    >/hari</span
                                >
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <Button as-child variant="outline" size="sm">
                        <Link :href="penyewaanSayaIndex()">
                            Lihat Riwayat & Tagihan Saya
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
