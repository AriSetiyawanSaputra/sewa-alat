<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Barcode,
    Boxes,
    Calculator,
    Eye,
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
import { formatRoleLabel, formatRupiah } from '@/utils/format';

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

const props = defineProps<{
    kategoris: PublicKategori[];
    barangs: PaginatedBarangs;
    stats: {
        totalJenisAlat: number;
        totalUnitTersedia: number;
        totalKategori: number;
    };
    filters: {
        search: string;
        kategori_id: string;
    };
}>();

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);

const mobileMenuOpen = ref(false);
const search = ref(props.filters.search);
const selectedKategoriId = ref(props.filters.kategori_id);
const detailBarang = ref<PublicBarang | null>(null);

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
        icon: QrCode,
        title: 'Identitas Aset QR 3 Lapis',
        description:
            'Setiap unit dilacak unik lewat Barcode Pabrik, Kode Aset Monotonik (mis. CAM-0001), dan Nomor Seri pabrikan.',
    },
    {
        icon: Boxes,
        title: 'Stok Tersedia Real-Time',
        description:
            'Ketersediaan katalog disinkronkan langsung dari status aktual unit fisik di gudang — bebas double-booking.',
    },
    {
        icon: Calculator,
        title: 'Tarif & Denda Transparan',
        description:
            'Estimasi biaya sewa harian dikunci saat pengajuan, lengkap dengan kalkulasi denda keterlambatan otomatis.',
    },
    {
        icon: Smartphone,
        title: 'Mobile Scanner & Stock Opname',
        description:
            'Petugas memindai QR langsung dari kamera HP untuk serah terima, pengembalian, dan audit gudang berkala.',
    },
];

const steps = [
    {
        step: '01',
        title: 'Pilih Peralatan',
        description:
            'Telusuri katalog real-time berdasarkan kategori warna dan cek ketersediaan unit serta tarif harian.',
    },
    {
        step: '02',
        title: 'Ajukan Sewa Online',
        description:
            'Masuk sebagai penyewa, pilih tanggal sewa, dan lihat total estimasi biaya sebelum mengirim pengajuan.',
    },
    {
        step: '03',
        title: 'Verifikasi & Scan QR',
        description:
            'Petugas gudang memindai QR Code tiap unit fisik saat serah terima sehingga nomor unit tercatat akurat.',
    },
    {
        step: '04',
        title: 'Pengembalian Cepat',
        description:
            'Scan QR saat kembali untuk cek kondisi fisik dan ringkasan pembayaran/denda secara transparan.',
    },
];
</script>

<template>
    <Head title="Platform Penyewaan & Pelacakan Aset QR Code" />

    <div
        class="flex min-h-svh flex-col bg-background text-foreground selection:bg-primary/15"
    >
        <!-- Sticky Public Navbar -->
        <header
            class="sticky top-0 z-40 border-b bg-background/90 backdrop-blur supports-[backdrop-filter]:bg-background/75"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <Link :href="home()" class="flex items-center gap-2.5">
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-xs"
                    >
                        <AppLogoIcon class="size-5 fill-current" />
                    </div>
                    <div class="leading-tight">
                        <span class="block text-base font-bold tracking-tight">
                            SEWAALAT
                        </span>
                        <span
                            class="hidden text-[11px] text-muted-foreground sm:block"
                        >
                            QR Rental &amp; Asset Tracking
                        </span>
                    </div>
                </Link>

                <!-- Desktop Navigation Links -->
                <nav
                    aria-label="Navigasi utama"
                    class="hidden items-center gap-6 text-sm font-medium text-muted-foreground md:flex"
                >
                    <a
                        href="#keunggulan"
                        class="transition-colors hover:text-foreground"
                    >
                        Keunggulan
                    </a>
                    <a
                        href="#katalog"
                        class="transition-colors hover:text-foreground"
                    >
                        Katalog Alat
                    </a>
                    <a
                        href="#cara-sewa"
                        class="transition-colors hover:text-foreground"
                    >
                        Cara Sewa
                    </a>
                </nav>

                <!-- Dynamic Auth Action Buttons -->
                <div class="hidden items-center gap-2.5 md:flex">
                    <template v-if="authUser">
                        <Badge variant="secondary" class="text-xs">
                            {{ formatRoleLabel(authUser.role) }}
                        </Badge>
                        <Button as-child size="sm">
                            <Link :href="dashboard()">
                                <LayoutGrid class="size-4" />
                                Ke Dashboard
                            </Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="login()">
                                <LogIn class="size-4" />
                                Masuk
                            </Link>
                        </Button>
                        <Button as-child size="sm">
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
                    class="md:hidden"
                    aria-label="Buka menu navigasi"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="size-5" />
                    <Menu v-else class="size-5" />
                </Button>
            </div>

            <!-- Mobile Dropdown Menu -->
            <div
                v-if="mobileMenuOpen"
                class="border-t bg-background px-4 py-4 md:hidden"
            >
                <div class="flex flex-col gap-3 text-sm font-medium">
                    <a
                        href="#keunggulan"
                        class="rounded-md px-2 py-1.5 hover:bg-muted"
                        @click="mobileMenuOpen = false"
                    >
                        Keunggulan
                    </a>
                    <a
                        href="#katalog"
                        class="rounded-md px-2 py-1.5 hover:bg-muted"
                        @click="mobileMenuOpen = false"
                    >
                        Katalog Alat
                    </a>
                    <a
                        href="#cara-sewa"
                        class="rounded-md px-2 py-1.5 hover:bg-muted"
                        @click="mobileMenuOpen = false"
                    >
                        Cara Sewa
                    </a>
                    <div class="mt-2 flex flex-col gap-2 border-t pt-3">
                        <Button v-if="authUser" as-child size="sm">
                            <Link :href="dashboard()">
                                <LayoutGrid class="size-4" />
                                Ke Dashboard ({{
                                    formatRoleLabel(authUser.role)
                                }})
                            </Link>
                        </Button>
                        <template v-else>
                            <Button as-child variant="outline" size="sm">
                                <Link :href="login()">
                                    <LogIn class="size-4" />
                                    Masuk
                                </Link>
                            </Button>
                            <Button as-child size="sm">
                                <Link :href="register()">
                                    <UserPlus class="size-4" />
                                    Daftar Akun Baru
                                </Link>
                            </Button>
                        </template>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- Hero Section -->
            <section
                class="relative overflow-hidden border-b bg-gradient-to-b from-primary/[0.06] via-background to-background"
            >
                <div
                    class="mx-auto max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8"
                >
                    <div class="mx-auto max-w-3xl text-center">
                        <Badge
                            variant="secondary"
                            class="mb-5 inline-flex items-center gap-1.5 px-3 py-1 text-xs font-medium"
                        >
                            <QrCode class="size-3.5 text-primary" />
                            Equipment Rental &amp; QR Asset Tracking Platform
                        </Badge>

                        <h1
                            class="text-3xl font-bold tracking-tight sm:text-5xl sm:leading-[1.12]"
                        >
                            Sewa Peralatan Profesional, Terlacak Presisi dengan
                            <span class="text-primary">QR Code</span>
                        </h1>

                        <p
                            class="mx-auto mt-4 max-w-2xl text-base text-muted-foreground sm:text-lg"
                        >
                            Dari kamera produksi, sound system, perkakas
                            konstruksi, hingga perlengkapan outdoor &amp; IT —
                            cek stok fisik secara real-time, transparansi tarif
                            harian, dan serah terima cepat berbasis scan QR.
                        </p>

                        <div
                            class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row"
                        >
                            <Button as-child size="lg" class="w-full sm:w-auto">
                                <a href="#katalog">
                                    Jelajahi Katalog Alat
                                    <ArrowRight class="size-4" />
                                </a>
                            </Button>
                            <Button
                                as-child
                                variant="outline"
                                size="lg"
                                class="w-full sm:w-auto"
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

                    <!-- Real-Time DB Metrics Strip -->
                    <div
                        class="mx-auto mt-12 grid max-w-4xl grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4"
                    >
                        <div
                            class="rounded-xl border bg-card p-4 text-center shadow-xs"
                        >
                            <p class="text-2xl font-bold sm:text-3xl">
                                {{ stats.totalJenisAlat }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Jenis Peralatan
                            </p>
                        </div>
                        <div
                            class="rounded-xl border bg-card p-4 text-center shadow-xs"
                        >
                            <p
                                class="text-2xl font-bold text-emerald-600 sm:text-3xl dark:text-emerald-400"
                            >
                                {{ stats.totalUnitTersedia }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Unit Fisik Tersedia
                            </p>
                        </div>
                        <div
                            class="rounded-xl border bg-card p-4 text-center shadow-xs"
                        >
                            <p class="text-2xl font-bold sm:text-3xl">
                                {{ stats.totalKategori }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Kategori Aktif
                            </p>
                        </div>
                        <div
                            class="rounded-xl border bg-card p-4 text-center shadow-xs"
                        >
                            <p
                                class="text-2xl font-bold text-primary sm:text-3xl"
                            >
                                3 Lapis
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Identitas Aset QR
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section Keunggulan -->
            <section
                id="keunggulan"
                class="scroll-mt-16 border-b bg-muted/20 py-14 md:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <Badge variant="outline" class="mb-2">
                            Keunggulan Platform
                        </Badge>
                        <h2
                            class="text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            Dirancang untuk Operasional Rental Modern
                        </h2>
                        <p class="mt-2 text-sm text-muted-foreground">
                            Menghilangkan pencatatan manual dan sengketa kondisi
                            alat dengan alur digital end-to-end.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Card
                            v-for="feat in features"
                            :key="feat.title"
                            class="border-border/80"
                        >
                            <CardHeader class="pb-3">
                                <div
                                    class="mb-3 flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                >
                                    <component :is="feat.icon" class="size-5" />
                                </div>
                                <CardTitle class="text-base">
                                    {{ feat.title }}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p
                                    class="text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{ feat.description }}
                                </p>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </section>

            <!-- Section Katalog Alat Publik Interaktif -->
            <section id="katalog" class="scroll-mt-16 py-14 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-col justify-between gap-4 md:flex-row md:items-end"
                    >
                        <div>
                            <Badge variant="outline" class="mb-2">
                                Katalog Real-Time
                            </Badge>
                            <h2
                                class="text-2xl font-bold tracking-tight sm:text-3xl"
                            >
                                Katalog Peralatan SewaAlat
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Cari peralatan atau saring berdasarkan kategori
                                warna. Data stok terhubung langsung ke gudang.
                            </p>
                        </div>

                        <!-- Debounced Search Box -->
                        <div class="relative w-full md:w-80">
                            <Search
                                class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                            />
                            <Input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama alat, merk, atau kode..."
                                class="pl-9"
                            />
                        </div>
                    </div>

                    <!-- Dynamic Category Color Chips -->
                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                selectedKategoriId === ''
                                    ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                    : 'bg-background text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                            @click="selectKategori('')"
                        >
                            <span>Semua Kategori</span>
                            <span class="opacity-75">
                                ({{ stats.totalJenisAlat }})
                            </span>
                        </button>

                        <button
                            v-for="kat in kategoris"
                            :key="kat.id_kategori"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                selectedKategoriId === String(kat.id_kategori)
                                    ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                    : 'bg-background text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                            @click="selectKategori(String(kat.id_kategori))"
                        >
                            <span
                                class="size-2.5 shrink-0 rounded-full ring-1 ring-black/10"
                                :style="{ backgroundColor: kat.kode_warna }"
                            />
                            <span class="font-mono font-semibold">
                                {{ kat.kode_kategori }}
                            </span>
                            <span>{{ kat.nama_kategori }}</span>
                            <span class="opacity-70">
                                ({{ kat.barang_count }})
                            </span>
                        </button>

                        <Button
                            v-if="search || selectedKategoriId"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-8 text-xs"
                            @click="resetCatalogFilters"
                        >
                            Reset Filter
                        </Button>
                    </div>

                    <!-- Equipment Card Grid -->
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <Card
                            v-for="item in barangs.data"
                            :key="item.id_barang"
                            class="flex flex-col justify-between overflow-hidden transition-shadow hover:shadow-md"
                        >
                            <div>
                                <!-- Dynamic Category Color Accent Bar -->
                                <div
                                    class="h-1.5 w-full"
                                    :style="{
                                        backgroundColor:
                                            item.kategori?.kode_warna ??
                                            '#2563EB',
                                    }"
                                />
                                <CardHeader class="pb-3">
                                    <div
                                        class="mb-2 flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <Badge
                                            v-if="item.kategori"
                                            variant="secondary"
                                            class="gap-1.5 font-mono text-[11px]"
                                        >
                                            <span
                                                class="size-2 rounded-full"
                                                :style="{
                                                    backgroundColor:
                                                        item.kategori
                                                            .kode_warna,
                                                }"
                                            />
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
                                                    ? `Tersedia ${item.stok_tersedia} unit`
                                                    : 'Stok Habis'
                                            }}
                                        </Badge>
                                    </div>

                                    <CardTitle class="text-base leading-snug">
                                        {{ item.nama_barang }}
                                    </CardTitle>
                                    <CardDescription class="text-xs">
                                        {{
                                            item.merk_model ??
                                            labelPelabelan(item.tipe_pelabelan)
                                        }}
                                    </CardDescription>
                                </CardHeader>

                                <CardContent class="space-y-3 pb-3">
                                    <p
                                        v-if="item.deskripsi"
                                        class="line-clamp-2 text-xs text-muted-foreground"
                                    >
                                        {{ item.deskripsi }}
                                    </p>

                                    <div
                                        class="rounded-lg border bg-muted/30 p-3"
                                    >
                                        <div
                                            class="flex items-baseline justify-between gap-2"
                                        >
                                            <span
                                                class="text-xs text-muted-foreground"
                                            >
                                                Tarif Sewa
                                            </span>
                                            <span class="text-base font-bold">
                                                {{
                                                    Number(
                                                        item.tarif_sewa_harian,
                                                    ) === 0
                                                        ? 'Gratis (Internal)'
                                                        : `${formatRupiah(item.tarif_sewa_harian)}/hari`
                                                }}
                                            </span>
                                        </div>
                                        <div
                                            class="mt-1 flex items-baseline justify-between gap-2 text-xs text-muted-foreground"
                                        >
                                            <span>Denda terlambat</span>
                                            <span>
                                                {{
                                                    formatRupiah(
                                                        item.denda_per_hari,
                                                    )
                                                }}/hari
                                            </span>
                                        </div>
                                    </div>
                                </CardContent>
                            </div>

                            <CardFooter class="gap-2 pt-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="shrink-0"
                                    @click="detailBarang = item"
                                >
                                    <Eye class="size-4" />
                                    Detail
                                </Button>

                                <Button
                                    v-if="item.stok_tersedia > 0"
                                    as-child
                                    size="sm"
                                    class="flex-1"
                                >
                                    <Link
                                        :href="rentActionHref(item.id_barang)"
                                    >
                                        Ajukan Sewa
                                        <ArrowRight class="size-3.5" />
                                    </Link>
                                </Button>
                                <Button
                                    v-else
                                    size="sm"
                                    variant="secondary"
                                    class="flex-1"
                                    disabled
                                >
                                    Stok Habis
                                </Button>
                            </CardFooter>
                        </Card>
                    </div>

                    <!-- Empty State -->
                    <Card v-if="barangs.data.length === 0" class="mt-6">
                        <CardContent
                            class="flex flex-col items-center justify-center gap-3 py-12 text-center"
                        >
                            <Search class="size-9 text-muted-foreground/60" />
                            <div>
                                <p class="font-semibold">
                                    Peralatan tidak ditemukan
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Coba ubah kata kunci pencarian atau pilih
                                    kategori lain.
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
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

            <!-- Section Cara Kerja -->
            <section
                id="cara-sewa"
                class="scroll-mt-16 border-t bg-muted/20 py-14 md:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <Badge variant="outline" class="mb-2">
                            Alur Transaksi
                        </Badge>
                        <h2
                            class="text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            Cara Menyewa di SewaAlat
                        </h2>
                        <p class="mt-2 text-sm text-muted-foreground">
                            Proses peminjaman cepat, terverifikasi QR Code, dan
                            terdokumentasi rapi.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div
                            v-for="item in steps"
                            :key="item.step"
                            class="rounded-xl border bg-card p-5 shadow-xs"
                        >
                            <span
                                class="inline-flex size-9 items-center justify-center rounded-lg bg-primary/10 font-mono text-sm font-bold text-primary"
                            >
                                {{ item.step }}
                            </span>
                            <h3 class="mt-4 text-base font-semibold">
                                {{ item.title }}
                            </h3>
                            <p
                                class="mt-1.5 text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ item.description }}
                            </p>
                        </div>
                    </div>

                    <!-- Bottom CTA Banner -->
                    <div
                        class="mt-12 flex flex-col items-center justify-between gap-4 rounded-2xl border bg-card p-6 text-center shadow-xs sm:flex-row sm:p-8 sm:text-left"
                    >
                        <div class="space-y-1">
                            <h3 class="text-lg font-bold sm:text-xl">
                                Siap mencoba seluruh alur Admin, Petugas &amp;
                                Penyewa?
                            </h3>
                            <p class="text-sm text-muted-foreground">
                                Masuk menggunakan akun demo 1-klik di halaman
                                login untuk mengeksplorasi QR Scanner, Cetak
                                Stiker PDF, dan Stock Opname.
                            </p>
                        </div>
                        <Button as-child size="lg" class="shrink-0">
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
        <footer class="border-t bg-background py-8">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-xs text-muted-foreground sm:flex-row sm:px-6 lg:px-8"
            >
                <div class="flex items-center gap-2">
                    <div
                        class="flex size-7 items-center justify-center rounded-md bg-primary text-primary-foreground"
                    >
                        <AppLogoIcon class="size-4 fill-current" />
                    </div>
                    <span class="font-semibold text-foreground">SEWAALAT</span>
                    <span>— Platform Manajemen Penyewaan &amp; Aset QR</span>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="#keunggulan" class="hover:text-foreground">
                        Keunggulan
                    </a>
                    <a href="#katalog" class="hover:text-foreground">
                        Katalog
                    </a>
                    <a href="#cara-sewa" class="hover:text-foreground">
                        Cara Sewa
                    </a>
                    <Link
                        :href="authUser ? dashboard() : login()"
                        class="font-medium text-foreground hover:underline"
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
            <DialogContent v-if="detailBarang" class="sm:max-w-lg">
                <DialogHeader>
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <Badge
                            v-if="detailBarang.kategori"
                            variant="secondary"
                            class="gap-1.5 font-mono text-xs"
                        >
                            <span
                                class="size-2 rounded-full"
                                :style="{
                                    backgroundColor:
                                        detailBarang.kategori.kode_warna,
                                }"
                            />
                            {{ detailBarang.kategori.kode_kategori }} ·
                            {{ detailBarang.kategori.nama_kategori }}
                        </Badge>
                        <Badge
                            :variant="
                                detailBarang.stok_tersedia > 0
                                    ? 'secondary'
                                    : 'destructive'
                            "
                            :class="
                                detailBarang.stok_tersedia > 0
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                    : ''
                            "
                        >
                            {{
                                detailBarang.stok_tersedia > 0
                                    ? `Tersedia ${detailBarang.stok_tersedia} dari ${detailBarang.stok_total} unit`
                                    : 'Stok Habis'
                            }}
                        </Badge>
                    </div>
                    <DialogTitle class="text-xl">
                        {{ detailBarang.nama_barang }}
                    </DialogTitle>
                    <DialogDescription v-if="detailBarang.merk_model">
                        {{ detailBarang.merk_model }}
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 text-sm">
                    <p
                        v-if="detailBarang.deskripsi"
                        class="leading-relaxed text-muted-foreground"
                    >
                        {{ detailBarang.deskripsi }}
                    </p>

                    <div
                        class="grid grid-cols-2 gap-3 rounded-xl border bg-muted/30 p-4"
                    >
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Tarif Sewa Harian
                            </p>
                            <p class="mt-0.5 text-base font-bold">
                                {{
                                    Number(detailBarang.tarif_sewa_harian) === 0
                                        ? 'Gratis (Internal)'
                                        : `${formatRupiah(detailBarang.tarif_sewa_harian)} / hari`
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Denda Keterlambatan
                            </p>
                            <p class="mt-0.5 text-base font-semibold">
                                {{ formatRupiah(detailBarang.denda_per_hari) }}
                                / hari
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs text-muted-foreground">
                        <div class="flex items-center gap-2">
                            <Tag class="size-4 shrink-0" />
                            <span>
                                Sistem Pelabelan:
                                <strong class="text-foreground">{{
                                    labelPelabelan(detailBarang.tipe_pelabelan)
                                }}</strong>
                            </span>
                        </div>
                        <div
                            v-if="detailBarang.barcode_pabrik"
                            class="flex items-center gap-2"
                        >
                            <Barcode class="size-4 shrink-0" />
                            <span>
                                Barcode Pabrik (EAN/UPC):
                                <strong class="font-mono text-foreground">{{
                                    detailBarang.barcode_pabrik
                                }}</strong>
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <ShieldCheck class="size-4 shrink-0" />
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
                        @click="detailBarang = null"
                    >
                        Tutup
                    </Button>
                    <Button v-if="detailBarang.stok_tersedia > 0" as-child>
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
