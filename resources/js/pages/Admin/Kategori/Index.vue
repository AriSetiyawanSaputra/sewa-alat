<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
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
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Master Kategori Dinamis
                </h1>
                <p class="text-sm text-muted-foreground">
                    Atur prefiks kode aset, urutan nomor monotonik, dan warna
                    Hex untuk strip identitas stiker QR.
                </p>
            </div>
            <Button @click="openCreateModal">
                <Plus class="size-4" />
                Tambah Kategori
            </Button>
        </div>

        <Card>
            <CardHeader class="pb-4">
                <CardTitle class="text-base">Daftar Kategori Alat</CardTitle>
                <CardDescription>
                    Nilai sequence tidak pernah di-reset agar kode aset unik
                    sepanjang siklus hidup inventaris.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <form
                    @submit.prevent="applyFilters"
                    class="flex flex-col gap-2 sm:flex-row"
                >
                    <div class="relative flex-1 sm:max-w-sm">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari kode atau nama kategori..."
                            class="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="secondary">Cari</Button>
                    <Button
                        v-if="search"
                        type="button"
                        variant="ghost"
                        @click="
                            search = '';
                            applyFilters();
                        "
                    >
                        Reset
                    </Button>
                </form>

                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 font-semibold">
                                    Kode & Strip Warna
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Nama Kategori
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Kode Warna Hex
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Sequence Terakhir
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Jumlah Barang
                                </th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="kategori in kategoris.data"
                                :key="kategori.id_kategori"
                                class="hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="h-6 w-2 rounded-full"
                                            :style="{
                                                backgroundColor:
                                                    kategori.kode_warna,
                                            }"
                                        />
                                        <span
                                            class="font-mono text-sm font-bold"
                                        >
                                            {{ kategori.kode_kategori }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ kategori.nama_kategori }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        variant="outline"
                                        class="gap-1.5 font-mono text-xs"
                                    >
                                        <span
                                            class="size-2.5 rounded-full"
                                            :style="{
                                                backgroundColor:
                                                    kategori.kode_warna,
                                            }"
                                        />
                                        {{ kategori.kode_warna }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    {{ kategori.kode_kategori }}-{{
                                        String(kategori.last_sequence).padStart(
                                            4,
                                            '0',
                                        )
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="secondary">
                                        {{ kategori.barang_count }} barang
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            title="Edit kategori"
                                            @click="openEditModal(kategori)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            class="text-destructive hover:text-destructive"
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
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Belum ada data kategori yang sesuai.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationLinks
                    :links="kategoris.links"
                    :from="kategoris.from"
                    :to="kategoris.to"
                    :total="kategoris.total"
                />
            </CardContent>
        </Card>
    </div>

    <!-- Modal Tambah / Edit Kategori -->
    <Dialog v-model:open="isFormOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ editingKategori ? 'Edit Kategori' : 'Tambah Kategori' }}
                </DialogTitle>
                <DialogDescription>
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
                        class="font-mono uppercase"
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

                <div class="grid gap-2">
                    <Label for="kode-warna">Warna Identitas (Hex)</Label>
                    <div class="flex items-center gap-3">
                        <input
                            v-model="form.kode_warna"
                            type="color"
                            aria-label="Pilih warna kategori"
                            class="h-10 w-14 cursor-pointer rounded-md border border-input bg-transparent p-1"
                        />
                        <Input
                            id="kode-warna"
                            v-model="form.kode_warna"
                            maxlength="7"
                            placeholder="#2563EB"
                            class="font-mono uppercase"
                            required
                        />
                    </div>
                    <InputError :message="form.errors.kode_warna" />

                    <!-- Live Sticker Strip Preview -->
                    <div
                        class="mt-1 flex items-center gap-3 rounded-lg border bg-muted/30 p-3"
                    >
                        <div
                            class="h-10 w-2.5 shrink-0 rounded-sm"
                            :style="{ backgroundColor: form.kode_warna }"
                        />
                        <div class="min-w-0 text-xs">
                            <p class="font-bold tracking-wide">SEWAALAT</p>
                            <p class="font-mono font-semibold">
                                {{
                                    (
                                        form.kode_kategori || 'KODE'
                                    ).toUpperCase()
                                }}-0001
                            </p>
                            <p class="truncate text-muted-foreground">
                                {{ form.nama_kategori || 'Preview Label QR' }}
                            </p>
                        </div>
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
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus Kategori?</DialogTitle>
                <DialogDescription>
                    Kategori
                    <span class="font-mono font-semibold">{{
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
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
