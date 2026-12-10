<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Banknote,
    Calculator,
    CheckCircle2,
    CreditCard,
    Info,
    Layers,
    Loader2,
    Minus,
    PackagePlus,
    Plus,
    QrCode,
    ShoppingCart,
    Trash2,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRentalCart } from '@/composables/useRentalCart';
import { dashboard } from '@/routes';
import { ketersediaan } from '@/routes/katalog';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import { create, store } from '@/routes/penyewa/penyewaan';
import { formatRupiah } from '@/utils/format';

type BarangOption = {
    id_barang: number;
    nama_barang: string;
    merk_model: string | null;
    tipe_pelabelan: string;
    tarif_sewa_harian: string;
    denda_per_hari: string;
    stok_total: number;
    stok_tersedia: number;
    kategori: {
        kode_kategori: string;
        nama_kategori: string;
        kode_warna: string;
    } | null;
};

type PaketOption = {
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
            denda_per_hari: string;
            stok_tersedia: number;
        } | null;
    }[];
};

const props = withDefaults(
    defineProps<{
        barangs: BarangOption[];
        paketBundlings?: PaketOption[];
        selectedBarangId: number | null;
        selectedPaketId?: number | null;
        quota: {
            active: number;
            max: number;
        };
        today: string;
    }>(),
    {
        paketBundlings: () => [],
        selectedPaketId: null,
    },
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Keranjang & Checkout Sewa', href: create() },
        ],
    },
});

const page = usePage();
const appSettings = computed(() => page.props.appSettings);

const {
    cartItems,
    cartPakets,
    isEmpty,
    addBarang,
    updateBarangQty,
    removeBarang,
    addPaket,
    updatePaketQty,
    removePaket,
    clearCart,
} = useRentalCart();

onMounted(() => {
    if (props.selectedBarangId) {
        const found = props.barangs.find(
            (b) => b.id_barang === props.selectedBarangId,
        );
        if (
            found &&
            !cartItems.value.some((i) => i.barang_id === found.id_barang)
        ) {
            addBarang({
                barang_id: found.id_barang,
                nama_barang: found.nama_barang,
                tarif_sewa_harian: Number(found.tarif_sewa_harian),
                denda_per_hari: Number(found.denda_per_hari),
                stok_tersedia: found.stok_tersedia,
                kode_warna: found.kategori?.kode_warna ?? null,
            });
        }
    }

    if (props.selectedPaketId) {
        const foundPaket = props.paketBundlings.find(
            (p) => p.id_paket === props.selectedPaketId,
        );
        if (
            foundPaket &&
            !cartPakets.value.some(
                (p) => p.paket_bundling_id === foundPaket.id_paket,
            )
        ) {
            addPaket({
                paket_bundling_id: foundPaket.id_paket,
                nama_paket: foundPaket.nama_paket,
                harga_paket_per_hari: Number(foundPaket.harga_paket_per_hari),
                items_summary: foundPaket.items
                    .map(
                        (i) => `${i.barang?.nama_barang ?? '-'} (×${i.jumlah})`,
                    )
                    .join(', '),
            });
        }
    }
});

const quickBarangId = ref<number | string>(props.barangs[0]?.id_barang ?? '');
const quickPaketId = ref<number | string>(
    props.paketBundlings[0]?.id_paket ?? '',
);

function handleQuickAddBarang(): void {
    const found = props.barangs.find(
        (b) => b.id_barang === Number(quickBarangId.value),
    );
    if (!found) {
        return;
    }
    addBarang({
        barang_id: found.id_barang,
        nama_barang: found.nama_barang,
        tarif_sewa_harian: Number(found.tarif_sewa_harian),
        denda_per_hari: Number(found.denda_per_hari),
        stok_tersedia: found.stok_tersedia,
        kode_warna: found.kategori?.kode_warna ?? null,
    });
}

function handleQuickAddPaket(): void {
    const found = props.paketBundlings.find(
        (p) => p.id_paket === Number(quickPaketId.value),
    );
    if (!found) {
        return;
    }
    addPaket({
        paket_bundling_id: found.id_paket,
        nama_paket: found.nama_paket,
        harga_paket_per_hari: Number(found.harga_paket_per_hari),
        items_summary: found.items
            .map((i) => `${i.barang?.nama_barang ?? '-'} (×${i.jumlah})`)
            .join(', '),
    });
}

const form = useForm({
    items: [] as { barang_id: number; jumlah: number }[],
    pakets: [] as { paket_bundling_id: number; jumlah: number }[],
    tgl_sewa: props.today,
    tgl_kembali_rencana: props.today,
    metode_pembayaran: 'transfer' as 'tunai' | 'transfer' | 'qris',
    keperluan: '',
});

const durasiHari = computed<number>(() => {
    if (!form.tgl_sewa || !form.tgl_kembali_rencana) {
        return 1;
    }

    const start = new Date(`${form.tgl_sewa}T00:00:00`);
    const end = new Date(`${form.tgl_kembali_rencana}T00:00:00`);
    const diffDays = Math.round(
        (end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24),
    );

    return Math.max(1, Number.isNaN(diffDays) ? 1 : diffDays);
});

const estimasiTotal = computed<number>(() => {
    const itemsSum = cartItems.value.reduce(
        (sum, item) =>
            sum + item.tarif_sewa_harian * item.jumlah * durasiHari.value,
        0,
    );
    const paketsSum = cartPakets.value.reduce(
        (sum, p) => sum + p.harga_paket_per_hari * p.jumlah * durasiHari.value,
        0,
    );

    return itemsSum + paketsSum;
});

const quotaReached = computed(() => props.quota.active >= props.quota.max);

// Real-time date-range availability check across all barang in cart
const availabilityByBarang = ref<Record<number, number>>({});
const checkingAvailability = ref(false);

const involvedBarangIds = computed<number[]>(() => {
    const ids = new Set<number>();
    for (const item of cartItems.value) {
        ids.add(item.barang_id);
    }
    for (const p of cartPakets.value) {
        const paketObj = props.paketBundlings.find(
            (pk) => pk.id_paket === p.paket_bundling_id,
        );
        if (paketObj) {
            for (const pi of paketObj.items) {
                ids.add(pi.barang_id);
            }
        }
    }
    return Array.from(ids);
});

const requestedQtyByBarang = computed<Record<number, number>>(() => {
    const map: Record<number, number> = {};
    for (const item of cartItems.value) {
        map[item.barang_id] = (map[item.barang_id] ?? 0) + item.jumlah;
    }
    for (const p of cartPakets.value) {
        const paketObj = props.paketBundlings.find(
            (pk) => pk.id_paket === p.paket_bundling_id,
        );
        if (paketObj) {
            for (const pi of paketObj.items) {
                map[pi.barang_id] =
                    (map[pi.barang_id] ?? 0) + pi.jumlah * p.jumlah;
            }
        }
    }
    return map;
});

async function refreshDateAvailability(): Promise<void> {
    if (
        !form.tgl_sewa ||
        !form.tgl_kembali_rencana ||
        involvedBarangIds.value.length === 0
    ) {
        availabilityByBarang.value = {};
        return;
    }

    if (form.tgl_kembali_rencana < form.tgl_sewa) {
        form.tgl_kembali_rencana = form.tgl_sewa;
    }

    checkingAvailability.value = true;
    try {
        const entries = await Promise.all(
            involvedBarangIds.value.map(async (barangId) => {
                const url = ketersediaan.url(barangId, {
                    query: {
                        tgl_mulai: form.tgl_sewa,
                        tgl_selesai: form.tgl_kembali_rencana,
                    },
                });
                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) {
                    return [barangId, 0] as const;
                }
                const data = (await res.json()) as { available_qty?: number };
                return [barangId, data.available_qty ?? 0] as const;
            }),
        );

        const next: Record<number, number> = {};
        for (const [id, qty] of entries) {
            next[id] = qty;
        }
        availabilityByBarang.value = next;
    } finally {
        checkingAvailability.value = false;
    }
}

watch(
    () => [
        form.tgl_sewa,
        form.tgl_kembali_rencana,
        involvedBarangIds.value.join(','),
    ],
    () => {
        void refreshDateAvailability();
    },
    { immediate: true },
);

const availabilityConflicts = computed<string[]>(() => {
    const conflicts: string[] = [];
    for (const [idStr, reqQty] of Object.entries(requestedQtyByBarang.value)) {
        const id = Number(idStr);
        if (!(id in availabilityByBarang.value)) {
            continue;
        }
        const avail = availabilityByBarang.value[id];
        if (reqQty > avail) {
            const b = props.barangs.find((x) => x.id_barang === id);
            conflicts.push(
                `${b?.nama_barang ?? `Barang #${id}`}: tersedia ${avail} unit pada tanggal dipilih (diminta ${reqQty}).`,
            );
        }
    }
    return conflicts;
});

function submit(): void {
    form.items = cartItems.value.map((i) => ({
        barang_id: i.barang_id,
        jumlah: i.jumlah,
    }));
    form.pakets = cartPakets.value.map((p) => ({
        paket_bundling_id: p.paket_bundling_id,
        jumlah: p.jumlah,
    }));

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            clearCart();
        },
    });
}
</script>

<template>
    <div class="flex flex-1 flex-col gap-6">
        <Head title="Keranjang & Checkout Sewa" />

        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Keranjang Sewa &amp; Checkout
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Sewa beberapa alat &amp; paket bundling dalam 1 transaksi
                    dengan pengecekan jadwal anti-bentrok otomatis.
                </p>
            </div>
            <Button as-child variant="outline" size="sm" class="self-start">
                <Link :href="katalogIndex()">
                    <ArrowLeft class="size-4" />
                    Tambah dari Katalog
                </Link>
            </Button>
        </div>

        <!-- Blacklist Warning -->
        <div
            v-if="
                page.props.auth.user?.is_blacklisted ||
                (form.errors as Record<string, string>).blacklist
            "
            class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-700"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-rose-600" />
            <span>
                {{
                    (form.errors as Record<string, string>).blacklist ||
                    `Akun Anda sedang ditangguhkan / masuk daftar hitam (${page.props.auth.user?.blacklist_alasan || 'hubungi admin'}) sehingga tidak dapat mengajukan penyewaan baru.`
                }}
            </span>
        </div>

        <!-- KYC Required Warning -->
        <div
            v-if="
                (appSettings?.require_kyc_for_rental &&
                    page.props.auth.user?.kyc_status !== 'terverifikasi') ||
                (form.errors as Record<string, string>).kyc
            "
            class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-800"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-amber-600" />
            <span>
                {{
                    (form.errors as Record<string, string>).kyc ||
                    'Toko mewajibkan verifikasi identitas (KYC) berstatus Terverifikasi sebelum checkout. Lengkapi KYC pada halaman Profil Anda.'
                }}
            </span>
        </div>

        <!-- Quota Reached Warning -->
        <div
            v-if="quotaReached"
            class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-700"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-rose-600" />
            <span>
                Kuota transaksi aktif Anda sudah penuh ({{ quota.active }}/{{
                    quota.max
                }}). Selesaikan pengembalian alat terlebih dahulu sebelum
                mengajukan transaksi baru.
            </span>
        </div>

        <!-- 2-Column Desktop Layout -->
        <div class="grid items-start gap-6 lg:grid-cols-12">
            <!-- Left Column: Cart Items, Date Picker, Payment Method -->
            <div class="space-y-5 lg:col-span-7">
                <!-- Cart Items Card -->
                <section
                    class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
                >
                    <div
                        class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3"
                    >
                        <div class="flex items-center gap-2">
                            <ShoppingCart class="size-4 text-blue-600" />
                            <h2 class="text-base font-semibold text-slate-900">
                                Daftar Alat &amp; Paket di Keranjang
                            </h2>
                        </div>
                        <button
                            v-if="!isEmpty"
                            type="button"
                            class="text-xs font-medium text-rose-600 hover:underline"
                            @click="clearCart"
                        >
                            Kosongkan
                        </button>
                    </div>

                    <!-- Quick Add Item Controls -->
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <div class="flex gap-1.5">
                            <select
                                v-model="quickBarangId"
                                class="flex h-9 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option
                                    v-for="b in barangs"
                                    :key="b.id_barang"
                                    :value="b.id_barang"
                                >
                                    {{ b.nama_barang }} ({{
                                        formatRupiah(b.tarif_sewa_harian)
                                    }}/hr)
                                </option>
                            </select>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="handleQuickAddBarang"
                            >
                                <Plus class="size-3.5" />
                                Alat
                            </Button>
                        </div>

                        <div
                            v-if="paketBundlings.length > 0"
                            class="flex gap-1.5"
                        >
                            <select
                                v-model="quickPaketId"
                                class="flex h-9 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option
                                    v-for="p in paketBundlings"
                                    :key="p.id_paket"
                                    :value="p.id_paket"
                                >
                                    {{ p.nama_paket }} ({{
                                        formatRupiah(p.harga_paket_per_hari)
                                    }}/hr)
                                </option>
                            </select>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="handleQuickAddPaket"
                            >
                                <Layers class="size-3.5" />
                                Paket
                            </Button>
                        </div>
                    </div>

                    <!-- Cart List -->
                    <div v-if="!isEmpty" class="space-y-2.5">
                        <!-- Direct Barang Rows -->
                        <div
                            v-for="item in cartItems"
                            :key="`b-${item.barang_id}`"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3"
                        >
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-sm font-semibold text-slate-900"
                                >
                                    {{ item.nama_barang }}
                                </p>
                                <p class="text-xs text-slate-500 tabular-nums">
                                    <CurrencyText
                                        :amount="item.tarif_sewa_harian"
                                        suffix="/hari"
                                    />
                                    <span
                                        v-if="
                                            item.barang_id in
                                            availabilityByBarang
                                        "
                                        class="ml-2 font-semibold"
                                        :class="
                                            availabilityByBarang[
                                                item.barang_id
                                            ] >= item.jumlah
                                                ? 'text-emerald-700'
                                                : 'text-rose-600'
                                        "
                                    >
                                        · Tersedia tgl ini:
                                        {{
                                            availabilityByBarang[item.barang_id]
                                        }}
                                        unit
                                    </span>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="outline"
                                    @click="
                                        updateBarangQty(
                                            item.barang_id,
                                            item.jumlah - 1,
                                        )
                                    "
                                >
                                    <Minus class="size-3.5" />
                                </Button>
                                <span
                                    class="w-8 text-center font-mono text-sm font-bold text-slate-900 tabular-nums"
                                >
                                    {{ item.jumlah }}
                                </span>
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="outline"
                                    @click="
                                        updateBarangQty(
                                            item.barang_id,
                                            item.jumlah + 1,
                                        )
                                    "
                                >
                                    <Plus class="size-3.5" />
                                </Button>
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="ghost"
                                    class="text-rose-600 hover:bg-rose-50"
                                    @click="removeBarang(item.barang_id)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </div>

                        <!-- Bundling Package Rows -->
                        <div
                            v-for="paket in cartPakets"
                            :key="`p-${paket.paket_bundling_id}`"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50/50 p-3"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <Layers class="size-3.5 text-blue-600" />
                                    <p
                                        class="truncate text-sm font-semibold text-slate-900"
                                    >
                                        {{ paket.nama_paket }}
                                    </p>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-600">
                                    {{ paket.items_summary }}
                                </p>
                                <p
                                    class="mt-0.5 text-xs font-semibold text-blue-700 tabular-nums"
                                >
                                    <CurrencyText
                                        :amount="paket.harga_paket_per_hari"
                                        suffix="/hari"
                                    />
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="outline"
                                    @click="
                                        updatePaketQty(
                                            paket.paket_bundling_id,
                                            paket.jumlah - 1,
                                        )
                                    "
                                >
                                    <Minus class="size-3.5" />
                                </Button>
                                <span
                                    class="w-8 text-center font-mono text-sm font-bold text-slate-900 tabular-nums"
                                >
                                    {{ paket.jumlah }}
                                </span>
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="outline"
                                    @click="
                                        updatePaketQty(
                                            paket.paket_bundling_id,
                                            paket.jumlah + 1,
                                        )
                                    "
                                >
                                    <Plus class="size-3.5" />
                                </Button>
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="ghost"
                                    class="text-rose-600 hover:bg-rose-50"
                                    @click="
                                        removePaket(paket.paket_bundling_id)
                                    "
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-xs text-slate-500"
                    >
                        Keranjang masih kosong. Pilih alat atau paket bundling
                        di atas untuk memulai penyewaan.
                    </div>

                    <InputError :message="form.errors.items" />
                    <InputError :message="form.errors.pakets" />
                    <InputError
                        :message="
                            (form.errors as Record<string, string>).jumlah_sewa
                        "
                    />
                </section>

                <!-- Schedule, Payment Method & Notes Form -->
                <form
                    @submit.prevent="submit"
                    class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
                >
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">
                            Jadwal Sewa &amp; Metode Pembayaran
                        </h2>
                        <p class="text-xs text-slate-500">
                            Sistem otomatis mengecek irisan jadwal aktif untuk
                            mencegah bentrok booking.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="sewa-tgl-mulai">Tanggal Mulai</Label>
                            <Input
                                id="sewa-tgl-mulai"
                                v-model="form.tgl_sewa"
                                type="date"
                                required
                                :disabled="quotaReached"
                                class="h-10 tabular-nums"
                            />
                            <InputError :message="form.errors.tgl_sewa" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="sewa-tgl-kembali"
                                >Tanggal Kembali Rencana</Label
                            >
                            <Input
                                id="sewa-tgl-kembali"
                                v-model="form.tgl_kembali_rencana"
                                type="date"
                                :min="form.tgl_sewa"
                                required
                                :disabled="quotaReached"
                                class="h-10 tabular-nums"
                            />
                            <InputError
                                :message="form.errors.tgl_kembali_rencana"
                            />
                        </div>
                    </div>

                    <!-- Real-Time Anti-Overlap Status Banner -->
                    <div
                        v-if="!isEmpty"
                        class="rounded-xl border px-3.5 py-2.5 text-xs"
                        :class="
                            checkingAvailability
                                ? 'border-blue-200 bg-blue-50 text-blue-700'
                                : availabilityConflicts.length > 0
                                  ? 'border-rose-200 bg-rose-50 text-rose-700'
                                  : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                        "
                    >
                        <div
                            v-if="checkingAvailability"
                            class="flex items-center gap-2 font-medium"
                        >
                            <Loader2 class="size-3.5 animate-spin" />
                            <span>Memeriksa ketersediaan jadwal...</span>
                        </div>
                        <div
                            v-else-if="availabilityConflicts.length > 0"
                            class="space-y-1"
                        >
                            <p class="flex items-center gap-1.5 font-semibold">
                                <AlertCircle class="size-4 shrink-0" />
                                Bentrok Jadwal / Stok Tidak Mencukupi:
                            </p>
                            <ul class="list-disc pl-5">
                                <li
                                    v-for="msg in availabilityConflicts"
                                    :key="msg"
                                >
                                    {{ msg }}
                                </li>
                            </ul>
                        </div>
                        <div
                            v-else
                            class="flex items-center gap-1.5 font-semibold"
                        >
                            <CheckCircle2 class="size-4 shrink-0" />
                            <span
                                >Semua item tersedia pada rentang tanggal yang
                                dipilih!</span
                            >
                        </div>
                    </div>

                    <!-- Payment Method Selector -->
                    <div class="space-y-2">
                        <Label>Metode Pembayaran</Label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                class="flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-xl border p-2.5 text-xs font-semibold transition"
                                :class="
                                    form.metode_pembayaran === 'transfer'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-500/20'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                "
                                @click="form.metode_pembayaran = 'transfer'"
                            >
                                <CreditCard class="size-4" />
                                <span>Transfer Bank</span>
                            </button>
                            <button
                                type="button"
                                class="flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-xl border p-2.5 text-xs font-semibold transition"
                                :class="
                                    form.metode_pembayaran === 'qris'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-500/20'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                "
                                @click="form.metode_pembayaran = 'qris'"
                            >
                                <QrCode class="size-4" />
                                <span>QRIS Toko</span>
                            </button>
                            <button
                                type="button"
                                class="flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-xl border p-2.5 text-xs font-semibold transition"
                                :class="
                                    form.metode_pembayaran === 'tunai'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-500/20'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                "
                                @click="form.metode_pembayaran = 'tunai'"
                            >
                                <Banknote class="size-4" />
                                <span>Tunai di Gudang</span>
                            </button>
                        </div>

                        <!-- Dynamic Bank / QRIS Payment Instruction from Store Settings -->
                        <div
                            v-if="form.metode_pembayaran === 'transfer'"
                            class="rounded-xl border border-blue-200 bg-blue-50/60 p-3.5 text-xs text-slate-700"
                        >
                            <p class="font-semibold text-blue-800">
                                Instruksi Transfer Bank ({{
                                    appSettings?.nama_bank || 'Bank'
                                }})
                            </p>
                            <p
                                class="mt-1 font-mono text-sm font-bold text-slate-900"
                            >
                                {{ appSettings?.nomor_rekening || '-' }}
                            </p>
                            <p class="text-slate-600">
                                a.n.
                                <strong>{{
                                    appSettings?.atas_nama_rekening || '-'
                                }}</strong>
                            </p>
                            <p class="mt-1.5 text-[11px] text-slate-500">
                                Setelah checkout, unggah foto bukti transfer
                                melalui halaman <strong>Penyewaan Saya</strong>.
                            </p>
                        </div>

                        <div
                            v-else-if="form.metode_pembayaran === 'qris'"
                            class="flex flex-wrap items-center gap-3 rounded-xl border border-blue-200 bg-blue-50/60 p-3.5 text-xs text-slate-700"
                        >
                            <img
                                v-if="appSettings?.qris_url"
                                :src="appSettings.qris_url"
                                alt="QRIS Pembayaran Toko"
                                class="size-24 rounded-lg border border-slate-200 bg-white object-contain p-1"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-blue-800">
                                    Pembayaran QRIS {{ appSettings?.nama_toko }}
                                </p>
                                <p class="mt-1 text-slate-600">
                                    Pindai QRIS toko lalu unggah bukti bayar di
                                    halaman <strong>Penyewaan Saya</strong> agar
                                    segera diverifikasi petugas.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="sewa-keperluan"
                            >Keperluan / Catatan Proyek</Label
                        >
                        <textarea
                            id="sewa-keperluan"
                            v-model="form.keperluan"
                            rows="3"
                            required
                            :disabled="quotaReached"
                            placeholder="Jelaskan keperluan penggunaan alat (misal: Liputan Seminar, Produksi Video)"
                            class="flex min-h-24 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 disabled:opacity-50"
                        />
                        <InputError :message="form.errors.keperluan" />
                    </div>

                    <InputError
                        :message="(form.errors as Record<string, string>).kuota"
                    />

                    <div
                        class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4"
                    >
                        <Button as-child variant="outline">
                            <Link :href="katalogIndex()">Batal</Link>
                        </Button>
                        <Button
                            type="submit"
                            class="bg-blue-600 px-5 font-semibold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                            :disabled="
                                form.processing ||
                                quotaReached ||
                                isEmpty ||
                                availabilityConflicts.length > 0
                            "
                        >
                            <PackagePlus class="size-4" />
                            {{
                                form.processing
                                    ? 'Memproses Checkout...'
                                    : 'Checkout & Kirim Pengajuan'
                            }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Right Column: Sticky Cost Summary -->
            <aside
                class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm lg:sticky lg:top-24 lg:col-span-5"
            >
                <div
                    class="flex items-center gap-2.5 border-b border-slate-100 pb-4"
                >
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <Calculator class="size-4.5" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Ringkasan Checkout
                        </h2>
                        <p class="text-xs text-slate-500">
                            Durasi sewa:
                            <strong class="text-slate-800 tabular-nums"
                                >{{ durasiHari }} hari</strong
                            >
                        </p>
                    </div>
                </div>

                <div v-if="!isEmpty" class="mt-4 space-y-4">
                    <dl class="space-y-2 text-xs">
                        <div
                            v-for="item in cartItems"
                            :key="`sum-b-${item.barang_id}`"
                            class="flex items-start justify-between gap-2"
                        >
                            <dt class="text-slate-600">
                                {{ item.nama_barang }}
                                <span class="text-slate-400 tabular-nums"
                                    >(×{{ item.jumlah }} ·
                                    {{ durasiHari }}hr)</span
                                >
                            </dt>
                            <dd
                                class="shrink-0 font-semibold text-slate-900 tabular-nums"
                            >
                                <CurrencyText
                                    :amount="
                                        item.tarif_sewa_harian *
                                        item.jumlah *
                                        durasiHari
                                    "
                                />
                            </dd>
                        </div>

                        <div
                            v-for="p in cartPakets"
                            :key="`sum-p-${p.paket_bundling_id}`"
                            class="flex items-start justify-between gap-2"
                        >
                            <dt class="text-blue-700">
                                [Paket] {{ p.nama_paket }}
                                <span class="text-slate-400 tabular-nums"
                                    >(×{{ p.jumlah }} ·
                                    {{ durasiHari }}hr)</span
                                >
                            </dt>
                            <dd
                                class="shrink-0 font-semibold text-blue-700 tabular-nums"
                            >
                                <CurrencyText
                                    :amount="
                                        p.harga_paket_per_hari *
                                        p.jumlah *
                                        durasiHari
                                    "
                                />
                            </dd>
                        </div>
                    </dl>

                    <div
                        class="rounded-xl border border-blue-200 bg-blue-50/70 p-4"
                    >
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-sm font-semibold text-slate-900">
                                Total Estimasi Sewa
                            </span>
                            <span
                                class="text-xl font-bold text-blue-700 tabular-nums"
                            >
                                <CurrencyText
                                    :amount="estimasiTotal"
                                    free-label="Gratis"
                                />
                            </span>
                        </div>
                    </div>

                    <div
                        class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5">
                                <Info class="size-3.5 text-blue-600" />
                                Kuota transaksi aktif
                            </span>
                            <StatusBadge
                                :status="
                                    quotaReached ? 'terlambat' : 'tersedia'
                                "
                                :label="`${quota.active} / ${quota.max} Aktif`"
                                :show-dot="false"
                            />
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500"
                >
                    Tambahkan minimal 1 alat atau paket bundling untuk melihat
                    rincian biaya.
                </div>
            </aside>
        </div>
    </div>
</template>
