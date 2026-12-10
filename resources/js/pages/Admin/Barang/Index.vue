<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Boxes,
    Camera,
    Compass,
    Eye,
    Headphones,
    Info,
    Laptop,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Trash2,
    UploadCloud,
    Wrench,
    X,
} from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { destroy, index, store, update } from '@/routes/admin/barang';

type KategoriOption = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
};

type TipePelabelan = 'unit' | 'boks' | 'bendera';

type BarangRow = {
    id_barang: number;
    id_kategori: number;
    nama_barang: string;
    barcode_pabrik: string | null;
    merk_model: string | null;
    tipe_pelabelan: TipePelabelan;
    tarif_sewa_harian: string;
    denda_per_hari: string;
    stok_total: number;
    stok_tersedia: number;
    deskripsi: string | null;
    kelengkapan_standar?: string[] | null;
    foto: string | null;
    foto_url: string | null;
    unit_barang_count: number;
    kategori: KategoriOption | null;
};

type PaginatedBarangs = {
    data: BarangRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    barangs: PaginatedBarangs;
    kategoris: KategoriOption[];
    filters: {
        search: string;
        id_kategori: string;
        tipe_pelabelan: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Katalog Barang', href: index() },
        ],
    },
});

const search = ref(props.filters.search);
const kategoriFilter = ref(props.filters.id_kategori);
const tipeFilter = ref(props.filters.tipe_pelabelan);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            id_kategori: kategoriFilter.value || undefined,
            tipe_pelabelan: tipeFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    kategoriFilter.value = '';
    tipeFilter.value = '';
    applyFilters();
}

const detailBarang = ref<BarangRow | null>(null);
const detailImageError = ref(false);
const failedThumbIds = ref<Record<number, boolean>>({});

watch(detailBarang, () => {
    detailImageError.value = false;
});

watch(
    () => props.barangs.data,
    () => {
        failedThumbIds.value = {};
    },
);
const isFormOpen = ref(false);
const editingBarang = ref<BarangRow | null>(null);
const previewPhotoUrl = ref<string | null>(null);
const localBlobUrl = ref<string | null>(null);
const isDragging = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);

function revokeLocalBlob(): void {
    if (localBlobUrl.value) {
        URL.revokeObjectURL(localBlobUrl.value);
        localBlobUrl.value = null;
    }
}

onBeforeUnmount(() => {
    revokeLocalBlob();
});

const form = useForm({
    id_kategori: '' as string | number,
    nama_barang: '',
    barcode_pabrik: '',
    merk_model: '',
    tipe_pelabelan: 'unit' as TipePelabelan,
    tarif_sewa_harian: '0',
    denda_per_hari: '5000',
    stok_total: 0,
    stok_tersedia: 0,
    deskripsi: '',
    kelengkapan_standar: [] as string[],
    foto: null as File | null,
    hapus_foto: false,
});

const newChecklistItem = ref('');

function addChecklistItem(): void {
    const label = newChecklistItem.value.trim();
    if (!label) {
        return;
    }
    if (!form.kelengkapan_standar.includes(label)) {
        form.kelengkapan_standar.push(label);
    }
    newChecklistItem.value = '';
}

function removeChecklistItem(indexToRemove: number): void {
    form.kelengkapan_standar.splice(indexToRemove, 1);
}

function openCreateModal(): void {
    revokeLocalBlob();
    editingBarang.value = null;
    previewPhotoUrl.value = null;
    form.reset();
    form.clearErrors();
    form.id_kategori = props.kategoris[0]?.id_kategori ?? '';
    form.tipe_pelabelan = 'unit';
    form.tarif_sewa_harian = '0';
    form.denda_per_hari = '5000';
    form.stok_total = 0;
    form.stok_tersedia = 0;
    form.kelengkapan_standar = [];
    newChecklistItem.value = '';
    form.foto = null;
    form.hapus_foto = false;
    isFormOpen.value = true;
}

function openEditModal(barang: BarangRow): void {
    revokeLocalBlob();
    editingBarang.value = barang;
    form.clearErrors();
    form.id_kategori = barang.id_kategori;
    form.nama_barang = barang.nama_barang;
    form.barcode_pabrik = barang.barcode_pabrik ?? '';
    form.merk_model = barang.merk_model ?? '';
    form.tipe_pelabelan = barang.tipe_pelabelan;
    form.tarif_sewa_harian = String(Number(barang.tarif_sewa_harian));
    form.denda_per_hari = String(Number(barang.denda_per_hari));
    form.stok_total = barang.stok_total;
    form.stok_tersedia = barang.stok_tersedia;
    form.deskripsi = barang.deskripsi ?? '';
    form.kelengkapan_standar = Array.isArray(barang.kelengkapan_standar)
        ? [...barang.kelengkapan_standar]
        : [];
    newChecklistItem.value = '';
    form.foto = null;
    form.hapus_foto = false;
    previewPhotoUrl.value = barang.foto_url;
    isFormOpen.value = true;
}

function setSelectedFile(file: File | null): void {
    revokeLocalBlob();
    form.foto = file;

    if (file) {
        form.hapus_foto = false;
        localBlobUrl.value = URL.createObjectURL(file);
        previewPhotoUrl.value = localBlobUrl.value;
    } else if (!form.hapus_foto) {
        previewPhotoUrl.value = editingBarang.value?.foto_url ?? null;
    }
}

function handleFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    setSelectedFile(file);
}

function handleDrop(event: DragEvent): void {
    isDragging.value = false;
    const file = event.dataTransfer?.files?.[0] ?? null;
    if (file) {
        setSelectedFile(file);
    }
}

function handleRemovePhoto(): void {
    revokeLocalBlob();
    form.foto = null;
    previewPhotoUrl.value = null;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
    if (editingBarang.value?.foto_url) {
        form.hapus_foto = true;
    }
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function submitForm(): void {
    if (editingBarang.value) {
        const targetId = editingBarang.value.id_barang;
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(update.url(targetId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                isFormOpen.value = false;
                revokeLocalBlob();
            },
        });
        return;
    }

    form.post(store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isFormOpen.value = false;
            form.reset();
            revokeLocalBlob();
        },
    });
}

const deletingBarang = ref<BarangRow | null>(null);
const isDeleting = ref(false);

function executeDelete(): void {
    if (!deletingBarang.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(destroy.url(deletingBarang.value.id_barang), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingBarang.value = null;
        },
    });
}

function labelTipe(tipe: TipePelabelan): string {
    switch (tipe) {
        case 'unit':
            return 'Per Unit';
        case 'bendera':
            return 'Label Bendera';
        case 'boks':
            return 'Per Boks';
    }
}

function tipeBadgeClass(tipe: TipePelabelan): string {
    switch (tipe) {
        case 'unit':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        case 'bendera':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        case 'boks':
            return 'border-amber-200 bg-amber-50 text-amber-800';
    }
}

function categoryIcon(kode?: string | null) {
    const code = kode?.toUpperCase() ?? '';
    if (code.startsWith('CAM')) {
        return Camera;
    }
    if (code.startsWith('AUD')) {
        return Headphones;
    }
    if (code.startsWith('TLS')) {
        return Wrench;
    }
    if (code.startsWith('OUT')) {
        return Compass;
    }
    if (code.startsWith('IT')) {
        return Laptop;
    }
    return Boxes;
}
</script>

<template>
    <Head title="Katalog Barang" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Katalog Master Barang
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola foto produk, barcode pabrik (EAN/UPC), tipe
                    pelabelan, tarif sewa harian, dan denda keterlambatan.
                </p>
            </div>
            <Button
                class="bg-blue-600 text-white hover:bg-blue-700"
                @click="openCreateModal"
            >
                <Plus class="size-4" />
                Tambah Barang
            </Button>
        </div>

        <!-- Filter Toolbar Card -->
        <div
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form
                @submit.prevent="applyFilters"
                class="grid gap-3 md:grid-cols-12"
            >
                <div class="relative md:col-span-5">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari nama barang, merk, atau barcode pabrik..."
                        class="border-slate-200 bg-slate-50/70 pl-9 focus-visible:bg-white"
                    />
                </div>
                <select
                    v-model="kategoriFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-3"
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
                <select
                    v-model="tipeFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-2"
                    @change="applyFilters"
                >
                    <option value="">Semua Tipe</option>
                    <option value="unit">Per Unit</option>
                    <option value="bendera">Label Bendera</option>
                    <option value="boks">Per Boks</option>
                </select>
                <div class="flex gap-2 md:col-span-2">
                    <Button
                        type="submit"
                        variant="outline"
                        class="flex-1 border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        Filter
                    </Button>
                    <Button
                        v-if="search || kategoriFilter || tipeFilter"
                        type="button"
                        variant="ghost"
                        class="text-slate-500 hover:text-slate-900"
                        @click="resetFilters"
                    >
                        Reset
                    </Button>
                </div>
            </form>
        </div>

        <!-- Table Panel -->
        <div
            class="min-w-0 rounded-xl border border-slate-200 bg-white shadow-2xs"
        >
            <div
                class="flex flex-col justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Daftar Katalog Alat
                    </h2>
                    <p class="text-xs text-slate-500">
                        Stok tipe <strong>Per Unit</strong> dan
                        <strong>Label Bendera</strong> disinkronkan otomatis
                        dari Unit Fisik.
                    </p>
                </div>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    Total {{ barangs.total }} barang
                </span>
            </div>

            <div class="w-full overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Barang &amp; Merk</th>
                            <th class="px-5 py-3 whitespace-nowrap">
                                Kategori
                            </th>
                            <th class="px-5 py-3 whitespace-nowrap">
                                Pelabelan &amp; Barcode
                            </th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">
                                Tarif Sewa / Hari
                            </th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">
                                Denda / Hari
                            </th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">
                                Stok
                            </th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="barang in barangs.data"
                            :key="barang.id_barang"
                            class="transition-colors duration-150 hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        class="group relative size-11 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 transition-all hover:ring-2 hover:ring-blue-500/40"
                                        title="Lihat detail & foto barang"
                                        @click="detailBarang = barang"
                                    >
                                        <img
                                            v-if="
                                                barang.foto_url &&
                                                !failedThumbIds[
                                                    barang.id_barang
                                                ]
                                            "
                                            :src="barang.foto_url"
                                            :alt="barang.nama_barang"
                                            loading="lazy"
                                            class="size-full object-cover transition-transform duration-200 group-hover:scale-105"
                                            @error="
                                                failedThumbIds[
                                                    barang.id_barang
                                                ] = true
                                            "
                                        />
                                        <div
                                            v-else
                                            class="flex size-full items-center justify-center"
                                            :style="{
                                                backgroundColor: `${barang.kategori?.kode_warna ?? '#2563EB'}18`,
                                            }"
                                        >
                                            <component
                                                :is="
                                                    categoryIcon(
                                                        barang.kategori
                                                            ?.kode_kategori,
                                                    )
                                                "
                                                class="size-5"
                                                :style="{
                                                    color:
                                                        barang.kategori
                                                            ?.kode_warna ??
                                                        '#2563EB',
                                                }"
                                            />
                                        </div>
                                    </button>
                                    <div class="min-w-0">
                                        <div
                                            class="font-semibold text-slate-900"
                                        >
                                            {{ barang.nama_barang }}
                                        </div>
                                        <div
                                            v-if="barang.merk_model"
                                            class="mt-0.5 text-xs text-slate-500"
                                        >
                                            {{ barang.merk_model }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <AssetCodeTag
                                    v-if="barang.kategori"
                                    :code="barang.kategori.kode_kategori"
                                    :color-hex="barang.kategori.kode_warna"
                                />
                                <span v-else class="text-xs text-slate-400"
                                    >-</span
                                >
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        tipeBadgeClass(barang.tipe_pelabelan)
                                    "
                                >
                                    {{ labelTipe(barang.tipe_pelabelan) }}
                                </span>
                                <div
                                    v-if="barang.barcode_pabrik"
                                    class="mt-1 font-mono text-[11px] tracking-wider text-slate-500"
                                >
                                    EAN: {{ barang.barcode_pabrik }}
                                </div>
                            </td>
                            <td
                                class="px-5 py-3.5 text-right font-semibold whitespace-nowrap text-slate-900"
                            >
                                <CurrencyText
                                    :amount="barang.tarif_sewa_harian"
                                    free-label="Gratis"
                                />
                            </td>
                            <td
                                class="px-5 py-3.5 text-right whitespace-nowrap text-slate-600"
                            >
                                <CurrencyText :amount="barang.denda_per_hari" />
                            </td>
                            <td
                                class="px-5 py-3.5 text-right whitespace-nowrap"
                            >
                                <div
                                    class="flex flex-col items-end gap-1 tabular-nums"
                                >
                                    <StatusBadge
                                        :status="
                                            barang.stok_tersedia > 0
                                                ? 'tersedia'
                                                : 'habis'
                                        "
                                        :label="`${barang.stok_tersedia} / ${barang.stok_total}`"
                                    />
                                </div>
                            </td>
                            <td
                                class="px-5 py-3.5 text-right whitespace-nowrap"
                            >
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Detail barang"
                                        @click="detailBarang = barang"
                                    >
                                        <Eye class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Edit barang"
                                        @click="openEditModal(barang)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        title="Hapus barang"
                                        @click="deletingBarang = barang"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="barangs.data.length === 0">
                            <td
                                colspan="7"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Tidak ada data barang yang sesuai filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 pb-4">
                <PaginationLinks
                    :links="barangs.links"
                    :from="barangs.from"
                    :to="barangs.to"
                    :total="barangs.total"
                />
            </div>
        </div>
    </div>

    <!-- Modal Detail Barang -->
    <Dialog
        :open="detailBarang !== null"
        @update:open="(open) => !open && (detailBarang = null)"
    >
        <DialogContent
            class="max-h-[90vh] overflow-y-auto border-slate-200 bg-white sm:max-w-lg"
        >
            <DialogHeader>
                <div class="flex flex-wrap items-center gap-2">
                    <AssetCodeTag
                        v-if="detailBarang?.kategori"
                        :code="detailBarang.kategori.kode_kategori"
                        :color-hex="detailBarang.kategori.kode_warna"
                    />
                    <StatusBadge
                        v-if="detailBarang"
                        :status="
                            detailBarang.stok_tersedia > 0
                                ? 'tersedia'
                                : 'habis'
                        "
                        :label="
                            detailBarang.stok_tersedia > 0
                                ? `Tersedia ${detailBarang.stok_tersedia} unit`
                                : 'Stok Habis'
                        "
                    />
                </div>
                <DialogTitle class="pt-1 text-slate-900">
                    {{ detailBarang?.nama_barang }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        detailBarang?.merk_model ||
                        'Informasi spesifikasi katalog dan tarif sewa.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="detailBarang" class="space-y-4 text-sm">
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
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div
                        class="rounded-xl border border-slate-200 bg-slate-50 p-3"
                    >
                        <p class="text-xs text-slate-500">Tarif Sewa Harian</p>
                        <p class="mt-1 text-base font-bold text-blue-700">
                            <CurrencyText
                                :amount="detailBarang.tarif_sewa_harian"
                                suffix="/hari"
                                free-label="Gratis"
                            />
                        </p>
                    </div>
                    <div
                        class="rounded-xl border border-slate-200 bg-slate-50 p-3"
                    >
                        <p class="text-xs text-slate-500">
                            Denda Keterlambatan
                        </p>
                        <p class="mt-1 text-base font-bold text-slate-900">
                            <CurrencyText
                                :amount="detailBarang.denda_per_hari"
                                suffix="/hari"
                            />
                        </p>
                    </div>
                </div>

                <dl
                    class="divide-y divide-slate-100 rounded-xl border border-slate-200"
                >
                    <div class="flex justify-between px-3.5 py-2.5">
                        <dt class="text-slate-500">Kategori</dt>
                        <dd class="font-medium text-slate-900">
                            {{ detailBarang.kategori?.nama_kategori ?? '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between px-3.5 py-2.5">
                        <dt class="text-slate-500">Tipe Pelabelan</dt>
                        <dd class="font-medium text-slate-900">
                            {{ labelTipe(detailBarang.tipe_pelabelan) }}
                        </dd>
                    </div>
                    <div class="flex justify-between px-3.5 py-2.5">
                        <dt class="text-slate-500">Barcode Pabrik</dt>
                        <dd
                            class="font-mono text-xs font-semibold tracking-wider text-slate-800"
                        >
                            {{ detailBarang.barcode_pabrik ?? '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between px-3.5 py-2.5">
                        <dt class="text-slate-500">Stok Tersedia / Total</dt>
                        <dd class="font-semibold text-slate-900 tabular-nums">
                            {{ detailBarang.stok_tersedia }} /
                            {{ detailBarang.stok_total }} ({{
                                detailBarang.unit_barang_count
                            }}
                            unit terdaftar)
                        </dd>
                    </div>
                </dl>

                <div
                    v-if="detailBarang.deskripsi"
                    class="rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                >
                    <p
                        class="text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        Deskripsi
                    </p>
                    <p class="mt-1 leading-relaxed text-slate-700">
                        {{ detailBarang.deskripsi }}
                    </p>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="detailBarang = null">
                    Tutup
                </Button>
                <Button
                    v-if="detailBarang"
                    class="bg-blue-600 text-white hover:bg-blue-700"
                    @click="
                        const target = detailBarang;
                        detailBarang = null;
                        openEditModal(target);
                    "
                >
                    <Pencil class="size-4" />
                    Edit Barang
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Modal Tambah / Edit Barang -->
    <Dialog
        :open="isFormOpen"
        @update:open="
            (open) => {
                isFormOpen = open;
                if (!open) revokeLocalBlob();
            }
        "
    >
        <DialogContent
            class="max-h-[90vh] overflow-y-auto border-slate-200 bg-white sm:max-w-lg"
        >
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingBarang
                            ? 'Edit Katalog Barang'
                            : 'Tambah Barang ke Katalog'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Masukkan foto produk, detail katalog, tarif sewa harian, dan
                    denda keterlambatan.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <!-- Photo Drag-and-Drop / Click Upload Dropzone -->
                <div class="grid gap-2">
                    <Label for="barang-foto">
                        Foto Produk (JPG/PNG/WEBP, maks 2MB)
                    </Label>
                    <div
                        class="relative rounded-xl border-2 border-dashed p-3.5 transition-all"
                        :class="
                            isDragging
                                ? 'border-blue-500 bg-blue-50/70'
                                : 'border-slate-200 bg-slate-50/70 hover:border-blue-400'
                        "
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop"
                    >
                        <input
                            id="barang-foto"
                            ref="fileInputRef"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            @change="handleFileChange"
                        />

                        <!-- Preview State -->
                        <div v-if="previewPhotoUrl" class="space-y-2.5">
                            <div
                                class="relative overflow-hidden rounded-lg border border-slate-200 bg-white"
                            >
                                <img
                                    :src="previewPhotoUrl"
                                    alt="Pratinjau foto barang"
                                    class="aspect-[16/10] w-full object-cover"
                                />
                            </div>
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 text-xs"
                            >
                                <div class="min-w-0 truncate text-slate-600">
                                    <span
                                        v-if="form.foto"
                                        class="font-medium text-slate-800"
                                    >
                                        {{ form.foto.name }}
                                        <span
                                            class="text-slate-500 tabular-nums"
                                        >
                                            ({{
                                                formatFileSize(form.foto.size)
                                            }})
                                        </span>
                                    </span>
                                    <span v-else class="text-slate-500">
                                        Foto saat ini tersimpan
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        class="h-8 text-xs"
                                        @click="fileInputRef?.click()"
                                    >
                                        <RefreshCw class="size-3.5" />
                                        Ganti
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        class="h-8 border-rose-200 text-xs text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        @click="handleRemovePhoto"
                                    >
                                        <X class="size-3.5" />
                                        Hapus
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <!-- Empty Dropzone State -->
                        <label
                            v-else
                            for="barang-foto"
                            class="flex cursor-pointer flex-col items-center justify-center gap-2 py-4 text-center"
                        >
                            <div
                                class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
                            >
                                <UploadCloud class="size-5" />
                            </div>
                            <div class="text-xs">
                                <p class="font-semibold text-slate-700">
                                    Seret &amp; lepas foto di sini, atau klik
                                    untuk memilih
                                </p>
                                <p class="mt-0.5 text-slate-500">
                                    Mendukung JPG, PNG, WEBP hingga 2 MB
                                </p>
                            </div>
                        </label>
                    </div>
                    <InputError :message="form.errors.foto" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="barang-kategori">Kategori</Label>
                        <select
                            id="barang-kategori"
                            v-model="form.id_kategori"
                            required
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option
                                v-for="kat in kategoris"
                                :key="kat.id_kategori"
                                :value="kat.id_kategori"
                            >
                                {{ kat.kode_kategori }} —
                                {{ kat.nama_kategori }}
                            </option>
                        </select>
                        <InputError :message="form.errors.id_kategori" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="barang-tipe">Tipe Pelabelan</Label>
                        <select
                            id="barang-tipe"
                            v-model="form.tipe_pelabelan"
                            required
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option value="unit">Per Unit (1 QR / Unit)</option>
                            <option value="bendera">
                                Label Bendera (Kabel/Adaptor)
                            </option>
                            <option value="boks">
                                Per Boks (Stok Agregat)
                            </option>
                        </select>
                        <InputError :message="form.errors.tipe_pelabelan" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="barang-nama">Nama Barang</Label>
                    <Input
                        id="barang-nama"
                        v-model="form.nama_barang"
                        placeholder="Contoh: Sony Alpha A7 IV Body"
                        required
                    />
                    <InputError :message="form.errors.nama_barang" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="barang-merk">Merk / Model</Label>
                        <Input
                            id="barang-merk"
                            v-model="form.merk_model"
                            placeholder="Opsional"
                        />
                        <InputError :message="form.errors.merk_model" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="barang-barcode"
                            >Barcode Pabrik (EAN/UPC)</Label
                        >
                        <Input
                            id="barang-barcode"
                            v-model="form.barcode_pabrik"
                            placeholder="Opsional"
                            class="font-mono tracking-wider"
                        />
                        <InputError :message="form.errors.barcode_pabrik" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="barang-tarif">Tarif Sewa Harian (Rp)</Label>
                        <Input
                            id="barang-tarif"
                            v-model="form.tarif_sewa_harian"
                            type="number"
                            min="0"
                            step="500"
                            class="tabular-nums"
                            required
                        />
                        <p class="text-xs text-slate-500">
                            Preview:
                            <CurrencyText
                                :amount="form.tarif_sewa_harian"
                                class="font-semibold text-slate-700"
                            />
                            (0 = gratis)
                        </p>
                        <InputError :message="form.errors.tarif_sewa_harian" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="barang-denda">Denda per Hari (Rp)</Label>
                        <Input
                            id="barang-denda"
                            v-model="form.denda_per_hari"
                            type="number"
                            min="0"
                            step="500"
                            class="tabular-nums"
                            required
                        />
                        <p class="text-xs text-slate-500">
                            Preview:
                            <CurrencyText
                                :amount="form.denda_per_hari"
                                class="font-semibold text-slate-700"
                            />
                        </p>
                        <InputError :message="form.errors.denda_per_hari" />
                    </div>
                </div>

                <div
                    v-if="form.tipe_pelabelan === 'boks'"
                    class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50 p-3.5 sm:grid-cols-2"
                >
                    <div class="grid gap-2">
                        <Label for="barang-stok-total">Stok Total (Boks)</Label>
                        <Input
                            id="barang-stok-total"
                            v-model.number="form.stok_total"
                            type="number"
                            min="0"
                            class="tabular-nums"
                            required
                        />
                        <InputError :message="form.errors.stok_total" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="barang-stok-tersedia"
                            >Stok Tersedia (Boks)</Label
                        >
                        <Input
                            id="barang-stok-tersedia"
                            v-model.number="form.stok_tersedia"
                            type="number"
                            min="0"
                            class="tabular-nums"
                            required
                        />
                        <InputError :message="form.errors.stok_tersedia" />
                    </div>
                </div>
                <div
                    v-else
                    class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600"
                >
                    <Info class="mt-0.5 size-4 shrink-0 text-blue-600" />
                    <span>
                        Stok total dan stok tersedia dihitung otomatis dari
                        jumlah unit fisik pada menu
                        <strong>Unit Fisik</strong>.
                    </span>
                </div>

                <div class="grid gap-2">
                    <Label for="barang-deskripsi">Deskripsi</Label>
                    <textarea
                        id="barang-deskripsi"
                        v-model="form.deskripsi"
                        rows="2"
                        class="flex min-h-16 w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                    />
                    <InputError :message="form.errors.deskripsi" />
                </div>

                <!-- Checklist Kelengkapan Standar (Fase 2B) -->
                <div
                    class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <Label for="barang-kelengkapan">
                        Checklist Kelengkapan Standar (Inspeksi Before–After)
                    </Label>
                    <p class="text-xs text-slate-500">
                        Tambahkan item kelengkapan standar (contoh: Bodi Utama,
                        Baterai, Charger, Tutup Lensa, Tas) untuk diperiksa
                        petugas saat serah terima &amp; pengembalian.
                    </p>
                    <div class="flex gap-2">
                        <Input
                            id="barang-kelengkapan"
                            v-model="newChecklistItem"
                            placeholder="Contoh: Charger Original"
                            class="bg-white"
                            @keydown.enter.prevent="addChecklistItem"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            class="shrink-0 border-blue-200 bg-white text-blue-700 hover:bg-blue-50"
                            @click="addChecklistItem"
                        >
                            Tambah
                        </Button>
                    </div>
                    <div
                        v-if="form.kelengkapan_standar.length > 0"
                        class="flex flex-wrap gap-1.5 pt-1"
                    >
                        <span
                            v-for="(item, idx) in form.kelengkapan_standar"
                            :key="`${item}-${idx}`"
                            class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700"
                        >
                            <span>{{ item }}</span>
                            <button
                                type="button"
                                class="text-slate-400 hover:text-rose-600"
                                @click="removeChecklistItem(idx)"
                            >
                                &times;
                            </button>
                        </span>
                    </div>
                </div>

                <DialogFooter class="pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isFormOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        class="bg-blue-600 text-white hover:bg-blue-700"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : editingBarang
                                  ? 'Simpan Perubahan'
                                  : 'Simpan Barang'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal Konfirmasi Hapus -->
    <Dialog
        :open="deletingBarang !== null"
        @update:open="(open) => !open && (deletingBarang = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus Barang dari Katalog?</DialogTitle>
                <DialogDescription>
                    Barang
                    <span class="font-semibold text-slate-900">{{
                        deletingBarang?.nama_barang
                    }}</span>
                    akan dihapus beserta file fotonya. Barang yang sudah
                    memiliki transaksi penyewaan atau unit yang sedang dipinjam
                    tidak dapat dihapus.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deletingBarang = null">
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    class="bg-rose-600 text-white hover:bg-rose-700"
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
