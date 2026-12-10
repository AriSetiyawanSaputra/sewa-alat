<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    CheckSquare,
    Download,
    ExternalLink,
    Info,
    MapPin,
    Printer,
    QrCode,
    Search,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { exportMethod, index } from '@/routes/admin/cetak-stiker';

type UkuranStiker = '50x25' | '30x15' | '20x50';

type KategoriOption = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
};

type UnitStickerRow = {
    id_unit: number;
    kode_aset: string;
    nomor_seri: string | null;
    lokasi_gudang: string;
    kode_rak: string | null;
    status_unit: 'tersedia' | 'dipinjam' | 'rusak' | 'hilang';
    kondisi_fisik: string;
    nama_barang: string;
    tipe_pelabelan: string;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
    created_at: string | null;
};

const props = defineProps<{
    units: UnitStickerRow[];
    kategoris: KategoriOption[];
    lokasiOptions: string[];
    filters: {
        search: string;
        id_kategori: string;
        lokasi_gudang: string;
        kode_rak: string;
        status_unit: string;
        created_from: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Cetak Stiker QR', href: index() },
        ],
    },
});

const search = ref(props.filters.search);
const kategoriFilter = ref(props.filters.id_kategori);
const lokasiFilter = ref(props.filters.lokasi_gudang);
const rakFilter = ref(props.filters.kode_rak);
const statusFilter = ref(props.filters.status_unit);
const createdFrom = ref(props.filters.created_from);

const selectedIds = ref<number[]>([]);
const selectedUkuran = ref<UkuranStiker>('50x25');

const sizeOptions: {
    value: UkuranStiker;
    label: string;
    subtitle: string;
    usage: string;
}[] = [
    {
        value: '50x25',
        label: '50 × 25 mm',
        subtitle: 'Standar / Besar',
        usage: 'Kamera, Speaker, Mesin Bor, Laptop, Proyektor',
    },
    {
        value: '30x15',
        label: '30 × 15 mm',
        subtitle: 'Kecil / Ringkas',
        usage: 'Lensa, Mikrofon, Baterai Pack, Walkie-Talkie',
    },
    {
        value: '20x50',
        label: '20 × 50 mm',
        subtitle: 'Label Bendera',
        usage: 'Kabel XLR/HDMI, Kabel Roll, Adaptor Daya (dilipat)',
    },
];

const selectedSizeMeta = computed(
    () =>
        sizeOptions.find((opt) => opt.value === selectedUkuran.value) ??
        sizeOptions[0],
);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            id_kategori: kategoriFilter.value || undefined,
            lokasi_gudang: lokasiFilter.value || undefined,
            kode_rak: rakFilter.value || undefined,
            status_unit: statusFilter.value || undefined,
            created_from: createdFrom.value || undefined,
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
    createdFrom.value = '';
    applyFilters();
}

const visibleUnitIds = computed(() => props.units.map((u) => u.id_unit));

const allVisibleSelected = computed(
    () =>
        visibleUnitIds.value.length > 0 &&
        visibleUnitIds.value.every((id) => selectedIds.value.includes(id)),
);

function toggleSelectAllVisible(): void {
    if (allVisibleSelected.value) {
        selectedIds.value = selectedIds.value.filter(
            (id) => !visibleUnitIds.value.includes(id),
        );
        return;
    }

    const merged = new Set([...selectedIds.value, ...visibleUnitIds.value]);
    selectedIds.value = Array.from(merged);
}

function toggleUnit(id: number): void {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function clearSelection(): void {
    selectedIds.value = [];
}

const previewSampleUnit = computed<UnitStickerRow | null>(() => {
    if (selectedIds.value.length > 0) {
        const matched = props.units.find((u) =>
            selectedIds.value.includes(u.id_unit),
        );
        if (matched) {
            return matched;
        }
    }

    return props.units[0] ?? null;
});

function buildExportUrl(mode: 'stream' | 'download'): string {
    const params = new URLSearchParams();
    for (const id of selectedIds.value) {
        params.append('unit_ids[]', String(id));
    }
    params.set('ukuran', selectedUkuran.value);
    params.set('mode', mode);

    return `${exportMethod.url()}?${params.toString()}`;
}

const streamPdfUrl = computed(() => buildExportUrl('stream'));
const downloadPdfUrl = computed(() => buildExportUrl('download'));
</script>

<template>
    <Head title="Cetak Stiker QR" />

    <div class="flex flex-1 flex-col gap-6 p-4 pb-24 md:p-6 md:pb-24">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Generator &amp; Cetak Stiker QR Code
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pilih unit fisik secara batch, tentukan dimensi stiker
                    presisi (mm), lalu pratinjau atau unduh PDF siap cetak 1:1.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="selectedIds.length > 0"
                    as-child
                    variant="outline"
                    size="sm"
                    class="border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                >
                    <a :href="downloadPdfUrl">
                        <Download class="size-4" />
                        Unduh PDF
                    </a>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    <Download class="size-4" />
                    Unduh PDF
                </Button>

                <Button
                    v-if="selectedIds.length > 0"
                    as-child
                    size="sm"
                    class="bg-blue-600 text-white hover:bg-blue-700"
                >
                    <a
                        :href="streamPdfUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Printer class="size-4" />
                        Pratinjau / Cetak PDF ({{ selectedIds.length }})
                        <ExternalLink class="size-3.5" />
                    </a>
                </Button>
                <Button
                    v-else
                    size="sm"
                    class="bg-blue-600 text-white"
                    disabled
                >
                    <Printer class="size-4" />
                    Pratinjau / Cetak PDF
                </Button>
            </div>
        </div>

        <!-- Size Selector Cards & Visual Mockup Preview -->
        <div class="grid gap-6 lg:grid-cols-3">
            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2"
            >
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-slate-900">
                        1. Pilih Ukuran Template Stiker (Presisi mm)
                    </h2>
                    <p class="text-xs text-slate-500">
                        Dirender dengan satuan milimeter absolut dan margin
                        halaman 5 mm untuk akurasi cetak 1:1.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <button
                        v-for="opt in sizeOptions"
                        :key="opt.value"
                        type="button"
                        class="relative flex flex-col items-start gap-2 rounded-xl border p-4 text-left transition-all"
                        :class="
                            selectedUkuran === opt.value
                                ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-500/20'
                                : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70'
                        "
                        @click="selectedUkuran = opt.value"
                    >
                        <div class="flex w-full items-center justify-between">
                            <span
                                class="font-mono text-sm font-bold tracking-wider text-slate-900"
                            >
                                {{ opt.label }}
                            </span>
                            <CheckCircle2
                                v-if="selectedUkuran === opt.value"
                                class="size-4 text-blue-600"
                            />
                        </div>
                        <span
                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                            :class="
                                selectedUkuran === opt.value
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-slate-100 text-slate-600'
                            "
                        >
                            {{ opt.subtitle }}
                        </span>
                        <p class="text-xs leading-relaxed text-slate-500">
                            {{ opt.usage }}
                        </p>
                    </button>
                </div>

                <div
                    class="mt-4 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600"
                >
                    <Info class="mt-0.5 size-4 shrink-0 text-blue-600" />
                    <span>
                        Gunakan pengaturan skala
                        <strong class="text-slate-900"
                            >100% (Actual Size)</strong
                        >
                        saat mencetak PDF agar dimensi fisik presisi 1:1.
                        Rekomendasi bahan: stiker
                        <em>vinyl/polyester</em> laminasi tahan air.
                    </span>
                </div>
            </div>

            <!-- Live Visual Mockup Stiker -->
            <div
                class="flex flex-col rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
            >
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Pratinjau Mockup Stiker
                        </h2>
                        <p class="text-xs text-slate-500">
                            Ukuran {{ selectedSizeMeta.label }}
                        </p>
                    </div>
                    <AssetCodeTag
                        v-if="previewSampleUnit"
                        :code="previewSampleUnit.kode_aset"
                        :color-hex="previewSampleUnit.kode_warna"
                    />
                </div>

                <div
                    class="flex flex-1 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-100 p-5"
                >
                    <!-- Horizontal Sticker Preview (50x25 & 30x15) -->
                    <div
                        v-if="selectedUkuran !== '20x50'"
                        class="flex overflow-hidden rounded-md border border-slate-300 bg-white text-slate-950 shadow-sm"
                        :class="
                            selectedUkuran === '50x25'
                                ? 'h-28 w-60'
                                : 'h-20 w-46'
                        "
                    >
                        <div
                            class="shrink-0"
                            :class="
                                selectedUkuran === '50x25' ? 'w-3.5' : 'w-2.5'
                            "
                            :style="{
                                backgroundColor:
                                    previewSampleUnit?.kode_warna ?? '#2563EB',
                            }"
                        />
                        <div
                            class="flex shrink-0 items-center justify-center px-2.5"
                        >
                            <div
                                class="flex items-center justify-center rounded border border-slate-200 bg-white"
                                :class="
                                    selectedUkuran === '50x25'
                                        ? 'size-18'
                                        : 'size-12'
                                "
                            >
                                <QrCode
                                    class="text-slate-900"
                                    :class="
                                        selectedUkuran === '50x25'
                                            ? 'size-14'
                                            : 'size-9'
                                    "
                                />
                            </div>
                        </div>
                        <div
                            class="flex min-w-0 flex-1 flex-col justify-center pr-2.5 leading-tight"
                        >
                            <span
                                class="font-bold tracking-widest text-slate-500"
                                :class="
                                    selectedUkuran === '50x25'
                                        ? 'text-[9px]'
                                        : 'text-[7px]'
                                "
                            >
                                SEWAALAT
                            </span>
                            <span
                                class="truncate font-mono font-bold tracking-wider text-slate-950"
                                :class="
                                    selectedUkuran === '50x25'
                                        ? 'text-sm'
                                        : 'text-[11px]'
                                "
                            >
                                {{ previewSampleUnit?.kode_aset ?? 'CAM-0001' }}
                            </span>
                            <span
                                class="truncate text-slate-700"
                                :class="
                                    selectedUkuran === '50x25'
                                        ? 'text-[10px]'
                                        : 'text-[8px]'
                                "
                            >
                                {{
                                    previewSampleUnit?.nama_barang ??
                                    'Sony Alpha A7 IV'
                                }}
                            </span>
                            <span
                                class="mt-0.5 truncate font-mono text-slate-500"
                                :class="
                                    selectedUkuran === '50x25'
                                        ? 'text-[9px]'
                                        : 'text-[7px]'
                                "
                            >
                                {{
                                    previewSampleUnit?.kode_rak ??
                                    previewSampleUnit?.lokasi_gudang ??
                                    'RAK-A01'
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- 20x50 Cable Flag Preview -->
                    <div
                        v-else
                        class="flex h-48 w-24 flex-col overflow-hidden rounded-md border border-slate-300 bg-white text-center text-slate-950 shadow-sm"
                    >
                        <div
                            class="h-3 shrink-0"
                            :style="{
                                backgroundColor:
                                    previewSampleUnit?.kode_warna ?? '#2563EB',
                            }"
                        />
                        <div
                            class="flex flex-1 flex-col items-center justify-center gap-1 p-1.5"
                        >
                            <span
                                class="text-[8px] font-bold tracking-widest text-slate-500"
                            >
                                SEWAALAT
                            </span>
                            <QrCode class="size-12 text-slate-900" />
                        </div>
                        <div class="border-t border-dashed border-slate-300" />
                        <div
                            class="flex flex-1 flex-col items-center justify-center px-1.5 leading-tight"
                        >
                            <span
                                class="font-mono text-[10px] font-bold tracking-wider"
                            >
                                {{ previewSampleUnit?.kode_aset ?? 'AUD-0003' }}
                            </span>
                            <span
                                class="mt-0.5 line-clamp-2 text-[8px] text-slate-700"
                            >
                                {{
                                    previewSampleUnit?.nama_barang ??
                                    'Kabel XLR 10m'
                                }}
                            </span>
                            <span
                                class="mt-0.5 font-mono text-[7px] text-slate-500"
                            >
                                {{
                                    previewSampleUnit?.kode_rak ??
                                    previewSampleUnit?.lokasi_gudang ??
                                    'RAK-B03'
                                }}
                            </span>
                        </div>
                        <div
                            class="h-2.5 shrink-0"
                            :style="{
                                backgroundColor:
                                    previewSampleUnit?.kode_warna ?? '#2563EB',
                            }"
                        />
                    </div>
                </div>
            </div>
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
                        placeholder="Cari kode aset / barang / SN..."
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
                    placeholder="Kode rak..."
                    class="border-slate-200 bg-slate-50/70 font-mono text-xs uppercase focus-visible:bg-white lg:col-span-1"
                />
                <Input
                    v-model="createdFrom"
                    type="date"
                    title="Registrasi sejak tanggal"
                    class="border-slate-200 bg-slate-50/70 focus-visible:bg-white lg:col-span-2"
                    @change="applyFilters"
                />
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
                            statusFilter ||
                            createdFrom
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

        <!-- Batch Unit Selection Table -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div
                class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        2. Pilih Unit Fisik
                        <span
                            class="ml-1 text-xs font-medium text-slate-500 tabular-nums"
                        >
                            ({{ units.length }} unit ditemukan)
                        </span>
                    </h2>
                    <p class="text-xs text-slate-500">
                        Klik baris atau centang checkbox untuk memasukkan unit
                        ke antrean cetak PDF.
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    :disabled="units.length === 0"
                    @click="toggleSelectAllVisible"
                >
                    <CheckSquare class="size-4 text-blue-600" />
                    {{
                        allVisibleSelected
                            ? 'Batal Pilih Semua'
                            : 'Pilih Semua di Daftar'
                    }}
                </Button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="w-12 px-5 py-3">
                                <input
                                    type="checkbox"
                                    :checked="allVisibleSelected"
                                    :disabled="units.length === 0"
                                    aria-label="Pilih semua unit"
                                    class="size-4 cursor-pointer rounded border-slate-300 accent-blue-600"
                                    @change="toggleSelectAllVisible"
                                />
                            </th>
                            <th class="px-5 py-3">Kode Aset</th>
                            <th class="px-5 py-3">Nama Barang &amp; SN</th>
                            <th class="px-5 py-3">Tipe Pelabelan</th>
                            <th class="px-5 py-3">Gudang &amp; Rak</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="unit in units"
                            :key="unit.id_unit"
                            class="cursor-pointer transition-colors hover:bg-blue-50/40"
                            :class="
                                selectedIds.includes(unit.id_unit)
                                    ? 'bg-blue-50/60'
                                    : ''
                            "
                            @click="toggleUnit(unit.id_unit)"
                        >
                            <td class="px-5 py-3.5" @click.stop>
                                <input
                                    type="checkbox"
                                    :checked="
                                        selectedIds.includes(unit.id_unit)
                                    "
                                    :aria-label="`Pilih ${unit.kode_aset}`"
                                    class="size-4 cursor-pointer rounded border-slate-300 accent-blue-600"
                                    @change="toggleUnit(unit.id_unit)"
                                />
                            </td>
                            <td class="px-5 py-3.5">
                                <AssetCodeTag
                                    :code="unit.kode_aset"
                                    :color-hex="unit.kode_warna"
                                />
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">
                                    {{ unit.nama_barang }}
                                </div>
                                <div
                                    class="mt-0.5 font-mono text-xs tracking-wider text-slate-500"
                                >
                                    SN: {{ unit.nomor_seri ?? '-' }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 capitalize"
                                >
                                    {{ unit.tipe_pelabelan }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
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
                            <td class="px-5 py-3.5">
                                <StatusBadge :status="unit.status_unit" />
                            </td>
                        </tr>
                        <tr v-if="units.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Tidak ada unit fisik yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sticky Selection Bar -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-4 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-4 opacity-0"
        >
            <div
                v-if="selectedIds.length > 0"
                class="sticky bottom-4 z-20 mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 px-4 py-3 shadow-lg backdrop-blur"
            >
                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 tabular-nums"
                    >
                        <CheckSquare class="size-3.5" />
                        {{ selectedIds.length }} unit terpilih
                    </span>
                    <span
                        class="hidden font-mono text-xs text-slate-500 sm:inline"
                    >
                        Template {{ selectedSizeMeta.label }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-slate-500 hover:text-slate-900"
                        @click="clearSelection"
                    >
                        <X class="size-4" />
                        Bersihkan
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        <a :href="downloadPdfUrl">
                            <Download class="size-4" />
                            Unduh PDF
                        </a>
                    </Button>
                    <Button
                        as-child
                        size="sm"
                        class="bg-blue-600 text-white hover:bg-blue-700"
                    >
                        <a
                            :href="streamPdfUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <Printer class="size-4" />
                            Pratinjau / Cetak PDF
                            <ExternalLink class="size-3.5" />
                        </a>
                    </Button>
                </div>
            </div>
        </Transition>
    </div>
</template>
