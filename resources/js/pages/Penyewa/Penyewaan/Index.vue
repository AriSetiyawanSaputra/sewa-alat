<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    ClipboardList,
    PackagePlus,
} from '@lucide/vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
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
import { create, index } from '@/routes/penyewa/penyewaan';
import { formatRupiah, formatTanggal } from '@/utils/format';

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

defineProps<{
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
    { value: 'disetujui', label: 'Sedang Disewa' },
    { value: 'dikembalikan', label: 'Dikembalikan' },
    { value: 'ditolak', label: 'Ditolak' },
];

function setStatusFilter(status: string): void {
    router.get(
        index.url(),
        { status: status || undefined },
        { preserveState: true, replace: true },
    );
}

function statusClass(status: PenyewaanRow['status']): string {
    switch (status) {
        case 'menunggu':
            return 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
        case 'disetujui':
            return 'bg-blue-500/15 text-blue-700 dark:text-blue-300';
        case 'dikembalikan':
            return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        case 'ditolak':
            return 'bg-destructive/15 text-destructive';
    }
}
</script>

<template>
    <Head title="Penyewaan Saya" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Riwayat & Status Penyewaan Saya
                </h1>
                <p class="text-sm text-muted-foreground">
                    Pantau status persetujuan, tenggat pengembalian, status
                    pembayaran sewa, dan rincian denda keterlambatan.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Badge variant="secondary">
                    Kuota Aktif: {{ quota.active }} / {{ quota.max }}
                </Badge>
                <Button
                    as-child
                    size="sm"
                    :disabled="quota.active >= quota.max"
                >
                    <Link :href="create()">
                        <PackagePlus class="size-4" />
                        Ajukan Sewa
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Status Tabs -->
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="tab in statusTabs"
                :key="tab.value"
                size="sm"
                :variant="filters.status === tab.value ? 'default' : 'outline'"
                @click="setStatusFilter(tab.value)"
            >
                {{ tab.label }}
            </Button>
        </div>

        <div class="flex flex-col gap-4">
            <Card v-for="trx in penyewaans.data" :key="trx.id_penyewaan">
                <CardHeader class="pb-3">
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold">
                                    {{ trx.kode_transaksi }}
                                </span>
                                <Badge
                                    variant="secondary"
                                    class="capitalize"
                                    :class="statusClass(trx.status)"
                                >
                                    {{ trx.status }}
                                </Badge>
                                <Badge
                                    v-if="trx.status !== 'ditolak'"
                                    :variant="
                                        trx.status_pembayaran === 'lunas'
                                            ? 'secondary'
                                            : 'outline'
                                    "
                                    :class="
                                        trx.status_pembayaran === 'lunas'
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                            : ''
                                    "
                                >
                                    {{
                                        trx.status_pembayaran === 'lunas'
                                            ? 'Sewa Lunas'
                                            : 'Belum Bayar'
                                    }}
                                </Badge>
                            </div>
                            <CardTitle class="text-base">
                                {{ trx.barang?.nama_barang ?? '-' }}
                                <span
                                    class="text-sm font-normal text-muted-foreground"
                                >
                                    ({{ trx.jumlah_sewa }} unit ·
                                    {{ trx.durasi_hari }} hari)
                                </span>
                            </CardTitle>
                            <CardDescription>{{
                                trx.keperluan
                            }}</CardDescription>
                        </div>

                        <div class="text-right">
                            <p class="text-xs text-muted-foreground">
                                Total Biaya Sewa
                            </p>
                            <p class="text-lg font-bold">
                                {{ formatRupiah(trx.total_biaya_sewa) }}
                            </p>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-3 text-sm">
                    <div
                        class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                    >
                        <span class="flex items-center gap-1">
                            <Calendar class="size-3.5" />
                            Sewa:
                            <strong class="text-foreground">{{
                                formatTanggal(trx.tgl_sewa)
                            }}</strong>
                        </span>
                        <span class="flex items-center gap-1">
                            <Calendar class="size-3.5" />
                            Tenggat Kembali:
                            <strong class="text-foreground">{{
                                formatTanggal(trx.tgl_kembali_rencana)
                            }}</strong>
                        </span>
                    </div>

                    <!-- Assigned Units -->
                    <div
                        v-if="trx.units.length > 0"
                        class="flex flex-wrap items-center gap-1.5"
                    >
                        <span class="text-xs text-muted-foreground">
                            Unit fisik:
                        </span>
                        <Badge
                            v-for="u in trx.units"
                            :key="u.id"
                            variant="outline"
                            class="font-mono text-xs"
                        >
                            {{ u.unit?.kode_aset ?? '-' }}
                            <span
                                v-if="u.kondisi_kembali"
                                class="ml-1 font-sans text-[10px] text-muted-foreground"
                            >
                                ({{ u.kondisi_kembali }})
                            </span>
                        </Badge>
                    </div>

                    <!-- Rejection Notice -->
                    <div
                        v-if="trx.status === 'ditolak' && trx.catatan_penolakan"
                        class="flex items-start gap-2 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-xs text-destructive"
                    >
                        <AlertTriangle class="mt-0.5 size-4 shrink-0" />
                        <div>
                            <p class="font-semibold">Alasan Penolakan:</p>
                            <p>{{ trx.catatan_penolakan }}</p>
                        </div>
                    </div>

                    <!-- Return & Fine Breakdown -->
                    <div
                        v-if="trx.pengembalian"
                        class="rounded-lg border bg-muted/30 p-3 text-xs"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <div>
                                Dikembalikan pada
                                <strong>{{
                                    formatTanggal(trx.pengembalian.tgl_kembali)
                                }}</strong>
                                <span
                                    v-if="trx.pengembalian.hari_terlambat > 0"
                                    class="ml-1 text-destructive"
                                >
                                    (Terlambat
                                    {{ trx.pengembalian.hari_terlambat }} hari)
                                </span>
                                <span
                                    v-else
                                    class="ml-1 text-emerald-600 dark:text-emerald-400"
                                >
                                    (Tepat waktu)
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span>
                                    Denda:
                                    <strong>{{
                                        formatRupiah(
                                            trx.pengembalian.total_denda,
                                        )
                                    }}</strong>
                                </span>
                                <Badge
                                    v-if="
                                        trx.pengembalian.status_denda ===
                                        'belum_lunas'
                                    "
                                    variant="destructive"
                                >
                                    Denda Belum Lunas
                                </Badge>
                                <Badge
                                    v-else-if="
                                        trx.pengembalian.status_denda ===
                                        'lunas'
                                    "
                                    variant="secondary"
                                    class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                                >
                                    Denda Lunas
                                </Badge>
                            </div>
                        </div>
                        <p
                            v-if="trx.pengembalian.catatan_pengembalian"
                            class="mt-1 text-muted-foreground"
                        >
                            Catatan petugas:
                            {{ trx.pengembalian.catatan_pengembalian }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="penyewaans.data.length === 0">
                <CardContent
                    class="flex flex-col items-center justify-center gap-2 py-12 text-center"
                >
                    <ClipboardList class="size-10 text-muted-foreground" />
                    <p class="font-medium">Belum ada transaksi penyewaan</p>
                    <p class="text-xs text-muted-foreground">
                        Ajukan penyewaan peralatan melalui katalog alat.
                    </p>
                </CardContent>
            </Card>
        </div>

        <PaginationLinks
            :links="penyewaans.links"
            :from="penyewaans.from"
            :to="penyewaans.to"
            :total="penyewaans.total"
        />
    </div>
</template>
