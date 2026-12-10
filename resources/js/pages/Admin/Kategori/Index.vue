<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, QrCode, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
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
import { destroy, index, store, update } from '@/routes/admin/kategori';

type KategoriRow = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
    last_sequence: number;
    barang_count: number;
};

type PaginatedKategoris = {
    data: KategoriRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    kategoris: PaginatedKategoris;
    filters: {
        search: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Master Kategori', href: index() },
        ],
    },
});

const presetColors = [
    '#2563EB',
    '#2563EB',
    '#0D9488',
    '#D97706',
    '#E11D48',
    '#7C3AED',
    '#475569',
];

const search = ref(props.filters.search);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

const isFormOpen = ref(false);
const editingKategori = ref<KategoriRow | null>(null);

const form = useForm({
    kode_kategori: '',
    nama_kategori: '',
    kode_warna: '#2563EB',
});

function openCreateModal(): void {
    editingKategori.value = null;
    form.reset();
    form.clearErrors();
    form.kode_warna = '#2563EB';
    isFormOpen.value = true;
}

function openEditModal(kategori: KategoriRow): void {
    editingKategori.value = kategori;
    form.clearErrors();
    form.kode_kategori = kategori.kode_kategori;
    form.nama_kategori = kategori.nama_kategori;
    form.kode_warna = kategori.kode_warna;
    isFormOpen.value = true;
}

function submitForm(): void {
    if (editingKategori.value) {
        form.put(update.url(editingKategori.value.id_kategori), {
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
            form.kode_warna = '#2563EB';
        },
    });
}

const deletingKategori = ref<KategoriRow | null>(null);
const isDeleting = ref(false);

function executeDelete(): void {
    if (!deletingKategori.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(destroy.url(deletingKategori.value.id_kategori), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingKategori.value = null;
        },
    });
}
</script>

<template>
    <Head title="Master Kategori" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Master Kategori Aset
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Atur prefiks kode aset, urutan nomor monotonik, dan warna
                    Hex untuk strip identitas stiker QR.
                </p>
            </div>
            <Button
                class="bg-blue-600 text-white hover:bg-blue-700"
                @click="openCreateModal"
            >
                <Plus class="size-4" />
                Tambah Kategori
            </Button>
        </div>

        <!-- Table & Filter Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div
                class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Daftar Kategori Alat
                    </h2>
                    <p class="text-xs text-slate-500">
                        Nilai sequence bersifat monotonik dan tidak pernah
                        di-reset untuk menjaga keunikan kode aset.
                    </p>
                </div>

                <form
                    @submit.prevent="applyFilters"
                    class="flex w-full items-center gap-2 sm:w-auto"
                >
                    <div class="relative flex-1 sm:w-64">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari kode atau nama kategori..."
                            class="border-slate-200 bg-slate-50/70 pl-9 focus-visible:bg-white"
                        />
                    </div>
                    <Button
                        type="submit"
                        variant="outline"
                        class="border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        Cari
                    </Button>
                    <Button
                        v-if="search"
                        type="button"
                        variant="ghost"
                        class="text-slate-500 hover:text-slate-900"
                        @click="
                            search = '';
                            applyFilters();
                        "
                    >
                        Reset
                    </Button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Kode Kategori</th>
                            <th class="px-5 py-3">Nama Kategori</th>
                            <th class="px-5 py-3">Warna Identitas (Hex)</th>
                            <th class="px-5 py-3">Sequence Terakhir</th>
                            <th class="px-5 py-3 text-right">Jumlah Barang</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="kategori in kategoris.data"
                            :key="kategori.id_kategori"
                            class="transition-colors hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3.5">
                                <AssetCodeTag
                                    :code="kategori.kode_kategori"
                                    :color-hex="kategori.kode_warna"
                                />
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-900">
                                {{ kategori.nama_kategori }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="inline-flex items-center gap-2">
                                    <span
                                        class="h-6 w-6 rounded-md border border-black/10 shadow-2xs"
                                        :style="{
                                            backgroundColor:
                                                kategori.kode_warna,
                                        }"
                                    />
                                    <span
                                        class="font-mono text-xs font-medium tracking-wider text-slate-700 uppercase"
                                    >
                                        {{ kategori.kode_warna }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <AssetCodeTag
                                    :code="`${kategori.kode_kategori}-${String(kategori.last_sequence).padStart(4, '0')}`"
                                />
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span
                                    class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums"
                                >
                                    {{ kategori.barang_count }} barang
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Edit kategori"
                                        @click="openEditModal(kategori)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        title="Hapus kategori"
                                        @click="deletingKategori = kategori"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="kategoris.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Belum ada data kategori yang sesuai pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 pb-4">
                <PaginationLinks
                    :links="kategoris.links"
                    :from="kategoris.from"
                    :to="kategoris.to"
                    :total="kategoris.total"
                />
            </div>
        </div>
    </div>

    <!-- Modal Tambah / Edit Kategori -->
    <Dialog v-model:open="isFormOpen">
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-slate-900">
                    {{ editingKategori ? 'Edit Kategori' : 'Tambah Kategori' }}
                </DialogTitle>
                <DialogDescription class="text-slate-500">
                    Tentukan prefiks kode unik dan warna Hex untuk label QR.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid gap-2">
                    <Label for="kode-kategori">Kode Kategori</Label>
                    <Input
                        id="kode-kategori"
                        v-model="form.kode_kategori"
                        maxlength="10"
                        placeholder="Misal: CAM, AUD, TLS"
                        class="font-mono tracking-wider uppercase"
                        required
                    />
                    <InputError :message="form.errors.kode_kategori" />
                </div>

                <div class="grid gap-2">
                    <Label for="nama-kategori">Nama Kategori</Label>
                    <Input
                        id="nama-kategori"
                        v-model="form.nama_kategori"
                        placeholder="Misal: Kamera & Lensa"
                        required
                    />
                    <InputError :message="form.errors.nama_kategori" />
                </div>

                <div class="grid gap-2.5">
                    <Label for="kode-warna">Warna Identitas (Hex)</Label>
                    <div class="flex items-center gap-2.5">
                        <input
                            v-model="form.kode_warna"
                            type="color"
                            aria-label="Pilih warna kategori"
                            class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-slate-200 bg-white p-1"
                        />
                        <Input
                            id="kode-warna"
                            v-model="form.kode_warna"
                            maxlength="7"
                            placeholder="#2563EB"
                            class="font-mono tracking-wider uppercase"
                            required
                        />
                    </div>
                    <!-- Preset Swatches -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="hex in presetColors"
                            :key="hex"
                            type="button"
                            class="size-6 rounded-full border border-black/10 transition-transform hover:scale-110"
                            :class="
                                form.kode_warna.toUpperCase() === hex
                                    ? 'ring-2 ring-slate-900 ring-offset-2'
                                    : ''
                            "
                            :style="{ backgroundColor: hex }"
                            :title="hex"
                            @click="form.kode_warna = hex"
                        />
                    </div>
                    <InputError :message="form.errors.kode_warna" />

                    <!-- Real-Time Badge & Sticker Preview -->
                    <div
                        class="mt-1 space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                    >
                        <div class="flex items-center justify-between">
                            <span
                                class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                            >
                                Pratinjau Badge &amp; Stiker
                            </span>
                            <AssetCodeTag
                                :code="`${(form.kode_kategori || 'KODE').toUpperCase()}-0001`"
                                :color-hex="form.kode_warna"
                            />
                        </div>

                        <div
                            class="flex items-center gap-3 overflow-hidden rounded-lg border border-dashed border-slate-300 bg-white p-2.5 text-slate-900 shadow-2xs"
                        >
                            <div
                                class="h-11 w-2.5 shrink-0 rounded-sm"
                                :style="{ backgroundColor: form.kode_warna }"
                            />
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded border border-slate-200 bg-slate-50"
                            >
                                <QrCode class="size-7 text-slate-800" />
                            </div>
                            <div class="min-w-0 text-xs leading-tight">
                                <p
                                    class="text-[10px] font-bold tracking-widest text-slate-500"
                                >
                                    SEWAALAT
                                </p>
                                <p
                                    class="font-mono text-sm font-bold tracking-wider"
                                >
                                    {{
                                        (
                                            form.kode_kategori || 'KODE'
                                        ).toUpperCase()
                                    }}-0001
                                </p>
                                <p class="truncate text-slate-600">
                                    {{
                                        form.nama_kategori ||
                                        'Nama Kategori Alat'
                                    }}
                                </p>
                            </div>
                        </div>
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
                                : editingKategori
                                  ? 'Simpan Perubahan'
                                  : 'Simpan Kategori'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal Konfirmasi Hapus -->
    <Dialog
        :open="deletingKategori !== null"
        @update:open="(open) => !open && (deletingKategori = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus Kategori?</DialogTitle>
                <DialogDescription>
                    Kategori
                    <span class="font-mono font-semibold text-slate-900">{{
                        deletingKategori?.kode_kategori
                    }}</span>
                    ({{ deletingKategori?.nama_kategori }}) akan dihapus.
                    Kategori yang masih memiliki barang tidak dapat dihapus.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deletingKategori = null">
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
