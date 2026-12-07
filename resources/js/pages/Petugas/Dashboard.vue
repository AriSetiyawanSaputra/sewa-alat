<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ClipboardCheck,
    ClipboardList,
    MapPin,
    PackageCheck,
    QrCode,
    Wrench,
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
import { index as antreanIndex } from '@/routes/petugas/antrean';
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
        <!-- Primary Mobile CTA Banner -->
        <Card class="border-primary/20 bg-primary text-primary-foreground">
            <CardContent class="flex items-center justify-between gap-4 p-4">
                <div class="space-y-1">
                    <p class="text-xs font-medium opacity-90">
                        Operasional Lapangan
                    </p>
                    <h1 class="text-lg leading-tight font-bold">
                        Pindai QR Unit Instan
                    </h1>
                    <p class="text-xs opacity-85">
                        Cek status unit, serah terima, atau pengembalian alat
                        langsung dari kamera HP.
                    </p>
                </div>
                <Button
                    as-child
                    variant="secondary"
                    size="lg"
                    class="shrink-0 font-semibold"
                >
                    <Link :href="scannerIndex()">
                        <QrCode class="size-5" />
                        Scan
                    </Link>
                </Button>
            </CardContent>
        </Card>

        <!-- Compact 2x2 Operational KPIs -->
        <div class="grid grid-cols-2 gap-3">
            <Card>
                <CardHeader class="p-4 pb-1">
                    <CardDescription class="text-xs">
                        Antrean Menunggu
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4 pt-0">
                    <div class="text-2xl font-bold">
                        {{ stats.antreanMenunggu }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Perlu verifikasi
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="p-4 pb-1">
                    <CardDescription class="text-xs">
                        Sedang Disewa
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4 pt-0">
                    <div class="text-2xl font-bold">
                        {{ stats.sedangDisewa }}
                    </div>
                    <p class="text-xs text-muted-foreground">Transaksi aktif</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="p-4 pb-1">
                    <CardDescription class="text-xs">
                        Unit Tersedia
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4 pt-0">
                    <div
                        class="text-2xl font-bold text-emerald-600 dark:text-emerald-400"
                    >
                        {{ stats.unitTersedia }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ stats.unitDipinjam }} dipinjam
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="p-4 pb-1">
                    <CardDescription class="text-xs">
                        Unit Rusak / Opname
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4 pt-0">
                    <div class="flex items-center gap-1.5 text-2xl font-bold">
                        <Wrench class="size-4 text-amber-500" />
                        <span>{{ stats.unitRusak }}</span>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ stats.opnameBerjalan }} sesi opname aktif
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Touch-Friendly Action Tiles -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <Link
                :href="antreanIndex()"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 shadow-xs transition-colors hover:bg-accent"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400"
                >
                    <ClipboardList class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold">Antrean & Serah Terima</p>
                    <p class="text-xs text-muted-foreground">
                        Verifikasi & scan keluar
                    </p>
                </div>
            </Link>

            <Link
                :href="pengembalianIndex()"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 shadow-xs transition-colors hover:bg-accent"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                >
                    <PackageCheck class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold">Pengembalian Alat</p>
                    <p class="text-xs text-muted-foreground">
                        Cek kondisi & hitung denda
                    </p>
                </div>
            </Link>

            <Link
                :href="stockOpnameIndex()"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 shadow-xs transition-colors hover:bg-accent"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400"
                >
                    <ClipboardCheck class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold">Stock Opname</p>
                    <p class="text-xs text-muted-foreground">
                        Audit fisik per gudang
                    </p>
                </div>
            </Link>
        </div>

        <!-- Warehouse Summary -->
        <Card>
            <CardHeader class="p-4 pb-2">
                <CardTitle class="flex items-center gap-2 text-base">
                    <MapPin class="size-4 text-muted-foreground" />
                    Sebaran Lokasi Gudang
                </CardTitle>
            </CardHeader>
            <CardContent class="flex flex-col gap-2 p-4 pt-1">
                <div
                    v-for="gudang in lokasiGudang"
                    :key="gudang.lokasi_gudang"
                    class="flex items-center justify-between rounded-lg border px-3 py-2 text-sm"
                >
                    <span class="font-medium">{{ gudang.lokasi_gudang }}</span>
                    <Badge variant="secondary">
                        {{ gudang.total_unit }} unit
                    </Badge>
                </div>
                <p
                    v-if="lokasiGudang.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    Belum ada unit fisik terdaftar di gudang.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
