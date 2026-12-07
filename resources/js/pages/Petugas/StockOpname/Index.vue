<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Calendar,
    ChevronRight,
    ClipboardCheck,
    FileText,
    MapPin,
    Play,
} from '@lucide/vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { pdf, show, store } from '@/routes/petugas/stock-opname';
import { formatTanggal } from '@/utils/format';

type LokasiOption = {
    lokasi_gudang: string;
    total_unit: number;
    expected_gudang: number;
};

type OpnameRow = {
    id_opname: number;
    lokasi_gudang: string;
    tgl_opname: string;
    status: 'berjalan' | 'selesai';
    catatan: string | null;
    cocok_count: number;
    salah_lokasi_count: number;
    hilang_count: number;
    petugas: {
        name: string;
    } | null;
};

type PaginatedSessions = {
    data: OpnameRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    lokasiOptions: LokasiOption[];
    sessions: PaginatedSessions;
}>();

defineOptions({
    layout: {
        title: 'Stock Opname Gudang',
    },
});

const form = useForm({
    lokasi_gudang: props.lokasiOptions[0]?.lokasi_gudang ?? 'Gudang Utama',
    catatan: '',
});

function startOpname(): void {
    form.post(store.url());
}
</script>

<template>
    <Head title="Stock Opname Gudang" />

    <div class="flex flex-col gap-4">
        <!-- Start New Session Card -->
        <Card>
            <CardHeader class="p-4 pb-2">
                <CardTitle class="text-base">
                    Mulai Sesi Stock Opname Baru
                </CardTitle>
                <CardDescription class="text-xs">
                    Pilih lokasi gudang target untuk mulai memindai seluruh unit
                    fisik yang ada di lokasi tersebut.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 pt-2">
                <form @submit.prevent="startOpname" class="space-y-3">
                    <div class="grid gap-1.5">
                        <Label for="opname-lokasi" class="text-xs">
                            Lokasi Gudang Target
                        </Label>
                        <select
                            v-if="lokasiOptions.length > 0"
                            id="opname-lokasi"
                            v-model="form.lokasi_gudang"
                            required
                            class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        >
                            <option
                                v-for="lok in lokasiOptions"
                                :key="lok.lokasi_gudang"
                                :value="lok.lokasi_gudang"
                            >
                                {{ lok.lokasi_gudang }} ({{
                                    lok.expected_gudang
                                }}
                                unit di gudang / {{ lok.total_unit }} total)
                            </option>
                        </select>
                        <Input
                            v-else
                            id="opname-lokasi"
                            v-model="form.lokasi_gudang"
                            placeholder="Contoh: Gudang Utama"
                            required
                        />
                        <InputError :message="form.errors.lokasi_gudang" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="opname-catatan" class="text-xs">
                            Catatan Awal (Opsional)
                        </Label>
                        <Input
                            id="opname-catatan"
                            v-model="form.catatan"
                            placeholder="Contoh: Audit rutin bulanan Rak A - C"
                        />
                        <InputError :message="form.errors.catatan" />
                    </div>

                    <Button
                        type="submit"
                        class="h-11 w-full font-semibold"
                        :disabled="form.processing"
                    >
                        <Play class="size-4" />
                        {{
                            form.processing
                                ? 'Membuat Sesi...'
                                : 'Mulai Sesi Opname'
                        }}
                    </Button>
                </form>
            </CardContent>
        </Card>

        <!-- Sessions List -->
        <div class="space-y-2.5">
            <h2
                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
                Riwayat & Sesi Berjalan ({{ sessions.total }})
            </h2>

            <Card v-for="session in sessions.data" :key="session.id_opname">
                <CardContent class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <Link
                            :href="show(session.id_opname)"
                            class="min-w-0 flex-1 space-y-1.5"
                        >
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono text-xs font-bold">
                                    OPN-#{{ session.id_opname }}
                                </span>
                                <Badge
                                    :variant="
                                        session.status === 'berjalan'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="text-[10px] capitalize"
                                >
                                    {{ session.status }}
                                </Badge>
                            </div>
                            <p
                                class="flex items-center gap-1 text-sm font-semibold"
                            >
                                <MapPin
                                    class="size-3.5 text-muted-foreground"
                                />
                                {{ session.lokasi_gudang }}
                            </p>
                            <p
                                class="flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <Calendar class="size-3.5" />
                                {{ formatTanggal(session.tgl_opname) }} ·
                                {{ session.petugas?.name ?? '-' }}
                            </p>
                            <div
                                class="flex flex-wrap gap-1.5 pt-1 text-[11px]"
                            >
                                <Badge
                                    variant="secondary"
                                    class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                                >
                                    Cocok: {{ session.cocok_count }}
                                </Badge>
                                <Badge
                                    variant="secondary"
                                    class="bg-amber-500/15 text-amber-700 dark:text-amber-300"
                                >
                                    Salah Lokasi:
                                    {{ session.salah_lokasi_count }}
                                </Badge>
                                <Badge
                                    variant="secondary"
                                    class="bg-destructive/15 text-destructive"
                                >
                                    Hilang: {{ session.hilang_count }}
                                </Badge>
                            </div>
                        </Link>

                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <Link :href="show(session.id_opname)">
                                <ChevronRight
                                    class="size-4 text-muted-foreground"
                                />
                            </Link>
                            <Button
                                v-if="session.status === 'selesai'"
                                as-child
                                variant="outline"
                                size="sm"
                                class="h-7 px-2 text-[11px]"
                            >
                                <a
                                    :href="pdf.url(session.id_opname)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <FileText class="size-3.5" />
                                    PDF
                                </a>
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="sessions.data.length === 0">
                <CardContent
                    class="flex flex-col items-center gap-2 py-8 text-center"
                >
                    <ClipboardCheck class="size-8 text-muted-foreground" />
                    <p class="text-sm font-medium">
                        Belum ada sesi stock opname
                    </p>
                </CardContent>
            </Card>
        </div>

        <PaginationLinks
            :links="sessions.links"
            :from="sessions.from"
            :to="sessions.to"
            :total="sessions.total"
        />
    </div>
</template>
