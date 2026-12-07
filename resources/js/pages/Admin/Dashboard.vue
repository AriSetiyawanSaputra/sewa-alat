<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    Boxes,
    Clock,
    FileBarChart2,
    QrCode,
    Tags,
    Users,
    Wallet,
} from '@lucide/vue';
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
import { index as barangIndex } from '@/routes/admin/barang';
import { index as cetakStikerIndex } from '@/routes/admin/cetak-stiker';
import { index as kategoriIndex } from '@/routes/admin/kategori';
import { index as laporanIndex } from '@/routes/admin/laporan';
import { index as logAktivitasIndex } from '@/routes/admin/log-aktivitas';
import { index as unitBarangIndex } from '@/routes/admin/unit-barang';
import { index as usersIndex } from '@/routes/admin/users';
import { formatRupiah } from '@/utils/format';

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

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Ringkasan Operasional SewaAlat
                </h1>
                <p class="text-sm text-muted-foreground">
                    Pantau status inventaris fisik, kategori aset, transaksi
                    aktif, dan pendapatan sewa.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <Link :href="cetakStikerIndex()">
                        <QrCode class="size-4" />
                        Cetak Stiker QR
                    </Link>
                </Button>
                <Button as-child size="sm">
                    <Link :href="unitBarangIndex()">
                        <Boxes class="size-4" />
                        Kelola Unit Fisik
                    </Link>
                </Button>
            </div>
        </div>

        <!-- KPI Grid -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Pendapatan Sewa Lunas</CardDescription>
                    <Wallet class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ formatRupiah(stats.pendapatanLunas) }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Denda belum lunas:
                        {{ formatRupiah(stats.dendaBelumLunas) }}
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Total Unit Fisik</CardDescription>
                    <Boxes class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.totalUnit }}</div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ stats.unitTersedia }} tersedia ·
                        {{ stats.unitDipinjam }} dipinjam ·
                        {{ stats.unitRusak }} rusak
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Transaksi Aktif</CardDescription>
                    <Clock class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.penyewaanAktif }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ stats.penyewaanMenunggu }} menunggu verifikasi
                        petugas
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardDescription>Katalog & Pengguna</CardDescription>
                    <Users class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.totalBarang }} Alat
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ stats.totalKategori }} kategori ·
                        {{ stats.totalUsers }} pengguna terdaftar
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Kategori Strip Overview -->
            <Card class="lg:col-span-2">
                <CardHeader
                    class="flex flex-row items-center justify-between gap-2"
                >
                    <div>
                        <CardTitle>Kategori & Identitas Warna Aset</CardTitle>
                        <CardDescription>
                            Prefiks kode, nomor urut monotonik, dan warna strip
                            stiker QR.
                        </CardDescription>
                    </div>
                    <Button as-child variant="ghost" size="sm">
                        <Link :href="kategoriIndex()">
                            Kelola
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div
                            v-for="item in kategoriSummary"
                            :key="item.id_kategori"
                            class="flex items-center justify-between rounded-lg border p-3"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="h-9 w-2 shrink-0 rounded-full"
                                    :style="{
                                        backgroundColor: item.kode_warna,
                                    }"
                                />
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-mono text-sm font-bold"
                                        >
                                            {{ item.kode_kategori }}
                                        </span>
                                        <span class="text-sm font-medium">
                                            {{ item.nama_kategori }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.barang_count }} barang · Seq #{{
                                            item.last_sequence
                                        }}
                                    </p>
                                </div>
                            </div>
                            <Badge variant="outline" class="font-mono text-xs">
                                {{ item.kode_warna }}
                            </Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Quick Links -->
            <Card>
                <CardHeader>
                    <CardTitle>Akses Cepat Admin</CardTitle>
                    <CardDescription>
                        Navigasi langsung ke modul manajemen utama.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex flex-col gap-2">
                    <Button as-child variant="outline" class="justify-between">
                        <Link :href="usersIndex()">
                            <span class="flex items-center gap-2">
                                <Users class="size-4" />
                                Manajemen Pengguna
                            </span>
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button as-child variant="outline" class="justify-between">
                        <Link :href="barangIndex()">
                            <span class="flex items-center gap-2">
                                <Tags class="size-4" />
                                Katalog Barang & Tarif
                            </span>
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button as-child variant="outline" class="justify-between">
                        <Link :href="laporanIndex()">
                            <span class="flex items-center gap-2">
                                <FileBarChart2 class="size-4" />
                                Laporan PDF
                            </span>
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button as-child variant="outline" class="justify-between">
                        <Link :href="logAktivitasIndex()">
                            <span class="flex items-center gap-2">
                                <Activity class="size-4" />
                                Audit Trail
                            </span>
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>

                    <div
                        v-if="stats.unitRusak > 0 || stats.unitHilang > 0"
                        class="mt-2 flex items-start gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-700 dark:text-amber-300"
                    >
                        <AlertTriangle class="mt-0.5 size-4 shrink-0" />
                        <span>
                            Terdapat {{ stats.unitRusak }} unit rusak dan
                            {{ stats.unitHilang }} unit hilang yang tidak masuk
                            stok tersedia.
                        </span>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
