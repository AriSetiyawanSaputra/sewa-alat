<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Camera,
    Image as ImageIcon,
    Info,
    MapPin,
    Pencil,
    Plus,
    Search,
    Trash2,
} from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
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
const deletingUnit = ref<UnitRow | null>(null);
const isDeleting = ref(false);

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

function statusBadgeClass(status: StatusUnit): string {
    switch (status) {
        case 'tersedia':
            return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        case 'dipinjam':
            return 'bg-blue-500/15 text-blue-700 dark:text-blue-300';
        case 'rusak':
            return 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
        case 'hilang':
            return 'bg-destructive/15 text-destructive';
    }
}
</script>

<template>
    <Head title="Unit Fisik & Gudang" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Manajemen Unit Fisik (Identitas Tiga Lapis)
                </h1>
                <p class="text-sm text-muted-foreground">
                    Daftarkan unit fisik dengan auto-generate kode aset
                    monotonik, nomor seri, lokasi gudang/rak, dan foto uji baca.
                </p>
            </div>
            <Button @click="openCreateModal">
                <Plus class="size-4" />
                Registrasi Unit Baru
            </Button>
        </div>

        <Card>
            <CardHeader class="pb-4">
                <CardTitle class="text-base">Daftar Unit Fisik</CardTitle>
                <CardDescription>
                    Setiap penambahan, perubahan status, atau penghapusan
                    (SoftDelete) unit otomatis menyinkronkan stok tersedia
                    barang.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <form
                    @submit.prevent="applyFilters"
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12"
                >
                    <div class="relative lg:col-span-3">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari kode aset, SN, barang..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="kategoriFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:col-span-2 dark:bg-input/30"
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
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:col-span-2 dark:bg-input/30"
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
                        placeholder="Kode rak (mis. RAK-A01)"
                        class="lg:col-span-2"
                    />
                    <select
                        v-model="statusFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:col-span-1 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Status</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="dipinjam">Dipinjam</option>
                        <option value="rusak">Rusak</option>
                        <option value="hilang">Hilang</option>
                    </select>
                    <div class="flex gap-2 lg:col-span-2">
                        <Button type="submit" variant="secondary" class="flex-1"
                            >Filter</Button
                        >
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
                            @click="resetFilters"
                            >Reset</Button
                        >
                    </div>
                </form>

                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Foto</th>
                                <th class="px-4 py-3 font-semibold">
                                    Kode Aset
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Barang & Nomor Seri
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Gudang & Rak
                                </th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Kondisi</th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="unit in units.data"
                                :key="unit.id_unit"
                                class="hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <button
                                        v-if="unit.foto_awal_url"
                                        type="button"
                                        class="overflow-hidden rounded-md border transition-opacity hover:opacity-80"
                                        title="Lihat foto awal"
                                        @click="lightboxUnit = unit"
                                    >
                                        <img
                                            :src="unit.foto_awal_url"
                                            :alt="`Foto ${unit.kode_aset}`"
                                            class="size-10 object-cover"
                                        />
                                    </button>
                                    <div
                                        v-else
                                        class="flex size-10 items-center justify-center rounded-md border bg-muted/40 text-muted-foreground"
                                    >
                                        <ImageIcon class="size-4" />
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="h-6 w-1.5 rounded-full"
                                            :style="{
                                                backgroundColor:
                                                    unit.barang?.kategori
                                                        ?.kode_warna ??
                                                    '#2563EB',
                                            }"
                                        />
                                        <span
                                            class="font-mono text-sm font-bold"
                                        >
                                            {{ unit.kode_aset }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">
                                        {{ unit.barang?.nama_barang ?? '-' }}
                                    </div>
                                    <div
                                        class="font-mono text-xs text-muted-foreground"
                                    >
                                        SN: {{ unit.nomor_seri ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center gap-1 text-xs font-medium"
                                    >
                                        <MapPin
                                            class="size-3.5 text-muted-foreground"
                                        />
                                        {{ unit.lokasi_gudang }}
                                    </div>
                                    <div
                                        v-if="unit.kode_rak"
                                        class="mt-0.5 font-mono text-xs text-muted-foreground"
                                    >
                                        {{ unit.kode_rak }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        variant="secondary"
                                        class="capitalize"
                                        :class="
                                            statusBadgeClass(unit.status_unit)
                                        "
                                    >
                                        {{ unit.status_unit }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline" class="capitalize">
                                        {{ unit.kondisi_fisik }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            title="Edit unit"
                                            @click="openEditModal(unit)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            class="text-destructive hover:text-destructive"
                                            title="Hapus unit (Soft Delete)"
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
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Tidak ada unit fisik yang cocok dengan
                                    filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationLinks
                    :links="units.links"
                    :from="units.from"
                    :to="units.to"
                    :total="units.total"
                />
            </CardContent>
        </Card>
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
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingUnit
                            ? `Edit Unit ${editingUnit.kode_aset}`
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
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                        class="flex items-start gap-2 rounded-md border bg-muted/30 p-2.5 text-xs text-muted-foreground"
                    >
                        <Info class="mt-0.5 size-3.5 shrink-0" />
                        <span>
                            Format kode aset otomatis:
                            <strong class="font-mono">[KATEGORI]-XXXX</strong>
                            (contoh: <span class="font-mono">CAM-0006</span>).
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
                        class="font-mono"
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
                            class="font-mono uppercase"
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
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        >
                            <option value="baik">Baik</option>
                            <option value="rusak ringan">Rusak Ringan</option>
                            <option value="rusak berat">Rusak Berat</option>
                        </select>
                        <InputError :message="form.errors.kondisi_fisik" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="unit-foto">
                        Foto Awal / Uji Baca Stiker (JPG/PNG/WEBP, maks 2MB)
                    </Label>
                    <div class="flex items-center gap-3">
                        <label
                            for="unit-foto"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-xs font-medium shadow-xs hover:bg-accent"
                        >
                            <Camera class="size-4" />
                            <span>{{
                                form.foto_awal
                                    ? form.foto_awal.name
                                    : 'Pilih Foto...'
                            }}</span>
                        </label>
                        <input
                            id="unit-foto"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            @change="handleFileChange"
                        />
                    </div>
                    <InputError :message="form.errors.foto_awal" />

                    <div
                        v-if="previewPhotoUrl"
                        class="mt-2 overflow-hidden rounded-lg border bg-muted/20 p-2"
                    >
                        <img
                            :src="previewPhotoUrl"
                            alt="Preview foto unit"
                            class="max-h-44 w-full rounded object-contain"
                        />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="isFormOpen = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="form.processing">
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

    <!-- Modal Preview Foto Awal -->
    <Dialog
        :open="lightboxUnit !== null"
        @update:open="(open) => !open && (lightboxUnit = null)"
    >
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="font-mono">
                    {{ lightboxUnit?.kode_aset }} — Foto Dokumentasi
                </DialogTitle>
                <DialogDescription>
                    {{ lightboxUnit?.barang?.nama_barang }} ({{
                        lightboxUnit?.lokasi_gudang
                    }}
                    {{
                        lightboxUnit?.kode_rak
                            ? `· ${lightboxUnit.kode_rak}`
                            : ''
                    }})
                </DialogDescription>
            </DialogHeader>
            <div
                v-if="lightboxUnit?.foto_awal_url"
                class="overflow-hidden rounded-lg border bg-muted/20"
            >
                <img
                    :src="lightboxUnit.foto_awal_url"
                    :alt="`Foto ${lightboxUnit.kode_aset}`"
                    class="max-h-[65vh] w-full object-contain"
                />
            </div>
        </DialogContent>
    </Dialog>

    <!-- Modal Konfirmasi Soft Delete -->
    <Dialog
        :open="deletingUnit !== null"
        @update:open="(open) => !open && (deletingUnit = null)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Arsipkan Unit Fisik (Soft Delete)?</DialogTitle>
                <DialogDescription>
                    Unit
                    <span class="font-mono font-semibold">{{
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
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus Unit' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
