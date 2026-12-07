<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Calendar,
    ChevronRight,
    ClipboardList,
    Search,
    User as UserIcon,
} from '@lucide/vue';
import { ref } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/petugas/antrean';
import { formatRupiah, formatTanggal } from '@/utils/format';

type AntreanRow = {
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
    } | null;
    barang: {
        nama_barang: string;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
};

type PaginatedAntrean = {
    data: AntreanRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    penyewaans: PaginatedAntrean;
    counts: {
        menunggu: number;
        disetujui: number;
    };
    filters: {
        tab: string;
        search: string;
    };
}>();

defineOptions({
    layout: {
        title: 'Antrean Penyewaan',
    },
});

const search = ref(props.filters.search);

function navigate(tab: string): void {
    router.get(
        index.url(),
        {
            tab,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Antrean Penyewaan" />

    <div class="flex flex-col gap-4">
        <!-- Segmented Mobile Tabs -->
        <div class="grid grid-cols-3 gap-1.5 rounded-xl border bg-card p-1">
            <Button
                size="sm"
                :variant="filters.tab === 'menunggu' ? 'default' : 'ghost'"
                class="h-9 text-xs"
                @click="navigate('menunggu')"
            >
                Menunggu ({{ counts.menunggu }})
            </Button>
            <Button
                size="sm"
                :variant="filters.tab === 'disetujui' ? 'default' : 'ghost'"
                class="h-9 text-xs"
                @click="navigate('disetujui')"
            >
                Disewa ({{ counts.disetujui }})
            </Button>
            <Button
                size="sm"
                :variant="filters.tab === 'riwayat' ? 'default' : 'ghost'"
                class="h-9 text-xs"
                @click="navigate('riwayat')"
            >
                Riwayat
            </Button>
        </div>

        <!-- Search -->
        <form @submit.prevent="navigate(filters.tab)" class="flex gap-2">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Cari kode transaksi, penyewa, atau alat..."
                    class="pl-9"
                />
            </div>
            <Button type="submit" variant="secondary" size="sm">Cari</Button>
        </form>

        <!-- Touch-Friendly Cards -->
        <div class="flex flex-col gap-3">
            <Link
                v-for="item in penyewaans.data"
                :key="item.id_penyewaan"
                :href="show(item.id_penyewaan)"
                class="block"
            >
                <Card
                    class="transition-colors hover:border-primary/40 hover:bg-accent/30"
                >
                    <CardContent class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <span class="font-mono text-xs font-bold">
                                        {{ item.kode_transaksi }}
                                    </span>
                                    <Badge
                                        variant="secondary"
                                        class="text-[10px] capitalize"
                                    >
                                        {{ item.status }}
                                    </Badge>
                                    <Badge
                                        v-if="item.status !== 'ditolak'"
                                        :variant="
                                            item.status_pembayaran === 'lunas'
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                        class="text-[10px]"
                                    >
                                        {{
                                            item.status_pembayaran === 'lunas'
                                                ? 'Lunas'
                                                : 'Belum Bayar'
                                        }}
                                    </Badge>
                                </div>
                                <p class="truncate text-sm font-semibold">
                                    {{ item.barang?.nama_barang ?? '-' }}
                                    <span
                                        class="font-normal text-muted-foreground"
                                    >
                                        × {{ item.jumlah_sewa }}
                                    </span>
                                </p>
                                <div
                                    class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                                >
                                    <span class="flex items-center gap-1">
                                        <UserIcon class="size-3.5" />
                                        {{ item.penyewa?.name ?? '-' }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <Calendar class="size-3.5" />
                                        {{ formatTanggal(item.tgl_sewa) }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="text-sm font-bold">
                                    {{ formatRupiah(item.total_biaya_sewa) }}
                                </span>
                                <ChevronRight
                                    class="size-4 text-muted-foreground"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </Link>

            <Card v-if="penyewaans.data.length === 0">
                <CardContent
                    class="flex flex-col items-center gap-2 py-10 text-center"
                >
                    <ClipboardList class="size-9 text-muted-foreground" />
                    <p class="text-sm font-medium">Antrean kosong</p>
                    <p class="text-xs text-muted-foreground">
                        Tidak ada transaksi penyewaan pada tab ini.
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
