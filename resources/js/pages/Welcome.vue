<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Barcode,
    Boxes,
    Calculator,
    Eye,
    Layers,
    LayoutGrid,
    LogIn,
    Menu,
    PackageCheck,
    QrCode,
    Search,
    ShieldCheck,
    Smartphone,
    Tag,
    UserPlus,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import BarangCard from '@/components/shared/BarangCard.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import DateAvailabilityChecker from '@/components/shared/DateAvailabilityChecker.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { dashboard, home, login, register } from '@/routes';
import { create as penyewaSewaCreate } from '@/routes/penyewa/penyewaan';
import { formatRoleLabel } from '@/utils/format';

type PublicKategori = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
    barang_count: number;
};

type PublicBarang = {
    id_barang: number;
    id_kategori: number;
    nama_barang: string;
    barcode_pabrik: string | null;
    merk_model: string | null;
    tipe_pelabelan: 'unit' | 'boks' | 'bendera';
    tarif_sewa_harian: string;
    denda_per_hari: string;
    stok_total: number;
    stok_tersedia: number;
    deskripsi: string | null;
    foto: string | null;
    foto_url: string | null;
    kategori: {
        id_kategori: number;
        kode_kategori: string;
        nama_kategori: string;
        kode_warna: string;
    } | null;
};

type PaginatedBarangs = {
    data: PublicBarang[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

type PublicPaket = {
    id_paket: number;
    nama_paket: string;
    deskripsi: string | null;
    harga_paket_per_hari: string;
    items: {
        id: number;
        jumlah: number;
        barang: {
            nama_barang: string;
            tarif_sewa_harian: string;
        } | null;
    }[];
};

const props = withDefaults(
    defineProps<{
        kategoris: PublicKategori[];
        barangs: PaginatedBarangs;
        paketBundlings?: PublicPaket[];
        stats: {
            totalJenisAlat: number;
            totalUnitTersedia: number;
            totalKategori: number;
        };
        filters: {
            search: string;
            kategori_id: string;
        };
    }>(),
    {
        paketBundlings: () => [],
    },
);

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);

const mobileMenuOpen = ref(false);
const search = ref(props.filters.search);
const selectedKategoriId = ref(props.filters.kategori_id);
const detailBarang = ref<PublicBarang | null>(null);
const detailImageError = ref(false);

watch(detailBarang, () => {
    detailImageError.value = false;
});

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

function navigateCatalog(nextSearch: string, nextKategoriId: string): void {
    router.get(
        home.url(),
        {
            search: nextSearch.trim() || undefined,
            kategori_id: nextKategoriId || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watch(search, (value) => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    debounceTimer = setTimeout(() => {
        navigateCatalog(value, selectedKategoriId.value);
    }, 300);
});

onBeforeUnmount(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
});

function selectKategori(id: string): void {
    selectedKategoriId.value = id;
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    navigateCatalog(search.value, id);
}

function resetCatalogFilters(): void {
    search.value = '';
    selectedKategoriId.value = '';
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    navigateCatalog('', '');
}

function rentActionHref(idBarang?: number) {
    if (!authUser.value) {
        return login();
    }

    if (authUser.value.role === 'penyewa') {
        return idBarang
            ? penyewaSewaCreate({ query: { id_barang: idBarang } })
            : penyewaSewaCreate();
    }

    return dashboard();
}

function labelPelabelan(tipe: PublicBarang['tipe_pelabelan']): string {
    switch (tipe) {
        case 'unit':
            return 'Stiker QR Per Unit';
        case 'bendera':
            return 'Label Bendera Kabel';
        case 'boks':
            return 'Stok Per Boks';
    }
}

const features = [
    {
        number: '01',
        icon: QrCode,
        title: 'Identitas Aset QR 3 Lapis',
        description:
            'Pelacakan presisi tiap unit lewat Barcode Pabrik, Kode Aset Monotonik (CAM-0001), dan Nomor Seri pabrikan.',
    },
    {
        number: '02',
        icon: Boxes,
        title: 'Stok Tersedia Real-Time',
        description:
            'Ketersediaan katalog disinkronkan langsung dari unit fisik berstatus tersedia — bebas risiko double-booking.',
    },
    {
        number: '03',
        icon: Calculator,
        title: 'Tarif & Denda Transparan',
        description:
            'Estimasi biaya sewa harian terkunci saat pengajuan, disertai perhitungan denda keterlambatan otomatis.',
    },
    {
        number: '04',
        icon: Smartphone,
        title: 'Mobile Scanner & Stock Opname',
        description:
            'Operasional serah terima, pengembalian, hingga audit gudang dilakukan langsung dari kamera smartphone petugas.',
    },
];

const steps = [
    {
        step: '01',
        title: 'Pilih Peralatan',
        description:
            'Filter katalog berdasarkan kategori warna dan cek ketersediaan unit serta tarif harian secara real-time.',
    },
    {
        step: '02',
        title: 'Ajukan Sewa Online',
        description:
            'Masuk sebagai penyewa, tentukan tanggal sewa, dan konfirmasi estimasi biaya otomatis sebelum mengirim.',
    },
    {
        step: '03',
        title: 'Verifikasi & Scan QR',
        description:
            'Petugas memindai stiker QR tiap unit fisik saat serah terima sehingga identitas alat tercatat akurat.',
    },
    {
        step: '04',
        title: 'Pengembalian Cepat',
        description:
            'Pindai QR saat alat kembali untuk pencatatan kondisi fisik, status pembayaran, dan denda transparan.',
    },
];
</script>

<template>
    <Head title="Platform Penyewaan & Pelacakan Aset QR Code" />

    <div
        class="flex min-h-svh flex-col bg-slate-50 text-slate-900 selection:bg-blue-100 selection:text-blue-900"
    >
        <!-- Sticky Operational SaaS Navbar -->
        <header
            class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <Link :href="home()" class="flex items-center gap-2.5">
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-blue-600 text-white shadow-xs"
                    >
                        <AppLogoIcon class="size-5 fill-current" />
                    </div>
                    <div class="leading-tight">
                        <span
                            class="block text-base font-bold tracking-tight text-slate-900"
                        >
                            SEWAALAT
                        </span>
                        <span
                            class="hidden text-[11px] font-medium text-slate-500 sm:block"
                        >
                            QR Rental &amp; Asset Tracking
                        </span>
                    </div>
                </Link>

                <!-- Desktop Navigation Links -->
                <nav
                    aria-label="Navigasi utama"
                    class="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex"
                >
                    <a
                        href="#keunggulan"
                        class="transition-colors hover:text-blue-600"
                    >
                        Keunggulan
                    </a>
                    <a
                        href="#katalog"
                        class="transition-colors hover:text-blue-600"
                    >
                        Katalog Alat
                    </a>
                    <a
                        href="#cara-sewa"
                        class="transition-colors hover:text-blue-600"
                    >
                        Cara Sewa
                    </a>
                </nav>

                <!-- Dynamic Auth Buttons -->
                <div class="hidden items-center gap-2.5 md:flex">
                    <template v-if="authUser">
                        <Badge
                            variant="outline"
                            class="border-slate-200 bg-slate-50 text-xs font-medium text-slate-700"
                        >
                            {{ formatRoleLabel(authUser.role) }}
                        </Badge>
                        <Button
                            as-child
                            size="sm"
                            class="bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                        >
                            <Link :href="dashboard()">
                                <LayoutGrid class="size-4" />
                                Ke Dashboard
                            </Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button
                            as-child
                            variant="ghost"
                            size="sm"
                            class="text-slate-700 hover:bg-slate-100 hover:text-slate-900"
                        >
                            <Link :href="login()">
                                <LogIn class="size-4" />
                                Masuk
                            </Link>
                        </Button>
                        <Button
                            as-child
                            size="sm"
                            class="bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                        >
                            <Link :href="register()">
                                <UserPlus class="size-4" />
                                Daftar
                            </Link>
                        </Button>
                    </template>
                </div>

                <!-- Mobile Hamburger Toggle -->
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="text-slate-700 md:hidden"
                    aria-label="Buka menu navigasi"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="size-5" />
                    <Menu v-else class="size-5" />
                </Button>
            </div>

            <!-- Mobile Dropdown Menu -->
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-2 opacity-0"
            >
                <div
                    v-if="mobileMenuOpen"
                    class="border-t border-slate-200 bg-white px-4 py-4 md:hidden"
                >
                    <div class="flex flex-col gap-2 text-sm font-medium">
                        <a
                            href="#keunggulan"
                            class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100"
                            @click="mobileMenuOpen = false"
                        >
                            Keunggulan
                        </a>
                        <a
                            href="#katalog"
                            class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100"
                            @click="mobileMenuOpen = false"
                        >
                            Katalog Alat
                        </a>
                        <a
                            href="#cara-sewa"
                            class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100"
                            @click="mobileMenuOpen = false"
                        >
                            Cara Sewa
                        </a>
                        <div
                            class="mt-2 flex flex-col gap-2 border-t border-slate-200 pt-3"
                        >
                            <Button
                                v-if="authUser"
                                as-child
                                size="sm"
                                class="bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                            >
                                <Link :href="dashboard()">
                                    <LayoutGrid class="size-4" />
                                    Ke Dashboard ({{
                                        formatRoleLabel(authUser.role)
                                    }})
                                </Link>
                            </Button>
                            <template v-else>
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="border-slate-300"
                                >
                                    <Link :href="login()">
                                        <LogIn class="size-4" />
                                        Masuk
                                    </Link>
                                </Button>
                                <Button
                                    as-child
                                    size="sm"
                                    class="bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                                >
                                    <Link :href="register()">
                                        <UserPlus class="size-4" />
                                        Daftar Akun Baru
                                    </Link>
                                </Button>
                            </template>
                        </div>
                    </div>
                </div>
            </Transition>
        </header>

        <main class="flex-1">
            <!-- Hero Section -->
            <section
                class="border-b border-slate-200/80 bg-gradient-to-b from-blue-50/80 via-white to-slate-50"
            >
                <div
                    class="mx-auto max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8"
                >
                    <div class="animate-fade-up mx-auto max-w-3xl text-center">
                        <div
                            class="mb-5 inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3.5 py-1 text-xs font-semibold text-blue-700"
                        >
                            <QrCode class="size-3.5" />
                            <span>
                                Platform Rental Peralatan &amp; Pelacakan Aset
                                QR Code
                            </span>
                        </div>

                        <h1
                            class="text-3xl font-bold tracking-tight text-slate-900 sm:text-5xl sm:leading-[1.12]"
                        >
                            Manajemen Sewa Alat &amp; Aset Fisik Terlacak
                            Presisi dengan
                            <span class="text-blue-600">QR Code</span>
                        </h1>

                        <p
                            class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg"
                        >
                            Kelola penyewaan kamera, sound system, perkakas
                            konstruksi, perlengkapan outdoor, hingga perangkat
                            IT — lengkap dengan stok unit real-time, tarif
                            harian transparan, dan audit gudang instan.
                        </p>

                        <div
                            class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row"
                        >
                            <Button
                                as-child
                                size="lg"
                                class="w-full bg-blue-600 text-white shadow-sm hover:bg-blue-700 sm:w-auto"
                            >
                                <a href="#katalog">
                                    Jelajahi Katalog Alat
                                    <ArrowRight class="size-4" />
                                </a>
                            </Button>
                            <Button
                                as-child
                                variant="outline"
                                size="lg"
                                class="w-full border-slate-300 bg-white text-slate-800 hover:bg-slate-100 sm:w-auto"
                            >
                                <Link
                                    :href="
                                        authUser ? rentActionHref() : login()
                                    "
                                >
                                    {{
                                        authUser
                                            ? authUser.role === 'penyewa'
                                                ? 'Mulai Ajukan Sewa'
                                                : 'Buka Dashboard'
                                            : 'Mulai Sewa / Coba Demo'
                                    }}
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <!-- Real-Time Operational Metrics Strip -->
                    <div
                        class="mx-auto mt-12 grid max-w-4xl grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4"
                    >
                        <div
                            class="animate-fade-up rounded-xl border border-slate-200 bg-white p-4 text-center shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                            style="animation-delay: 40ms"
                        >
                            <p
                                class="text-2xl font-bold text-slate-900 tabular-nums sm:text-3xl"
                            >
                                {{ stats.totalJenisAlat }}
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-500">
                                Jenis Peralatan
                            </p>
                        </div>
                        <div
                            class="animate-fade-up rounded-xl border border-slate-200 bg-white p-4 text-center shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                            style="animation-delay: 80ms"
                        >
                            <p
                                class="text-2xl font-bold text-emerald-600 tabular-nums sm:text-3xl"
                            >
                                {{ stats.totalUnitTersedia }}
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-500">
                                Unit Fisik Tersedia
                            </p>
                        </div>
                        <div
                            class="animate-fade-up rounded-xl border border-slate-200 bg-white p-4 text-center shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                            style="animation-delay: 120ms"
                        >
                            <p
                                class="text-2xl font-bold text-slate-900 tabular-nums sm:text-3xl"
                            >
                                {{ stats.totalKategori }}
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-500">
                                Kategori Aktif
                            </p>
                        </div>
                        <div
                            class="animate-fade-up rounded-xl border border-slate-200 bg-white p-4 text-center shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                            style="animation-delay: 160ms"
                        >
                            <p
                                class="text-2xl font-bold text-sky-600 tabular-nums sm:text-3xl"
                            >
                                3 Lapis
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-500">
                                Identitas Aset QR
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section Keunggulan -->
            <section
                id="keunggulan"
                class="scroll-mt-16 border-b border-slate-200 bg-white py-14 md:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p
                            class="text-xs font-semibold tracking-wider text-blue-600 uppercase"
                        >
                            Keunggulan Operasional
                        </p>
                        <h2
                            class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                        >
                            Kontrol Penuh dari Katalog hingga Audit Gudang
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Setiap unit fisik tercatat rapi tanpa spreadsheet
                            manual, meminimalkan salah catat dan sengketa
                            pengembalian.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Card
                            v-for="feat in features"
                            :key="feat.title"
                            class="rounded-xl border-slate-200 bg-white shadow-xs"
                        >
                            <CardHeader class="pb-3">
                                <div
                                    class="mb-3 flex items-center justify-between"
                                >
                                    <div
                                        class="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                                    >
                                        <component
                                            :is="feat.icon"
                                            class="size-5"
                                        />
                                    </div>
                                    <span
                                        class="font-mono text-xs font-semibold tracking-wider text-slate-400"
                                    >
                                        {{ feat.number }}
                                    </span>
                                </div>
                                <CardTitle
                                    class="text-base font-semibold text-slate-900"
                                >
                                    {{ feat.title }}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p
                                    class="text-xs leading-relaxed text-slate-600"
                                >
                                    {{ feat.description }}
                                </p>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </section>

            <!-- Section Paket Bundling Hemat -->
            <section
                v-if="paketBundlings.length > 0"
                class="border-b border-slate-200/80 bg-blue-50/40 py-12 md:py-14"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="mb-7 flex flex-col justify-between gap-3 sm:flex-row sm:items-end"
                    >
                        <div>
                            <p
                                class="flex items-center gap-1.5 text-xs font-semibold tracking-wider text-blue-600 uppercase"
                            >
                                <Layers class="size-3.5" />
                                Paket Bundling Hemat
                            </p>
                            <h2
                                class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                            >
                                Paket Siap Produksi Lebih Hemat
                            </h2>
                        </div>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="authUser ? rentActionHref() : login()">
                                Checkout Paket →
                            </Link>
                        </Button>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <article
                            v-for="paket in paketBundlings"
                            :key="paket.id_paket"
                            class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-blue-200 hover:shadow-md"
                        >
                            <div>
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <div>
                                        <h3
                                            class="text-base font-bold text-slate-900"
                                        >
                                            {{ paket.nama_paket }}
                                        </h3>
                                        <p
                                            v-if="paket.deskripsi"
                                            class="mt-1 text-xs leading-relaxed text-slate-500"
                                        >
                                            {{ paket.deskripsi }}
                                        </p>
                                    </div>
                                    <CurrencyText
                                        :amount="paket.harga_paket_per_hari"
                                        suffix="/hari"
                                        class="shrink-0 text-base font-bold text-blue-700 tabular-nums"
                                    />
                                </div>
                                <div class="mt-3.5 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="item in paket.items"
                                        :key="item.id"
                                        class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                                    >
                                        {{ item.barang?.nama_barang ?? '-' }} ×
                                        {{ item.jumlah }}
                                    </span>
                                </div>
                            </div>
                            <div class="mt-4 pt-2">
                                <Button
                                    as-child
                                    class="w-full rounded-xl bg-blue-600 font-semibold text-white hover:bg-blue-700"
                                >
                                    <Link
                                        :href="
                                            authUser &&
                                            authUser.role === 'penyewa'
                                                ? penyewaSewaCreate({
                                                      query: {
                                                          id_paket:
                                                              paket.id_paket,
                                                      },
                                                  })
                                                : login()
                                        "
                                    >
                                        Sewa Paket Ini
                                    </Link>
                                </Button>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Section Katalog Alat Publik Interaktif -->
            <section
                id="katalog"
                class="scroll-mt-16 bg-slate-50 py-14 md:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-col justify-between gap-4 md:flex-row md:items-end"
                    >
                        <div>
                            <p
                                class="text-xs font-semibold tracking-wider text-blue-600 uppercase"
                            >
                                Katalog Real-Time
                            </p>
                            <h2
                                class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                            >
                                Katalog Peralatan SewaAlat
                            </h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Cari peralatan atau saring berdasarkan kategori
                                warna. Stok langsung tersinkron dari unit fisik.
                            </p>
                        </div>

                        <!-- Debounced Search Input -->
                        <div class="relative w-full md:w-80">
                            <Search
                                class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                            />
                            <Input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama alat, merk, atau kode..."
                                class="border-slate-200 bg-white pl-9 shadow-xs focus-visible:border-blue-500 focus-visible:ring-blue-500/20"
                            />
                        </div>
                    </div>

                    <!-- Category Color Chips -->
                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-all duration-150 active:scale-[0.98]"
                            :class="
                                selectedKategoriId === ''
                                    ? 'border-blue-600 bg-blue-600 text-white shadow-xs'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-100'
                            "
                            @click="selectKategori('')"
                        >
                            <span>Semua Kategori</span>
                            <span class="tabular-nums opacity-80">
                                ({{ stats.totalJenisAlat }})
                            </span>
                        </button>

                        <button
                            v-for="kat in kategoris"
                            :key="kat.id_kategori"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-all duration-150 active:scale-[0.98]"
                            :class="
                                selectedKategoriId === String(kat.id_kategori)
                                    ? 'border-blue-600 bg-blue-600 text-white shadow-xs'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-100'
                            "
                            @click="selectKategori(String(kat.id_kategori))"
                        >
                            <span
                                class="size-2.5 shrink-0 rounded-full ring-1 ring-black/15"
                                :style="{ backgroundColor: kat.kode_warna }"
                            />
                            <span
                                class="font-mono font-semibold tracking-wider"
                            >
                                {{ kat.kode_kategori }}
                            </span>
                            <span>{{ kat.nama_kategori }}</span>
                            <span class="tabular-nums opacity-75">
                                ({{ kat.barang_count }})
                            </span>
                        </button>

                        <Button
                            v-if="search || selectedKategoriId"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-8 text-xs text-slate-600 hover:text-slate-900"
                            @click="resetCatalogFilters"
                        >
                            Reset Filter
                        </Button>
                    </div>

                    <!-- Equipment Card Grid -->
                    <div
                        class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4"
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
                                <div class="flex items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-[42px] shrink-0 rounded-xl border-slate-300 px-3 text-slate-700 hover:bg-slate-100"
                                        title="Lihat detail alat"
                                        @click="detailBarang = item"
                                    >
                                        <Eye class="size-4" />
                                        <span class="sr-only sm:not-sr-only"
                                            >Detail</span
                                        >
                                    </Button>

                                    <Button
                                        v-if="item.stok_tersedia > 0"
                                        as-child
                                        class="min-h-[42px] flex-1 rounded-xl bg-blue-600 font-semibold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                                    >
                                        <Link
                                            :href="
                                                rentActionHref(item.id_barang)
                                            "
                                        >
                                            Ajukan Sewa
                                            <ArrowRight class="size-3.5" />
                                        </Link>
                                    </Button>
                                    <Button
                                        v-else
                                        class="min-h-[42px] flex-1 cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 text-slate-400"
                                        disabled
                                    >
                                        Stok Habis
                                    </Button>
                                </div>
                            </template>
                        </BarangCard>
                    </div>

                    <!-- Empty State -->
                    <Card
                        v-if="barangs.data.length === 0"
                        class="mt-6 rounded-xl border-slate-200 bg-white"
                    >
                        <CardContent
                            class="flex flex-col items-center justify-center gap-3 py-12 text-center"
                        >
                            <Search class="size-9 text-slate-400" />
                            <div>
                                <p class="font-semibold text-slate-900">
                                    Peralatan tidak ditemukan
                                </p>
                                <p class="text-xs text-slate-500">
                                    Coba ubah kata kunci pencarian atau pilih
                                    kategori lain.
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                class="border-slate-300"
                                @click="resetCatalogFilters"
                            >
                                Tampilkan Semua Peralatan
                            </Button>
                        </CardContent>
                    </Card>

                    <div class="mt-6">
                        <PaginationLinks
                            :links="barangs.links"
                            :from="barangs.from"
                            :to="barangs.to"
                            :total="barangs.total"
                        />
                    </div>
                </div>
            </section>

            <!-- Section Cara Sewa -->
            <section
                id="cara-sewa"
                class="scroll-mt-16 border-t border-slate-200 bg-white py-14 md:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p
                            class="text-xs font-semibold tracking-wider text-blue-600 uppercase"
                        >
                            Alur Transaksi
                        </p>
                        <h2
                            class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                        >
                            Cara Menyewa di SewaAlat
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Empat langkah terstruktur dari pemesanan katalog
                            hingga pengembalian berbasis QR Code.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div
                            v-for="item in steps"
                            :key="item.step"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-5"
                        >
                            <span
                                class="inline-flex size-9 items-center justify-center rounded-lg bg-blue-600 font-mono text-xs font-bold tracking-wider text-white"
                            >
                                {{ item.step }}
                            </span>
                            <h3
                                class="mt-4 text-base font-semibold text-slate-900"
                            >
                                {{ item.title }}
                            </h3>
                            <p
                                class="mt-1.5 text-xs leading-relaxed text-slate-600"
                            >
                                {{ item.description }}
                            </p>
                        </div>
                    </div>

                    <!-- Bottom CTA Banner -->
                    <div
                        class="mt-12 flex flex-col items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-900 p-6 text-center text-white sm:flex-row sm:p-8 sm:text-left"
                    >
                        <div class="space-y-1">
                            <h3 class="text-lg font-bold sm:text-xl">
                                Siap menguji seluruh alur Admin, Petugas &amp;
                                Penyewa?
                            </h3>
                            <p class="text-sm text-slate-300">
                                Gunakan tombol akses demo 1-klik di halaman
                                login untuk mencoba QR Scanner, Cetak Stiker
                                PDF, dan Stock Opname.
                            </p>
                        </div>
                        <Button
                            as-child
                            size="lg"
                            class="shrink-0 bg-blue-600 text-white shadow-sm hover:bg-blue-500"
                        >
                            <Link :href="authUser ? dashboard() : login()">
                                {{
                                    authUser
                                        ? 'Buka Dashboard'
                                        : 'Coba Demo Sekarang'
                                }}
                                <ArrowRight class="size-4" />
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>
        </main>

        <!-- Clean Commercial Footer -->
        <footer class="border-t border-slate-200 bg-white py-8">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8"
            >
                <div class="flex items-center gap-2">
                    <div
                        class="flex size-7 items-center justify-center rounded-md bg-blue-600 text-white"
                    >
                        <AppLogoIcon class="size-4 fill-current" />
                    </div>
                    <span class="font-bold text-slate-900">SEWAALAT</span>
                    <span>— Platform Manajemen Penyewaan &amp; Aset QR</span>
                </div>
                <div class="flex flex-wrap items-center gap-5">
                    <a href="#keunggulan" class="hover:text-blue-600">
                        Keunggulan
                    </a>
                    <a href="#katalog" class="hover:text-blue-600"> Katalog </a>
                    <a href="#cara-sewa" class="hover:text-blue-600">
                        Cara Sewa
                    </a>
                    <Link
                        :href="authUser ? dashboard() : login()"
                        class="font-semibold text-blue-600 hover:underline"
                    >
                        {{ authUser ? 'Dashboard' : 'Masuk' }}
                    </Link>
                </div>
            </div>
        </footer>

        <!-- Quick Detail Modal -->
        <Dialog
            :open="detailBarang !== null"
            @update:open="(open) => !open && (detailBarang = null)"
        >
            <DialogContent
                v-if="detailBarang"
                class="rounded-xl border-slate-200 bg-white sm:max-w-lg"
            >
                <DialogHeader>
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <AssetCodeTag
                            v-if="detailBarang.kategori"
                            :code="detailBarang.kategori.kode_kategori"
                            :color-hex="detailBarang.kategori.kode_warna"
                        />
                        <StatusBadge
                            :status="
                                detailBarang.stok_tersedia > 0
                                    ? 'tersedia'
                                    : 'habis'
                            "
                            :label="
                                detailBarang.stok_tersedia > 0
                                    ? `Tersedia ${detailBarang.stok_tersedia} dari ${detailBarang.stok_total} unit`
                                    : 'Stok Habis'
                            "
                        />
                    </div>
                    <DialogTitle class="text-xl text-slate-900">
                        {{ detailBarang.nama_barang }}
                    </DialogTitle>
                    <DialogDescription v-if="detailBarang.merk_model">
                        {{ detailBarang.merk_model }}
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 text-sm">
                    <div
                        v-if="detailBarang.foto_url && !detailImageError"
                        class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
                    >
                        <img
                            :src="detailBarang.foto_url"
                            :alt="detailBarang.nama_barang"
                            class="aspect-[16/10] w-full object-cover"
                            @error="detailImageError = true"
                        />
                        <div
                            class="pointer-events-none absolute inset-0 bg-gradient-to-b from-slate-950/20 via-transparent to-slate-950/25"
                        />
                    </div>

                    <p
                        v-if="detailBarang.deskripsi"
                        class="leading-relaxed text-slate-600"
                    >
                        {{ detailBarang.deskripsi }}
                    </p>

                    <div
                        class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4"
                    >
                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Tarif Sewa Harian
                            </p>
                            <CurrencyText
                                :amount="detailBarang.tarif_sewa_harian"
                                suffix=" / hari"
                                free-label="Gratis (Internal)"
                                class="mt-0.5 block text-base font-bold text-slate-900"
                            />
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Denda Keterlambatan
                            </p>
                            <CurrencyText
                                :amount="detailBarang.denda_per_hari"
                                suffix=" / hari"
                                class="mt-0.5 block text-base font-semibold text-slate-800"
                            />
                        </div>
                    </div>

                    <DateAvailabilityChecker
                        :barang-id="detailBarang.id_barang"
                    />

                    <div class="space-y-2 text-xs text-slate-600">
                        <div class="flex items-center gap-2">
                            <Tag class="size-4 shrink-0 text-sky-600" />
                            <span>
                                Sistem Pelabelan:
                                <strong class="text-slate-900">{{
                                    labelPelabelan(detailBarang.tipe_pelabelan)
                                }}</strong>
                            </span>
                        </div>
                        <div
                            v-if="detailBarang.barcode_pabrik"
                            class="flex items-center gap-2"
                        >
                            <Barcode class="size-4 shrink-0 text-sky-600" />
                            <span>
                                Barcode Pabrik (EAN/UPC):
                                <strong
                                    class="font-mono tracking-wider text-slate-900"
                                >
                                    {{ detailBarang.barcode_pabrik }}
                                </strong>
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <ShieldCheck
                                class="size-4 shrink-0 text-emerald-600"
                            />
                            <span>
                                Kondisi unit diverifikasi QR saat serah terima
                                &amp; pengembalian.
                            </span>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-slate-300"
                        @click="detailBarang = null"
                    >
                        Tutup
                    </Button>
                    <Button
                        v-if="detailBarang.stok_tersedia > 0"
                        as-child
                        class="bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    >
                        <Link :href="rentActionHref(detailBarang.id_barang)">
                            <PackageCheck class="size-4" />
                            {{
                                authUser
                                    ? authUser.role === 'penyewa'
                                        ? 'Ajukan Sewa Sekarang'
                                        : 'Ke Dashboard'
                                    : 'Masuk untuk Ajukan Sewa'
                            }}
                        </Link>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
