<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Info, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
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
import { destroy, index, store, update } from '@/routes/admin/barang';
import { formatRupiah } from '@/utils/format';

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

const isFormOpen = ref(false);
const editingBarang = ref<BarangRow | null>(null);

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
});

function openCreateModal(): void {
    editingBarang.value = null;
    form.reset();
    form.clearErrors();
    form.id_kategori = props.kategoris[0]?.id_kategori ?? '';
    form.tipe_pelabelan = 'unit';
    form.tarif_sewa_harian = '0';
    form.denda_per_hari = '5000';
    form.stok_total = 0;
    form.stok_tersedia = 0;
    isFormOpen.value = true;
}

function openEditModal(barang: BarangRow): void {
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
    isFormOpen.value = true;
}

function submitForm(): void {
    if (editingBarang.value) {
        form.put(update.url(editingBarang.value.id_barang), {
            preserveScroll: true,
            onSuccess: () => {
                isFormOpen.value = false;
            },
        });
        return;
    }

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            isFormOpen.value = false;
            form.reset();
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
</script>

<template>
    <Head title="Katalog Barang" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Katalog Master Barang
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola produk/model alat, barcode pabrik (EAN/UPC), tipe
                    pelabelan, tarif sewa harian, dan denda keterlambatan.
                </p>
            </div>
            <Button @click="openCreateModal">
                <Plus class="size-4" />
                Tambah Barang
            </Button>
        </div>

        <Card>
            <CardHeader class="pb-4">
                <CardTitle class="text-base">Daftar Katalog Alat</CardTitle>
                <CardDescription>
                    Stok untuk barang bertipe <strong>Per Unit</strong> dan
                    <strong>Label Bendera</strong> disinkronkan otomatis dari
                    tabel Unit Fisik.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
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
                            placeholder="Cari nama barang, merk, atau barcode pabrik..."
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
                    <select
                        v-model="tipeFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:col-span-2 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="unit">Per Unit</option>
                        <option value="bendera">Label Bendera</option>
                        <option value="boks">Per Boks</option>
                    </select>
                    <div class="flex gap-2 md:col-span-2">
                        <Button type="submit" variant="secondary" class="flex-1"
                            >Filter</Button
                        >
                        <Button
                            v-if="search || kategoriFilter || tipeFilter"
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
                                <th class="px-4 py-3 font-semibold">
                                    Barang & Merk
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Kategori
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Tipe / Barcode
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Tarif Sewa / Hari
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Denda / Hari
                                </th>
                                <th class="px-4 py-3 font-semibold">Stok</th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="barang in barangs.data"
                                :key="barang.id_barang"
                                class="hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <div class="font-medium">
                                        {{ barang.nama_barang }}
                                    </div>
                                    <div
                                        v-if="barang.merk_model"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ barang.merk_model }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        v-if="barang.kategori"
                                        variant="secondary"
                                        class="font-mono text-xs"
                                        :style="{
                                            borderLeft: `4px solid ${barang.kategori.kode_warna}`,
                                        }"
                                    >
                                        {{ barang.kategori.kode_kategori }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline" class="text-xs">
                                        {{ labelTipe(barang.tipe_pelabelan) }}
                                    </Badge>
                                    <div
                                        v-if="barang.barcode_pabrik"
                                        class="mt-1 font-mono text-[11px] text-muted-foreground"
                                    >
                                        EAN: {{ barang.barcode_pabrik }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ formatRupiah(barang.tarif_sewa_harian) }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ formatRupiah(barang.denda_per_hari) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="font-semibold"
                                        :class="
                                            barang.stok_tersedia > 0
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-destructive'
                                        "
                                    >
                                        {{ barang.stok_tersedia }}
                                    </span>
                                    <span class="text-muted-foreground">
                                        / {{ barang.stok_total }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            title="Edit barang"
                                            @click="openEditModal(barang)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            class="text-destructive hover:text-destructive"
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
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Tidak ada data barang yang sesuai filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationLinks
                    :links="barangs.links"
                    :from="barangs.from"
                    :to="barangs.to"
                    :total="barangs.total"
                />
            </CardContent>
        </Card>
    </div>

    <!-- Modal Tambah / Edit Barang -->
    <Dialog v-model:open="isFormOpen">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingBarang
                            ? 'Edit Katalog Barang'
                            : 'Tambah Barang ke Katalog'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Masukkan detail katalog, tarif sewa harian, dan tarif denda
                    keterlambatan.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="barang-kategori">Kategori</Label>
                        <select
                            id="barang-kategori"
                            v-model="form.id_kategori"
                            required
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                            class="font-mono"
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
                            required
                        />
                        <p class="text-xs text-muted-foreground">
                            Preview: {{ formatRupiah(form.tarif_sewa_harian) }}
                            (0 = gratis/internal)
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
                            required
                        />
                        <p class="text-xs text-muted-foreground">
                            Preview: {{ formatRupiah(form.denda_per_hari) }}
                        </p>
                        <InputError :message="form.errors.denda_per_hari" />
                    </div>
                </div>

                <div
                    v-if="form.tipe_pelabelan === 'boks'"
                    class="grid gap-4 rounded-lg border bg-muted/30 p-3 sm:grid-cols-2"
                >
                    <div class="grid gap-2">
                        <Label for="barang-stok-total">Stok Total (Boks)</Label>
                        <Input
                            id="barang-stok-total"
                            v-model.number="form.stok_total"
                            type="number"
                            min="0"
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
                            required
                        />
                        <InputError :message="form.errors.stok_tersedia" />
                    </div>
                </div>
                <div
                    v-else
                    class="flex items-start gap-2 rounded-lg border bg-muted/30 p-3 text-xs text-muted-foreground"
                >
                    <Info class="mt-0.5 size-4 shrink-0" />
                    <span>
                        Stok total dan stok tersedia akan dihitung otomatis dari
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
                        class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                    />
                    <InputError :message="form.errors.deskripsi" />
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
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus Barang dari Katalog?</DialogTitle>
                <DialogDescription>
                    Barang
                    <span class="font-semibold">{{
                        deletingBarang?.nama_barang
                    }}</span>
                    akan dihapus. Barang yang sudah memiliki transaksi penyewaan
                    atau unit yang sedang dipinjam tidak dapat dihapus.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deletingBarang = null">
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
