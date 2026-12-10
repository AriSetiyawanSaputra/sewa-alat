<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertCircle, PackagePlus, Search, Store, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import BarangCard from '@/components/shared/BarangCard.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import { create as ajukanSewaCreate } from '@/routes/penyewa/penyewaan';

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
    foto: string | null;
    foto_url: string | null;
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
const quotaReached = computed(() => props.quota.active >= props.quota.max);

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

function selectKategori(id: string): void {
    kategoriFilter.value = id;
    applyFilters();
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

    <div class="flex flex-1 flex-col gap-6">
        <!-- Header Banner -->
        <div
            class="animate-fade-up flex flex-col justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center"
        >
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-slate-900"
                    >
                        Katalog Peralatan
                    </h1>
                    <StatusBadge
                        :status="quotaReached ? 'terlambat' : 'tersedia'"
                        :label="`Kuota: ${quota.active} / ${quota.max} Aktif`"
                    />
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Cek stok fisik real-time, tarif sewa harian, dan pilih alat
                    untuk langsung mengajukan penyewaan.
                </p>
            </div>
            <Button
                v-if="!quotaReached"
                as-child
                class="bg-blue-600 text-white hover:bg-blue-700"
            >
                <Link :href="ajukanSewaCreate()">
                    <PackagePlus class="size-4" />
                    Ajukan Sewa
                </Link>
            </Button>
            <Button
                v-else
                disabled
                class="cursor-not-allowed bg-slate-100 text-slate-400"
            >
                <PackagePlus class="size-4" />
                Kuota Penuh ({{ quota.active }}/{{ quota.max }})
            </Button>
        </div>

        <!-- Quota Full Alert -->
        <div
            v-if="quotaReached"
            class="animate-fade-in flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-900"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-amber-600" />
            <span>
                Anda telah mencapai batas maksimal
                <strong>{{ quota.max }} transaksi aktif</strong>. Selesaikan
                pengembalian alat terlebih dahulu sebelum mengajukan penyewaan
                baru.
            </span>
        </div>

        <!-- Search Toolbar & Horizontal Category Chips -->
        <div
            class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form
                @submit.prevent="applyFilters"
                class="flex flex-col gap-3 md:flex-row md:items-center"
            >
                <div class="relative flex-1">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3.5 size-4 text-slate-400"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari nama alat, merk, atau spesifikasi..."
                        class="h-10 border-slate-200 bg-slate-50/70 pl-10 focus-visible:bg-white"
                    />
                </div>

                <label
                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-medium text-slate-700 select-none"
                >
                    <input
                        v-model="onlyAvailable"
                        type="checkbox"
                        class="size-4 rounded border-slate-300 accent-blue-600"
                        @change="applyFilters"
                    />
                    <span>Hanya yang tersedia</span>
                </label>

                <div class="flex items-center gap-2">
                    <Button
                        type="submit"
                        class="h-10 bg-blue-600 px-5 text-white hover:bg-blue-700"
                    >
                        Cari
                    </Button>
                    <Button
                        v-if="search || kategoriFilter || !onlyAvailable"
                        type="button"
                        variant="ghost"
                        class="h-10 text-slate-500 hover:text-slate-900"
                        @click="resetFilters"
                    >
                        <X class="size-4" />
                        Reset
                    </Button>
                </div>
            </form>

            <!-- Horizontal Category Filter Chips -->
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all duration-150 active:scale-[0.98]"
                    :class="
                        kategoriFilter === ''
                            ? 'border-blue-600 bg-blue-600 text-white shadow-2xs'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                    "
                    @click="selectKategori('')"
                >
                    Semua Kategori
                </button>
                <button
                    v-for="kat in kategoris"
                    :key="kat.id_kategori"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all duration-150 active:scale-[0.98]"
                    :class="
                        kategoriFilter === String(kat.id_kategori)
                            ? 'border-blue-600 bg-blue-600 text-white shadow-2xs'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                    "
                    @click="selectKategori(String(kat.id_kategori))"
                >
                    <span
                        class="size-2.5 shrink-0 rounded-full ring-1"
                        :class="
                            kategoriFilter === String(kat.id_kategori)
                                ? 'ring-white/60'
                                : 'ring-black/10'
                        "
                        :style="{ backgroundColor: kat.kode_warna }"
                    />
                    <span class="font-mono">{{ kat.kode_kategori }}</span>
                    <span class="font-normal opacity-90">{{
                        kat.nama_kategori
                    }}</span>
                </button>
            </div>
        </div>

        <!-- Product Card Grid (1 / 2 / 3 / 4 Columns) -->
        <div
            v-if="barangs.data.length > 0"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4"
        >
            <BarangCard
                v-for="(item, idx) in barangs.data"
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
                        class="min-h-[42px] w-full rounded-xl bg-blue-600 font-semibold text-white hover:bg-blue-700"
                    >
                        <Link
                            :href="
                                ajukanSewaCreate({
                                    query: { id_barang: item.id_barang },
                                })
                            "
                        >
                            <PackagePlus class="size-4" />
                            Ajukan Sewa
                        </Link>
                    </Button>
                    <Button
                        v-else
                        class="min-h-[42px] w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 text-slate-400 hover:bg-slate-100"
                        disabled
                    >
                        {{
                            item.stok_tersedia === 0
                                ? 'Stok Habis'
                                : `Kuota Penuh (${quota.active}/${quota.max})`
                        }}
                    </Button>
                </template>
            </BarangCard>
        </div>

        <!-- Empty State -->
        <div
            v-else
            class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-2xs"
        >
            <div
                class="mb-3 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"
            >
                <Store class="size-6" />
            </div>
            <p class="text-base font-semibold text-slate-900">
                Tidak ada peralatan yang cocok
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Coba ubah kata kunci pencarian, pilih kategori lain, atau
                tampilkan juga alat yang sedang kosong.
            </p>
            <Button
                v-if="search || kategoriFilter || !onlyAvailable"
                variant="outline"
                size="sm"
                class="mt-4"
                @click="resetFilters"
            >
                Reset Filter
            </Button>
        </div>

        <PaginationLinks
            :links="barangs.links"
            :from="barangs.from"
            :to="barangs.to"
            :total="barangs.total"
        />
    </div>
</template>
