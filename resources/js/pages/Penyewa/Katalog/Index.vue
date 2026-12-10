<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Calendar,
    Layers,
    PackagePlus,
    Search,
    ShoppingCart,
    Store,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import BarangCard from '@/components/shared/BarangCard.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import DateAvailabilityChecker from '@/components/shared/DateAvailabilityChecker.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useRentalCart } from '@/composables/useRentalCart';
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

type PaketBundlingOption = {
    id_paket: number;
    nama_paket: string;
    deskripsi: string | null;
    harga_paket_per_hari: string;
    items: {
        id: number;
        barang_id: number;
        jumlah: number;
        barang: {
            id_barang: number;
            nama_barang: string;
            tarif_sewa_harian: string;
            stok_tersedia: number;
        } | null;
    }[];
};

type PaginatedBarangs = {
    data: KatalogBarang[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = withDefaults(
    defineProps<{
        barangs: PaginatedBarangs;
        kategoris: KategoriOption[];
        paketBundlings?: PaketBundlingOption[];
        today?: string;
        quota: {
            active: number;
            max: number;
        };
        filters: {
            search: string;
            id_kategori: string;
            only_available: boolean;
        };
    }>(),
    {
        paketBundlings: () => [],
    },
);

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
const checkingBarang = ref<KatalogBarang | null>(null);

const { totalCount: cartCount, addBarang, addPaket } = useRentalCart();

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

function handleAddBarang(item: KatalogBarang): void {
    addBarang({
        barang_id: item.id_barang,
        nama_barang: item.nama_barang,
        tarif_sewa_harian: Number(item.tarif_sewa_harian),
        denda_per_hari: Number(item.denda_per_hari),
        stok_tersedia: item.stok_tersedia,
        kode_warna: item.kategori?.kode_warna ?? null,
    });
    toast.success(`${item.nama_barang} ditambahkan ke Keranjang Sewa.`);
}

function handleAddPaket(paket: PaketBundlingOption): void {
    const summary = paket.items
        .map((i) => `${i.barang?.nama_barang ?? '-'} (×${i.jumlah})`)
        .join(', ');

    addPaket({
        paket_bundling_id: paket.id_paket,
        nama_paket: paket.nama_paket,
        harga_paket_per_hari: Number(paket.harga_paket_per_hari),
        items_summary: summary,
    });
    toast.success(`${paket.nama_paket} ditambahkan ke Keranjang Sewa.`);
}

function normalDailyPrice(paket: PaketBundlingOption): number {
    return paket.items.reduce(
        (sum, i) => sum + Number(i.barang?.tarif_sewa_harian ?? 0) * i.jumlah,
        0,
    );
}
</script>

<template>
    <div class="flex flex-1 flex-col gap-6">
        <Head title="Katalog Peralatan" />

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
                    Cek ketersediaan berbasis rentang tanggal, tambahkan banyak
                    alat atau paket bundling ke keranjang, lalu checkout dalam 1
                    transaksi.
                </p>
            </div>
            <Button
                v-if="!quotaReached"
                as-child
                class="bg-blue-600 text-white shadow-sm hover:bg-blue-700"
            >
                <Link :href="ajukanSewaCreate()">
                    <ShoppingCart v-if="cartCount > 0" class="size-4" />
                    <PackagePlus v-else class="size-4" />
                    {{
                        cartCount > 0
                            ? `Checkout Keranjang (${cartCount})`
                            : 'Keranjang & Ajukan Sewa'
                    }}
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
            class="animate-fade-in flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-800"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-amber-600" />
            <span>
                Anda telah mencapai batas maksimal
                <strong>{{ quota.max }} transaksi aktif</strong>. Selesaikan
                pengembalian alat terlebih dahulu sebelum mengajukan penyewaan
                baru.
            </span>
        </div>

        <!-- Paket Bundling Hemat Section -->
        <section
            v-if="paketBundlings.length > 0"
            class="space-y-3 rounded-2xl border border-blue-200/70 bg-blue-50/40 p-5"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-blue-600 text-white shadow-xs"
                    >
                        <Layers class="size-4" />
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            Paket Bundling Hemat
                        </h2>
                        <p class="text-xs text-slate-500">
                            Satu klik masuk keranjang dengan harga paket khusus
                            per hari.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <article
                    v-for="paket in paketBundlings"
                    :key="paket.id_paket"
                    class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-blue-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900">
                                    {{ paket.nama_paket }}
                                </h3>
                                <p
                                    v-if="paket.deskripsi"
                                    class="mt-1 line-clamp-2 text-xs text-slate-500"
                                >
                                    {{ paket.deskripsi }}
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <CurrencyText
                                    :amount="paket.harga_paket_per_hari"
                                    suffix="/hari"
                                    class="block text-sm font-bold text-blue-700 tabular-nums"
                                />
                                <span
                                    v-if="
                                        normalDailyPrice(paket) >
                                        Number(paket.harga_paket_per_hari)
                                    "
                                    class="text-[11px] text-slate-400 tabular-nums line-through"
                                >
                                    <CurrencyText
                                        :amount="normalDailyPrice(paket)"
                                        suffix="/hari"
                                    />
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <span
                                v-for="pi in paket.items"
                                :key="pi.id"
                                class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                            >
                                {{ pi.barang?.nama_barang ?? '-' }} ×
                                {{ pi.jumlah }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3.5 flex items-center gap-2 pt-1">
                        <Button
                            type="button"
                            size="sm"
                            class="flex-1 bg-blue-600 text-white hover:bg-blue-700"
                            :disabled="quotaReached"
                            @click="handleAddPaket(paket)"
                        >
                            <ShoppingCart class="size-3.5" />
                            + Keranjang Paket
                        </Button>
                        <Button
                            v-if="!quotaReached"
                            as-child
                            size="sm"
                            variant="outline"
                        >
                            <Link
                                :href="
                                    ajukanSewaCreate({
                                        query: { id_paket: paket.id_paket },
                                    })
                                "
                            >
                                Sewa Langsung
                            </Link>
                        </Button>
                    </div>
                </article>
            </div>
        </section>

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
                    <span>Hanya yang tersedia hari ini</span>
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

        <!-- Product Card Grid -->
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
                    <div class="flex flex-col gap-2">
                        <div class="flex gap-1.5">
                            <Button
                                type="button"
                                class="min-h-[40px] flex-1 rounded-xl bg-blue-600 text-xs font-semibold text-white shadow-sm hover:bg-blue-700"
                                :disabled="quotaReached"
                                @click="handleAddBarang(item)"
                            >
                                <ShoppingCart class="size-3.5" />
                                + Keranjang
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                class="size-10 shrink-0 rounded-xl"
                                title="Cek ketersediaan tanggal"
                                @click="checkingBarang = item"
                            >
                                <Calendar class="size-4 text-blue-600" />
                            </Button>
                        </div>
                    </div>
                </template>
            </BarangCard>
        </div>

        <!-- Empty State -->
        <div
            v-else
            class="flex flex-col items-center justify-center rounded-xl border border-slate-200/80 bg-white px-6 py-14 text-center shadow-sm"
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
                Coba ubah kata kunci pencarian atau pilih kategori lain.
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

        <!-- Sticky Floating Cart Bar when items > 0 -->
        <div
            v-if="cartCount > 0 && !quotaReached"
            class="sticky bottom-4 z-30 flex items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-white/95 px-4 py-3 shadow-lg shadow-blue-900/10 backdrop-blur-md"
        >
            <div class="flex items-center gap-2.5">
                <span
                    class="flex size-9 items-center justify-center rounded-xl bg-blue-600 text-white"
                >
                    <ShoppingCart class="size-4" />
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900 tabular-nums">
                        {{ cartCount }} item di Keranjang Sewa
                    </p>
                    <p class="text-xs text-slate-500">
                        Checkout semuanya sekaligus dalam 1 kode transaksi.
                    </p>
                </div>
            </div>
            <Button
                as-child
                class="bg-blue-600 font-semibold text-white shadow-sm hover:bg-blue-700"
            >
                <Link :href="ajukanSewaCreate()">Lanjut Checkout →</Link>
            </Button>
        </div>

        <!-- Date-Range Availability Modal -->
        <Dialog
            :open="checkingBarang !== null"
            @update:open="(o) => !o && (checkingBarang = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ checkingBarang?.nama_barang }}</DialogTitle>
                    <DialogDescription>
                        Periksa sisa unit tersedia berdasarkan tanggal acara
                        Anda sebelum menambahkan ke keranjang.
                    </DialogDescription>
                </DialogHeader>

                <DateAvailabilityChecker
                    v-if="checkingBarang"
                    :barang-id="checkingBarang.id_barang"
                    :initial-start="today"
                />

                <div v-if="checkingBarang" class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="checkingBarang = null">
                        Tutup
                    </Button>
                    <Button
                        class="bg-blue-600 text-white hover:bg-blue-700"
                        :disabled="quotaReached"
                        @click="
                            handleAddBarang(checkingBarang);
                            checkingBarang = null;
                        "
                    >
                        <ShoppingCart class="size-4" />
                        Tambah ke Keranjang
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
