<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    CheckCircle2,
    ChevronRight,
    PackageCheck,
    Search,
    User as UserIcon,
} from '@lucide/vue';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { index, lunasDenda, show } from '@/routes/petugas/pengembalian';
import { formatRupiah, formatTanggal } from '@/utils/format';

type ActiveRental = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_kembali_rencana: string;
    penyewa: {
        name: string;
        no_hp: string | null;
    } | null;
    barang: {
        nama_barang: string;
    } | null;
    units: {
        id: number;
        unit: {
            kode_aset: string;
        } | null;
    }[];
};

type RecentReturn = {
    id_pengembalian: number;
    tgl_kembali: string;
    hari_terlambat: number;
    total_denda: string;
    status_denda: 'tidak_ada' | 'belum_lunas' | 'lunas';
    penyewaan: {
        kode_transaksi: string;
        penyewa: { name: string } | null;
        barang: { nama_barang: string } | null;
    } | null;
};

const props = defineProps<{
    activeRentals: ActiveRental[];
    recentReturns: RecentReturn[];
    today: string;
    filters: {
        search: string;
    };
}>();

defineOptions({
    layout: {
        title: 'Pengembalian Alat',
    },
});

const search = ref(props.filters.search);

function applySearch(): void {
    router.get(
        index.url(),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function isOverdue(tglRencana: string): boolean {
    return tglRencana.slice(0, 10) < props.today;
}

function markPaid(idPengembalian: number): void {
    router.patch(lunasDenda.url(idPengembalian), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Pengembalian Alat" />

    <div class="flex flex-col gap-4">
        <form @submit.prevent="applySearch" class="flex gap-2">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Cari kode transaksi, kode aset, penyewa..."
                    class="pl-9"
                />
            </div>
            <Button type="submit" variant="secondary" size="sm">Cari</Button>
        </form>

        <!-- Active Rentals Awaiting Return -->
        <div class="space-y-2.5">
            <h2
                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
                Sedang Disewa ({{ activeRentals.length }})
            </h2>

            <Link
                v-for="rental in activeRentals"
                :key="rental.id_penyewaan"
                :href="show(rental.id_penyewaan)"
                class="block"
            >
                <Card
                    class="transition-colors hover:border-primary/40 hover:bg-accent/30"
                >
                    <CardContent class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1.5">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <span class="font-mono text-xs font-bold">
                                        {{ rental.kode_transaksi }}
                                    </span>
                                    <Badge
                                        v-if="
                                            isOverdue(
                                                rental.tgl_kembali_rencana,
                                            )
                                        "
                                        variant="destructive"
                                        class="text-[10px]"
                                    >
                                        <AlertTriangle class="size-3" />
                                        Terlambat
                                    </Badge>
                                </div>
                                <p class="truncate text-sm font-semibold">
                                    {{ rental.barang?.nama_barang ?? '-' }} ×
                                    {{ rental.jumlah_sewa }}
                                </p>
                                <div
                                    class="flex flex-wrap gap-3 text-xs text-muted-foreground"
                                >
                                    <span class="flex items-center gap-1">
                                        <UserIcon class="size-3.5" />
                                        {{ rental.penyewa?.name ?? '-' }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <Calendar class="size-3.5" />
                                        Tenggat:
                                        {{
                                            formatTanggal(
                                                rental.tgl_kembali_rencana,
                                            )
                                        }}
                                    </span>
                                </div>
                                <div
                                    v-if="rental.units.length > 0"
                                    class="flex flex-wrap gap-1 pt-0.5"
                                >
                                    <Badge
                                        v-for="u in rental.units"
                                        :key="u.id"
                                        variant="outline"
                                        class="font-mono text-[10px]"
                                    >
                                        {{ u.unit?.kode_aset ?? '-' }}
                                    </Badge>
                                </div>
                            </div>
                            <ChevronRight
                                class="mt-1 size-4 shrink-0 text-muted-foreground"
                            />
                        </div>
                    </CardContent>
                </Card>
            </Link>

            <Card v-if="activeRentals.length === 0">
                <CardContent
                    class="flex flex-col items-center gap-2 py-8 text-center"
                >
                    <PackageCheck class="size-8 text-muted-foreground" />
                    <p class="text-sm font-medium">
                        Tidak ada alat yang sedang disewa
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Recent Returns & Unpaid Fines -->
        <Card v-if="recentReturns.length > 0">
            <CardHeader class="p-4 pb-2">
                <CardTitle class="text-sm">
                    Riwayat Pengembalian Terbaru
                </CardTitle>
            </CardHeader>
            <CardContent class="divide-y p-4 pt-0">
                <div
                    v-for="ret in recentReturns"
                    :key="ret.id_pengembalian"
                    class="flex items-center justify-between gap-2 py-3 text-xs"
                >
                    <div class="min-w-0 space-y-0.5">
                        <p class="font-mono font-bold">
                            {{ ret.penyewaan?.kode_transaksi ?? '-' }}
                        </p>
                        <p class="truncate text-muted-foreground">
                            {{ ret.penyewaan?.penyewa?.name ?? '-' }} ·
                            {{ ret.penyewaan?.barang?.nama_barang ?? '-' }}
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Kembali: {{ formatTanggal(ret.tgl_kembali) }} ·
                            Denda:
                            <strong>{{ formatRupiah(ret.total_denda) }}</strong>
                        </p>
                    </div>
                    <div class="shrink-0">
                        <Button
                            v-if="ret.status_denda === 'belum_lunas'"
                            size="sm"
                            variant="destructive"
                            class="h-8 text-xs"
                            @click="markPaid(ret.id_pengembalian)"
                        >
                            Lunasi Denda
                        </Button>
                        <Badge
                            v-else-if="ret.status_denda === 'lunas'"
                            variant="secondary"
                            class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                        >
                            <CheckCircle2 class="size-3" />
                            Lunas
                        </Badge>
                        <Badge v-else variant="outline">Tepat Waktu</Badge>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
