<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertCircle, PackagePlus, Search, Store } from '@lucide/vue';
import { ref } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import { create as ajukanSewaCreate } from '@/routes/penyewa/penyewaan';
import { formatRupiah } from '@/utils/format';

type KategoriOption = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
};

type KatalogBarang = {
    id_barang: number;
    nama_barang: string;
    merk_model: string | null;
    tipe_pelabelan: string;
    tarif_sewa_harian: string;
    denda_per_hari: string;
    stok_tersedia: number;
    deskripsi: string | null;
    kategori: KategoriOption | null;
};

type PaginatedBarangs = {
    data: KatalogBarang[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    barangs: PaginatedBarangs;
    kategoris: KategoriOption[];
    quota: {
        active: number;
        max: number;
    };
    filters: {
        search: string;
        id_kategori: string;
        only_available: boolean;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Katalog Alat', href: katalogIndex() },
        ],
    },
});

const search = ref(props.filters.search);
const kategoriFilter = ref(props.filters.id_kategori);
const onlyAvailable = ref(props.filters.only_available);

function applyFilters(): void {
    router.get(
        katalogIndex.url(),
        {
            search: search.value || undefined,
            id_kategori: kategoriFilter.value || undefined,
            only_available: onlyAvailable.value ? '1' : '0',
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    kategoriFilter.value = '';
    onlyAvailable.value = true;
    applyFilters();
}
</script>

<template>
    <Head title="Katalog Peralatan" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Katalog Peralatan SewaAlat
                </h1>
                <p class="text-sm text-muted-foreground">
                    Cek ketersediaan stok secara real-time, tarif sewa harian,
                    dan ajukan penyewaan langsung.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Badge
                    :variant="
                        quota.active >= quota.max ? 'destructive' : 'secondary'
                    "
                    class="px-3 py-1 text-xs"
                >
                    Kuota Aktif: {{ quota.active }} / {{ quota.max }}
                </Badge>
                <Button
                    as-child
                    size="sm"
                    :disabled="quota.active >= quota.max"
                >
                    <Link :href="ajukanSewaCreate()">
                        <PackagePlus class="size-4" />
                        Ajukan Sewa
                    </Link>
                </Button>
            </div>
        </div>

        <div
            v-if="quota.active >= quota.max"
            class="flex items-start gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 p-3.5 text-sm text-amber-800 dark:text-amber-300"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0" />
            <span>
                Anda telah mencapai batas maksimal
                <strong>{{ quota.max }} transaksi aktif</strong>. Selesaikan
                pengembalian terlebih dahulu untuk mengajukan penyewaan baru.
            </span>
        </div>

        <!-- Filter Bar -->
        <Card>
            <CardContent class="p-4">
                <form
                    @submit.prevent="applyFilters"
                    class="grid gap-3 md:grid-cols-12"
                >
                    <div class="relative md:col-span-5">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari nama alat, merk, atau spesifikasi..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="kategoriFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:col-span-3 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Semua Kategori</option>
                        <option
                            v-for="kat in kategoris"
                            :key="kat.id_kategori"
                            :value="String(kat.id_kategori)"
                        >
                            {{ kat.kode_kategori }} — {{ kat.nama_kategori }}
                        </option>
                    </select>
                    <label
                        class="flex items-center gap-2 text-xs md:col-span-2"
                    >
                        <input
                            v-model="onlyAvailable"
                            type="checkbox"
                            class="size-4 rounded border-input accent-primary"
                            @change="applyFilters"
                        />
                        <span>Hanya yang tersedia</span>
                    </label>
                    <div class="flex gap-2 md:col-span-2">
                        <Button type="submit" variant="secondary" class="flex-1"
                            >Cari</Button
                        >
                        <Button
                            v-if="search || kategoriFilter || !onlyAvailable"
                            type="button"
                            variant="ghost"
                            @click="resetFilters"
                            >Reset</Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Product Grid -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card
                v-for="item in barangs.data"
                :key="item.id_barang"
                class="flex flex-col justify-between"
            >
                <CardHeader class="pb-3">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <Badge
                            v-if="item.kategori"
                            variant="secondary"
                            class="font-mono text-xs"
                            :style="{
                                borderLeft: `4px solid ${item.kategori.kode_warna}`,
                            }"
                        >
                            {{ item.kategori.kode_kategori }} ·
                            {{ item.kategori.nama_kategori }}
                        </Badge>
                        <Badge
                            :variant="
                                item.stok_tersedia > 0
                                    ? 'secondary'
                                    : 'destructive'
                            "
                            :class="
                                item.stok_tersedia > 0
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                    : ''
                            "
                        >
                            {{
                                item.stok_tersedia > 0
                                    ? `Tersedia: ${item.stok_tersedia}`
                                    : 'Stok Habis'
                            }}
                        </Badge>
                    </div>
                    <CardTitle class="text-base leading-snug">
                        {{ item.nama_barang }}
                    </CardTitle>
                    <CardDescription v-if="item.merk_model">
                        {{ item.merk_model }}
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-3 pb-3">
                    <p
                        v-if="item.deskripsi"
                        class="line-clamp-2 text-xs text-muted-foreground"
                    >
                        {{ item.deskripsi }}
                    </p>
                    <div class="rounded-lg border bg-muted/30 p-3 text-sm">
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-muted-foreground">
                                Tarif Sewa
                            </span>
                            <span class="text-base font-bold">
                                {{
                                    Number(item.tarif_sewa_harian) === 0
                                        ? 'Gratis (Internal)'
                                        : `${formatRupiah(item.tarif_sewa_harian)} / hari`
                                }}
                            </span>
                        </div>
                        <div
                            class="mt-1 flex items-baseline justify-between text-xs text-muted-foreground"
                        >
                            <span>Denda keterlambatan</span>
                            <span>
                                {{ formatRupiah(item.denda_per_hari) }} / hari /
                                unit
                            </span>
                        </div>
                    </div>
                </CardContent>

                <CardFooter>
                    <Button
                        v-if="
                            item.stok_tersedia > 0 && quota.active < quota.max
                        "
                        as-child
                        class="w-full"
                        size="sm"
                    >
                        <Link
                            :href="
                                ajukanSewaCreate({
                                    query: { id_barang: item.id_barang },
                                })
                            "
                        >
                            <PackagePlus class="size-4" />
                            Ajukan Sewa Alat Ini
                        </Link>
                    </Button>
                    <Button
                        v-else
                        class="w-full"
                        size="sm"
                        variant="secondary"
                        disabled
                    >
                        {{
                            item.stok_tersedia === 0
                                ? 'Stok Sedang Kosong'
                                : 'Kuota Aktif Penuh (3/3)'
                        }}
                    </Button>
                </CardFooter>
            </Card>
        </div>

        <Card v-if="barangs.data.length === 0">
            <CardContent
                class="flex flex-col items-center justify-center gap-2 py-12 text-center"
            >
                <Store class="size-10 text-muted-foreground" />
                <p class="font-medium">Tidak ada peralatan yang cocok</p>
                <p class="text-xs text-muted-foreground">
                    Coba ubah kata kunci pencarian atau pilih kategori lain.
                </p>
            </CardContent>
        </Card>

        <PaginationLinks
            :links="barangs.links"
            :from="barangs.from"
            :to="barangs.to"
            :total="barangs.total"
        />
    </div>
</template>
