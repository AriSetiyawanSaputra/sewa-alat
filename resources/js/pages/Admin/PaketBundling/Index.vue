<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Layers, Pencil, Plus, Search, Trash2, X } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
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
import { destroy, index, store, update } from '@/routes/admin/paket-bundling';

type BarangOption = {
    id_barang: number;
    nama_barang: string;
    merk_model: string | null;
    tarif_sewa_harian: string;
    stok_tersedia: number;
    kategori: {
        kode_kategori: string;
        kode_warna: string;
    } | null;
};

type PaketItemRow = {
    id: number;
    barang_id: number;
    jumlah: number;
    barang: BarangOption | null;
};

type PaketRow = {
    id_paket: number;
    nama_paket: string;
    slug: string;
    deskripsi: string | null;
    harga_paket_per_hari: string;
    is_active: boolean;
    items: PaketItemRow[];
};

type PaginatedPakets = {
    data: PaketRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    pakets: PaginatedPakets;
    barangs: BarangOption[];
    filters: {
        search: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Paket Bundling', href: index() },
        ],
    },
});

const search = ref(props.filters.search);
const isFormOpen = ref(false);
const editingPaket = ref<PaketRow | null>(null);
const deletingPaket = ref<PaketRow | null>(null);
const isDeleting = ref(false);

const form = useForm({
    nama_paket: '',
    deskripsi: '',
    harga_paket_per_hari: '0',
    is_active: true,
    items: [] as { barang_id: number | string; jumlah: number }[],
});

function applySearch(): void {
    router.get(
        index.url(),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function normalDailyTotal(paket: PaketRow): number {
    return paket.items.reduce(
        (sum, i) => sum + Number(i.barang?.tarif_sewa_harian ?? 0) * i.jumlah,
        0,
    );
}

function openCreateModal(): void {
    editingPaket.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.items = [
        {
            barang_id: props.barangs[0]?.id_barang ?? '',
            jumlah: 1,
        },
    ];
    isFormOpen.value = true;
}

function openEditModal(paket: PaketRow): void {
    editingPaket.value = paket;
    form.clearErrors();
    form.nama_paket = paket.nama_paket;
    form.deskripsi = paket.deskripsi ?? '';
    form.harga_paket_per_hari = String(Number(paket.harga_paket_per_hari));
    form.is_active = paket.is_active;
    form.items = paket.items.map((item) => ({
        barang_id: item.barang_id,
        jumlah: item.jumlah,
    }));
    isFormOpen.value = true;
}

function addItemRow(): void {
    const usedIds = new Set(form.items.map((i) => Number(i.barang_id)));
    const nextBarang =
        props.barangs.find((b) => !usedIds.has(b.id_barang)) ??
        props.barangs[0];
    form.items.push({
        barang_id: nextBarang?.id_barang ?? '',
        jumlah: 1,
    });
}

function removeItemRow(idx: number): void {
    if (form.items.length <= 1) {
        return;
    }
    form.items.splice(idx, 1);
}

function submitForm(): void {
    if (editingPaket.value) {
        form.put(update.url(editingPaket.value.id_paket), {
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

function executeDelete(): void {
    if (!deletingPaket.value) {
        return;
    }
    isDeleting.value = true;
    router.delete(destroy.url(deletingPaket.value.id_paket), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingPaket.value = null;
        },
    });
}
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Paket Bundling" />

        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Manajemen Paket Bundling
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Gabungkan beberapa peralatan dalam 1 paket tarif harian
                    khusus untuk meningkatkan nilai transaksi.
                </p>
            </div>
            <Button
                class="bg-blue-600 text-white shadow-sm hover:bg-blue-700"
                @click="openCreateModal"
            >
                <Plus class="size-4" />
                Buat Paket Bundling
            </Button>
        </div>

        <!-- Search Bar -->
        <div
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form
                @submit.prevent="applySearch"
                class="flex flex-col gap-3 sm:flex-row"
            >
                <div class="relative flex-1">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari nama atau deskripsi paket bundling..."
                        class="pl-9"
                    />
                </div>
                <Button type="submit" variant="outline">Cari</Button>
            </form>
        </div>

        <!-- Package Grid -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <article
                v-for="paket in pakets.data"
                :key="paket.id_paket"
                class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-blue-200 hover:shadow-md"
            >
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">
                                    {{ paket.nama_paket }}
                                </h2>
                                <StatusBadge
                                    :status="
                                        paket.is_active
                                            ? 'tersedia'
                                            : 'nonaktif'
                                    "
                                    :label="
                                        paket.is_active ? 'Aktif' : 'Nonaktif'
                                    "
                                />
                            </div>
                            <p
                                v-if="paket.deskripsi"
                                class="mt-1 text-xs leading-relaxed text-slate-500"
                            >
                                {{ paket.deskripsi }}
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <CurrencyText
                                :amount="paket.harga_paket_per_hari"
                                suffix="/hari"
                                class="block text-base font-bold text-blue-700 tabular-nums"
                            />
                            <span
                                v-if="
                                    normalDailyTotal(paket) >
                                    Number(paket.harga_paket_per_hari)
                                "
                                class="text-[11px] text-slate-400 tabular-nums line-through"
                            >
                                <CurrencyText
                                    :amount="normalDailyTotal(paket)"
                                    suffix="/hari"
                                />
                            </span>
                        </div>
                    </div>

                    <div
                        class="mt-4 space-y-1.5 rounded-xl border border-slate-100 bg-slate-50 p-3"
                    >
                        <p
                            class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                        >
                            Isi Paket ({{ paket.items.length }} jenis alat)
                        </p>
                        <div
                            v-for="item in paket.items"
                            :key="item.id"
                            class="flex items-center justify-between text-xs"
                        >
                            <span class="font-medium text-slate-700">
                                {{ item.barang?.nama_barang ?? '-' }}
                            </span>
                            <span
                                class="rounded-md bg-white px-2 py-0.5 font-mono font-semibold text-slate-800 tabular-nums ring-1 ring-slate-200"
                            >
                                × {{ item.jumlah }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3"
                >
                    <Button
                        size="sm"
                        variant="outline"
                        @click="openEditModal(paket)"
                    >
                        <Pencil class="size-3.5" />
                        Edit
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        class="border-rose-200 text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                        @click="deletingPaket = paket"
                    >
                        <Trash2 class="size-3.5" />
                        Hapus
                    </Button>
                </div>
            </article>
        </div>

        <div
            v-if="pakets.data.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border border-slate-200/80 bg-white px-6 py-12 text-center shadow-sm"
        >
            <Layers class="mb-2 size-10 text-slate-300" />
            <p class="font-semibold text-slate-900">Belum ada paket bundling</p>
            <p class="mt-1 text-xs text-slate-500">
                Buat paket bundling pertama untuk menawarkan tarif hemat ke
                penyewa.
            </p>
        </div>

        <PaginationLinks
            :links="pakets.links"
            :from="pakets.from"
            :to="pakets.to"
            :total="pakets.total"
        />

        <!-- Create / Edit Modal -->
        <Dialog v-model:open="isFormOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingPaket
                                ? 'Edit Paket Bundling'
                                : 'Buat Paket Bundling Baru'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Tentukan harga paket per hari dan daftar peralatan yang
                        termasuk di dalamnya.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <div class="space-y-1.5">
                        <Label for="paket-nama">Nama Paket</Label>
                        <Input
                            id="paket-nama"
                            v-model="form.nama_paket"
                            required
                            placeholder="Contoh: Paket Liputan Video Pro"
                        />
                        <InputError :message="form.errors.nama_paket" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="paket-harga"
                                >Harga Paket / Hari (Rp)</Label
                            >
                            <Input
                                id="paket-harga"
                                v-model="form.harga_paket_per_hari"
                                type="number"
                                min="0"
                                step="1000"
                                required
                                class="font-mono tabular-nums"
                            />
                            <InputError
                                :message="form.errors.harga_paket_per_hari"
                            />
                        </div>

                        <div class="flex items-end pb-1.5">
                            <label
                                class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700"
                            >
                                <input
                                    v-model="form.is_active"
                                    type="checkbox"
                                    class="size-4 rounded border-slate-300 accent-blue-600"
                                />
                                <span>Paket Aktif (Tampil di Katalog)</span>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="paket-desc">Deskripsi Paket</Label>
                        <textarea
                            id="paket-desc"
                            v-model="form.deskripsi"
                            rows="2"
                            class="flex w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            placeholder="Jelaskan keunggulan paket bundling ini..."
                        />
                        <InputError :message="form.errors.deskripsi" />
                    </div>

                    <!-- Dynamic Bundle Items -->
                    <div class="space-y-2 border-t border-slate-100 pt-3">
                        <div class="flex items-center justify-between">
                            <Label>Daftar Alat dalam Paket</Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addItemRow"
                            >
                                <Plus class="size-3.5" />
                                Tambah Alat
                            </Button>
                        </div>

                        <div
                            v-for="(row, idx) in form.items"
                            :key="idx"
                            class="flex items-center gap-2"
                        >
                            <select
                                v-model="row.barang_id"
                                required
                                class="flex h-9 flex-1 rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option
                                    v-for="b in barangs"
                                    :key="b.id_barang"
                                    :value="b.id_barang"
                                >
                                    {{ b.nama_barang }} (Stok:
                                    {{ b.stok_tersedia }})
                                </option>
                            </select>
                            <Input
                                v-model.number="row.jumlah"
                                type="number"
                                min="1"
                                max="50"
                                required
                                class="w-20 text-center font-mono tabular-nums"
                            />
                            <Button
                                type="button"
                                size="icon-sm"
                                variant="ghost"
                                class="text-rose-600 hover:bg-rose-50"
                                :disabled="form.items.length <= 1"
                                @click="removeItemRow(idx)"
                            >
                                <X class="size-4" />
                            </Button>
                        </div>
                        <InputError :message="form.errors.items" />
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
                                    : editingPaket
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Paket'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation -->
        <Dialog
            :open="deletingPaket !== null"
            @update:open="(o) => !o && (deletingPaket = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Paket Bundling?</DialogTitle>
                    <DialogDescription>
                        Paket
                        <strong class="text-slate-900">{{
                            deletingPaket?.nama_paket
                        }}</strong>
                        akan dihapus dari katalog. Transaksi lama yang sudah
                        menggunakan paket ini tetap tersimpan aman.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="deletingPaket = null">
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
    </div>
</template>
