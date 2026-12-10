<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Boxes,
    Camera,
    Compass,
    Headphones,
    Info,
    Laptop,
    MapPin,
    Pencil,
    Plus,
    Search,
    Trash2,
    UploadCloud,
    Wrench,
    ZoomIn,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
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
import { destroy, index, store, update } from '@/routes/admin/unit-barang';

type StatusUnit = 'tersedia' | 'dipinjam' | 'rusak' | 'hilang';
type KondisiFisik = 'baik' | 'rusak ringan' | 'rusak berat';

type KategoriBrief = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori?: string;
    kode_warna: string;
};

type BarangOption = {
    id_barang: number;
    id_kategori: number;
    nama_barang: string;
    merk_model: string | null;
    tipe_pelabelan: string;
    foto_url: string | null;
    kategori: KategoriBrief | null;
};

type UnitRow = {
    id_unit: number;
    id_barang: number;
    kode_aset: string;
    nomor_seri: string | null;
    lokasi_gudang: string;
    kode_rak: string | null;
    status_unit: StatusUnit;
    kondisi_fisik: KondisiFisik;
    foto_awal: string | null;
    foto_awal_url: string | null;
    barang: {
        id_barang: number;
        nama_barang: string;
        merk_model: string | null;
        tipe_pelabelan: string;
        foto_url: string | null;
        kategori: KategoriBrief | null;
    } | null;
    created_at: string | null;
};

type PaginatedUnits = {
    data: UnitRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    units: PaginatedUnits;
    barangs: BarangOption[];
    kategoris: KategoriBrief[];
    lokasiOptions: string[];
    filters: {
        search: string;
        id_kategori: string;
        lokasi_gudang: string;
        kode_rak: string;
        status_unit: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Unit Fisik & Gudang', href: index() },
        ],
    },
});

const search = ref(props.filters.search);
const kategoriFilter = ref(props.filters.id_kategori);
const lokasiFilter = ref(props.filters.lokasi_gudang);
const rakFilter = ref(props.filters.kode_rak);
const statusFilter = ref(props.filters.status_unit);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            id_kategori: kategoriFilter.value || undefined,
            lokasi_gudang: lokasiFilter.value || undefined,
            kode_rak: rakFilter.value || undefined,
            status_unit: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    kategoriFilter.value = '';
    lokasiFilter.value = '';
    rakFilter.value = '';
    statusFilter.value = '';
    applyFilters();
}

const isFormOpen = ref(false);
const editingUnit = ref<UnitRow | null>(null);
const previewPhotoUrl = ref<string | null>(null);
const localBlobUrl = ref<string | null>(null);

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
    id_barang: '' as string | number,
    nomor_seri: '',
    lokasi_gudang: 'Gudang Utama',
    kode_rak: '',
    status_unit: 'tersedia' as StatusUnit,
    kondisi_fisik: 'baik' as KondisiFisik,
    foto_awal: null as File | null,
});

function openCreateModal(): void {
    revokeLocalBlob();
    editingUnit.value = null;
    previewPhotoUrl.value = null;
    form.reset();
    form.clearErrors();
    form.id_barang = props.barangs[0]?.id_barang ?? '';
    form.lokasi_gudang = props.lokasiOptions[0] ?? 'Gudang Utama';
    form.status_unit = 'tersedia';
    form.kondisi_fisik = 'baik';
    form.foto_awal = null;
    isFormOpen.value = true;
}

function openEditModal(unit: UnitRow): void {
    revokeLocalBlob();
    editingUnit.value = unit;
    form.clearErrors();
    form.id_barang = unit.id_barang;
    form.nomor_seri = unit.nomor_seri ?? '';
    form.lokasi_gudang = unit.lokasi_gudang;
    form.kode_rak = unit.kode_rak ?? '';
    form.status_unit = unit.status_unit;
    form.kondisi_fisik = unit.kondisi_fisik;
    form.foto_awal = null;
    previewPhotoUrl.value = unit.foto_awal_url;
    isFormOpen.value = true;
}

function handleFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    revokeLocalBlob();
    form.foto_awal = file;

    if (file) {
        localBlobUrl.value = URL.createObjectURL(file);
        previewPhotoUrl.value = localBlobUrl.value;
    } else {
        previewPhotoUrl.value = editingUnit.value?.foto_awal_url ?? null;
    }
}

function submitForm(): void {
    if (editingUnit.value) {
        const targetId = editingUnit.value.id_unit;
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

const lightboxUnit = ref<UnitRow | null>(null);
const lightboxImageError = ref(false);
const failedThumbIds = ref<Record<number, boolean>>({});
const deletingUnit = ref<UnitRow | null>(null);
const isDeleting = ref(false);

watch(lightboxUnit, () => {
    lightboxImageError.value = false;
});

watch(
    () => props.units.data,
    () => {
        failedThumbIds.value = {};
    },
);

function categoryIcon(kodeKategori?: string | null) {
    const code = (kodeKategori ?? '').toUpperCase();

    if (code === 'CAM') {
        return Camera;
    }

    if (code === 'AUD') {
        return Headphones;
    }

    if (code === 'TLS') {
        return Wrench;
    }

    if (code === 'OUT') {
        return Compass;
    }

    if (code === 'IT') {
        return Laptop;
    }

    return Boxes;
}

function resolveUnitPhotoUrl(unit: UnitRow | null): string | null {
    if (!unit) {
        return null;
    }

    return unit.foto_awal_url ?? unit.barang?.foto_url ?? null;
}

const fallbackCatalogPhotoUrl = computed<string | null>(() => {
    if (editingUnit.value) {
        return editingUnit.value.barang?.foto_url ?? null;
    }

    const selected = props.barangs.find(
        (b) => Number(b.id_barang) === Number(form.id_barang),
    );

    return selected?.foto_url ?? null;
});

const displayedModalPhotoUrl = computed<string | null>(
    () => previewPhotoUrl.value ?? fallbackCatalogPhotoUrl.value,
);

const isUsingCatalogFallbackInModal = computed<boolean>(
    () => !previewPhotoUrl.value && Boolean(fallbackCatalogPhotoUrl.value),
);

function executeDelete(): void {
    if (!deletingUnit.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(destroy.url(deletingUnit.value.id_unit), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingUnit.value = null;
        },
    });
}
</script>

<template>
    <Head title="Unit Fisik & Gudang" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Manajemen Unit Fisik
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Registrasi identitas tiga lapis: kode aset monotonik, nomor
                    seri pabrikan, lokasi gudang/rak, dan foto dokumentasi awal.
                </p>
            </div>
            <Button
                class="bg-blue-600 text-white hover:bg-blue-700"
                @click="openCreateModal"
            >
                <Plus class="size-4" />
                Registrasi Unit Baru
            </Button>
        </div>

        <!-- Filter Toolbar Card -->
        <div
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form
                @submit.prevent="applyFilters"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12"
            >
                <div class="relative lg:col-span-3">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari kode aset, SN, barang..."
                        class="border-slate-200 bg-slate-50/70 pl-9 focus-visible:bg-white"
                    />
                </div>
                <select
                    v-model="kategoriFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 lg:col-span-2"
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
                    v-model="lokasiFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 lg:col-span-2"
                    @change="applyFilters"
                >
                    <option value="">Semua Gudang</option>
                    <option
                        v-for="lok in lokasiOptions"
                        :key="lok"
                        :value="lok"
                    >
                        {{ lok }}
                    </option>
                </select>
                <Input
                    v-model="rakFilter"
                    placeholder="Kode rak (RAK-A01)"
                    class="border-slate-200 bg-slate-50/70 font-mono text-xs uppercase focus-visible:bg-white lg:col-span-2"
                />
                <select
                    v-model="statusFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 lg:col-span-1"
                    @change="applyFilters"
                >
                    <option value="">Status</option>
                    <option value="tersedia">Tersedia</option>
                    <option value="dipinjam">Dipinjam</option>
                    <option value="rusak">Rusak</option>
                    <option value="hilang">Hilang</option>
                </select>
                <div class="flex gap-2 lg:col-span-2">
                    <Button
                        type="submit"
                        variant="outline"
                        class="flex-1 border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        Filter
                    </Button>
                    <Button
                        v-if="
                            search ||
                            kategoriFilter ||
                            lokasiFilter ||
                            rakFilter ||
                            statusFilter
                        "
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
        <div class="rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div
                class="flex flex-col justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Daftar Unit Fisik Terdaftar
                    </h2>
                    <p class="text-xs text-slate-500">
                        Setiap penambahan, perubahan status, atau penghapusan
                        otomatis menyinkronkan stok tersedia barang.
                    </p>
                </div>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    Total {{ units.total }} unit
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Foto</th>
                            <th class="px-5 py-3">Kode Aset</th>
                            <th class="px-5 py-3">Barang &amp; Nomor Seri</th>
                            <th class="px-5 py-3">Gudang &amp; Rak</th>
                            <th class="px-5 py-3">Status Unit</th>
                            <th class="px-5 py-3">Kondisi Fisik</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="unit in units.data"
                            :key="unit.id_unit"
                            class="transition-colors hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3">
                                <button
                                    v-if="
                                        resolveUnitPhotoUrl(unit) &&
                                        !failedThumbIds[unit.id_unit]
                                    "
                                    type="button"
                                    class="group relative block size-11 overflow-hidden rounded-lg border border-slate-200 bg-slate-100 transition-all hover:ring-2 hover:ring-blue-500/40"
                                    :title="
                                        unit.foto_awal_url
                                            ? 'Foto khusus unit — klik untuk memperbesar'
                                            : 'Foto katalog barang — klik untuk memperbesar'
                                    "
                                    @click="lightboxUnit = unit"
                                >
                                    <img
                                        :src="resolveUnitPhotoUrl(unit)!"
                                        :alt="`Foto ${unit.kode_aset} — ${unit.barang?.nama_barang ?? ''}`"
                                        loading="lazy"
                                        class="size-full object-cover transition-transform duration-200 group-hover:scale-105"
                                        @error="
                                            failedThumbIds[unit.id_unit] = true
                                        "
                                    />
                                    <span
                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/40 opacity-0 transition-opacity group-hover:opacity-100"
                                    >
                                        <ZoomIn class="size-4 text-white" />
                                    </span>
                                </button>
                                <div
                                    v-else
                                    class="flex size-11 items-center justify-center rounded-lg border border-slate-200"
                                    :style="{
                                        backgroundColor: `${unit.barang?.kategori?.kode_warna ?? '#2563EB'}18`,
                                    }"
                                >
                                    <component
                                        :is="
                                            categoryIcon(
                                                unit.barang?.kategori
                                                    ?.kode_kategori,
                                            )
                                        "
                                        class="size-5"
                                        :style="{
                                            color:
                                                unit.barang?.kategori
                                                    ?.kode_warna ?? '#2563EB',
                                        }"
                                    />
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <AssetCodeTag
                                    :code="unit.kode_aset"
                                    :color-hex="
                                        unit.barang?.kategori?.kode_warna ??
                                        '#2563EB'
                                    "
                                />
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900">
                                    {{ unit.barang?.nama_barang ?? '-' }}
                                </div>
                                <div
                                    class="mt-0.5 font-mono text-xs tracking-wider text-slate-500"
                                >
                                    SN: {{ unit.nomor_seri ?? '-' }}
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div
                                    class="flex items-center gap-1.5 text-xs font-medium text-slate-800"
                                >
                                    <MapPin
                                        class="size-3.5 shrink-0 text-slate-400"
                                    />
                                    <span>{{ unit.lokasi_gudang }}</span>
                                </div>
                                <div
                                    v-if="unit.kode_rak"
                                    class="mt-0.5 pl-5 font-mono text-xs tracking-wider text-slate-500"
                                >
                                    {{ unit.kode_rak }}
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <StatusBadge :status="unit.status_unit" />
                            </td>
                            <td class="px-5 py-3">
                                <StatusBadge :status="unit.kondisi_fisik" />
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Edit unit"
                                        @click="openEditModal(unit)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        title="Arsipkan unit (Soft Delete)"
                                        @click="deletingUnit = unit"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="units.data.length === 0">
                            <td
                                colspan="7"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Tidak ada unit fisik yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 pb-4">
                <PaginationLinks
                    :links="units.links"
                    :from="units.from"
                    :to="units.to"
                    :total="units.total"
                />
            </div>
        </div>
    </div>

    <!-- Modal Registrasi / Edit Unit Fisik -->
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
                <div v-if="editingUnit" class="mb-1">
                    <AssetCodeTag
                        :code="editingUnit.kode_aset"
                        :color-hex="editingUnit.barang?.kategori?.kode_warna"
                    />
                </div>
                <DialogTitle>
                    {{
                        editingUnit
                            ? 'Edit Detail Unit Fisik'
                            : 'Registrasi Unit Fisik Baru'
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        editingUnit
                            ? 'Perbarui lokasi, status, kondisi fisik, atau foto dokumentasi unit.'
                            : 'Kode aset akan diterbitkan otomatis oleh sistem secara monotonik.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <div v-if="!editingUnit" class="grid gap-2">
                    <Label for="unit-barang">Master Barang</Label>
                    <select
                        id="unit-barang"
                        v-model="form.id_barang"
                        required
                        class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                    >
                        <option
                            v-for="b in barangs"
                            :key="b.id_barang"
                            :value="b.id_barang"
                        >
                            [{{ b.kategori?.kode_kategori ?? '?' }}]
                            {{ b.nama_barang }}
                        </option>
                    </select>
                    <InputError :message="form.errors.id_barang" />
                    <div
                        class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-600"
                    >
                        <Info class="mt-0.5 size-4 shrink-0 text-blue-600" />
                        <span>
                            Format kode aset otomatis:
                            <strong class="font-mono tracking-wider"
                                >[KATEGORI]-XXXX</strong
                            >
                            (contoh:
                            <span class="font-mono">CAM-0006</span>).
                        </span>
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="unit-sn"
                        >Nomor Seri Pabrikan (Serial Number)</Label
                    >
                    <Input
                        id="unit-sn"
                        v-model="form.nomor_seri"
                        placeholder="Opsional (untuk garansi & klaim asuransi)"
                        class="font-mono tracking-wider"
                    />
                    <InputError :message="form.errors.nomor_seri" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="unit-gudang">Lokasi Gudang</Label>
                        <Input
                            id="unit-gudang"
                            v-model="form.lokasi_gudang"
                            list="lokasi-gudang-list"
                            placeholder="Contoh: Gudang Utama"
                            required
                        />
                        <datalist id="lokasi-gudang-list">
                            <option
                                v-for="lok in lokasiOptions"
                                :key="lok"
                                :value="lok"
                            />
                        </datalist>
                        <InputError :message="form.errors.lokasi_gudang" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="unit-rak">Kode Rak / Zona</Label>
                        <Input
                            id="unit-rak"
                            v-model="form.kode_rak"
                            placeholder="Contoh: RAK-A01"
                            class="font-mono tracking-wider uppercase"
                        />
                        <InputError :message="form.errors.kode_rak" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="unit-status">Status Unit</Label>
                        <select
                            id="unit-status"
                            v-model="form.status_unit"
                            required
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option value="tersedia">Tersedia</option>
                            <option value="dipinjam">Dipinjam</option>
                            <option value="rusak">Rusak</option>
                            <option value="hilang">Hilang</option>
                        </select>
                        <InputError :message="form.errors.status_unit" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="unit-kondisi">Kondisi Fisik</Label>
                        <select
                            id="unit-kondisi"
                            v-model="form.kondisi_fisik"
                            required
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        >
                            <option value="baik">Baik</option>
                            <option value="rusak ringan">Rusak Ringan</option>
                            <option value="rusak berat">Rusak Berat</option>
                        </select>
                        <InputError :message="form.errors.kondisi_fisik" />
                    </div>
                </div>

                <!-- Upload Foto Dropzone & Preview -->
                <div class="grid gap-2">
                    <Label for="unit-foto">
                        Foto Awal / Uji Baca Stiker (JPG/PNG/WEBP, maks 2MB)
                    </Label>
                    <label
                        for="unit-foto"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 text-center transition-colors hover:border-blue-500 hover:bg-blue-50/40"
                    >
                        <div
                            v-if="displayedModalPhotoUrl"
                            class="relative w-full overflow-hidden rounded-lg border border-slate-200 bg-white p-1.5"
                        >
                            <img
                                :src="displayedModalPhotoUrl"
                                alt="Preview foto unit"
                                class="mx-auto max-h-44 rounded object-contain"
                            />
                            <span
                                v-if="isUsingCatalogFallbackInModal"
                                class="mt-1.5 inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600"
                            >
                                Menggunakan foto katalog barang (bawaan)
                            </span>
                        </div>
                        <div
                            v-else
                            class="flex size-10 items-center justify-center rounded-full bg-blue-50 text-blue-600"
                        >
                            <UploadCloud class="size-5" />
                        </div>
                        <div class="text-xs">
                            <p class="font-semibold text-slate-700">
                                {{
                                    form.foto_awal
                                        ? form.foto_awal.name
                                        : previewPhotoUrl
                                          ? 'Klik untuk mengganti foto khusus unit'
                                          : 'Klik untuk unggah foto khusus kondisi awal unit'
                                }}
                            </p>
                            <p class="mt-0.5 text-slate-500">
                                Format JPG, PNG, atau WEBP maksimal 2 MB
                            </p>
                        </div>
                    </label>
                    <input
                        id="unit-foto"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="handleFileChange"
                    />
                    <InputError :message="form.errors.foto_awal" />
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
                                : editingUnit
                                  ? 'Simpan Perubahan'
                                  : 'Daftarkan Unit'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal Preview Foto Awal (Lightbox) -->
    <Dialog
        :open="lightboxUnit !== null"
        @update:open="(open) => !open && (lightboxUnit = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-lg">
            <DialogHeader>
                <div
                    v-if="lightboxUnit"
                    class="flex flex-wrap items-center gap-2"
                >
                    <AssetCodeTag
                        :code="lightboxUnit.kode_aset"
                        :color-hex="lightboxUnit.barang?.kategori?.kode_warna"
                    />
                    <StatusBadge :status="lightboxUnit.status_unit" />
                    <StatusBadge :status="lightboxUnit.kondisi_fisik" />
                </div>
                <DialogTitle class="pt-1 text-slate-900">
                    {{ lightboxUnit?.barang?.nama_barang }}
                </DialogTitle>
                <DialogDescription>
                    {{ lightboxUnit?.lokasi_gudang }}
                    {{
                        lightboxUnit?.kode_rak
                            ? `· ${lightboxUnit.kode_rak}`
                            : ''
                    }}
                    <span v-if="lightboxUnit?.nomor_seri" class="font-mono">
                        · SN: {{ lightboxUnit.nomor_seri }}
                    </span>
                </DialogDescription>
            </DialogHeader>
            <div
                v-if="resolveUnitPhotoUrl(lightboxUnit) && !lightboxImageError"
                class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-2"
            >
                <div class="mb-2 flex items-center justify-between px-1">
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-medium"
                        :class="
                            lightboxUnit?.foto_awal_url
                                ? 'bg-blue-100 text-blue-800'
                                : 'bg-slate-200/80 text-slate-700'
                        "
                    >
                        {{
                            lightboxUnit?.foto_awal_url
                                ? 'Foto Khusus Unit (Foto Awal)'
                                : 'Foto Katalog Barang'
                        }}
                    </span>
                </div>
                <img
                    :src="resolveUnitPhotoUrl(lightboxUnit)!"
                    :alt="`Foto ${lightboxUnit?.kode_aset}`"
                    class="max-h-[60vh] w-full rounded-lg object-contain"
                    @error="lightboxImageError = true"
                />
            </div>
            <div
                v-else-if="lightboxUnit"
                class="flex h-48 flex-col items-center justify-center gap-2 rounded-xl border border-slate-200"
                :style="{
                    backgroundColor: `${lightboxUnit.barang?.kategori?.kode_warna ?? '#2563EB'}14`,
                }"
            >
                <component
                    :is="
                        categoryIcon(
                            lightboxUnit.barang?.kategori?.kode_kategori,
                        )
                    "
                    class="size-10"
                    :style="{
                        color:
                            lightboxUnit.barang?.kategori?.kode_warna ??
                            '#2563EB',
                    }"
                />
                <span class="text-xs text-slate-500">
                    Foto tidak tersedia
                </span>
            </div>
        </DialogContent>
    </Dialog>

    <!-- Modal Konfirmasi Soft Delete -->
    <Dialog
        :open="deletingUnit !== null"
        @update:open="(open) => !open && (deletingUnit = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Arsipkan Unit Fisik (Soft Delete)?</DialogTitle>
                <DialogDescription>
                    Unit
                    <span class="font-mono font-semibold text-slate-900">{{
                        deletingUnit?.kode_aset
                    }}</span>
                    akan dihapus secara soft-delete agar riwayat transaksi lama
                    tetap utuh. Nomor urut kode aset tidak akan dipakai ulang,
                    dan stok tersedia barang akan disinkronkan ulang.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deletingUnit = null">
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    class="bg-rose-600 text-white hover:bg-rose-700"
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus Unit' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
