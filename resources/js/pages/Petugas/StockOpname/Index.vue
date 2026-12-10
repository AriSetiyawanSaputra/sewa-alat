<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Calendar,
    CheckCircle2,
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
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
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
        <section
            class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <div>
                <h1 class="text-base font-bold text-slate-900">
                    Mulai Sesi Stock Opname
                </h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Pilih lokasi gudang target untuk mulai memindai seluruh unit
                    fisik secara massal.
                </p>
            </div>

            <form @submit.prevent="startOpname" class="space-y-4">
                <div class="grid gap-2">
                    <Label
                        for="opname-lokasi"
                        class="text-xs font-semibold text-slate-700"
                    >
                        Lokasi Gudang Target
                    </Label>

                    <!-- Thumb-Friendly Warehouse Selector Cards -->
                    <div
                        v-if="lokasiOptions.length > 0"
                        class="grid grid-cols-1 gap-2 sm:grid-cols-2"
                    >
                        <button
                            v-for="lok in lokasiOptions"
                            :key="lok.lokasi_gudang"
                            type="button"
                            class="flex min-h-[56px] items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-left transition-all"
                            :class="
                                form.lokasi_gudang === lok.lokasi_gudang
                                    ? 'border-blue-600 bg-blue-50/70 ring-2 ring-blue-500/20'
                                    : 'border-slate-200 bg-white hover:bg-slate-50'
                            "
                            @click="form.lokasi_gudang = lok.lokasi_gudang"
                        >
                            <div class="min-w-0">
                                <p
                                    class="flex items-center gap-1.5 truncate text-sm font-bold text-slate-900"
                                >
                                    <MapPin
                                        class="size-3.5 shrink-0"
                                        :class="
                                            form.lokasi_gudang ===
                                            lok.lokasi_gudang
                                                ? 'text-blue-600'
                                                : 'text-slate-400'
                                        "
                                    />
                                    <span class="truncate">{{
                                        lok.lokasi_gudang
                                    }}</span>
                                </p>
                                <p
                                    class="mt-0.5 text-[11px] text-slate-500 tabular-nums"
                                >
                                    {{ lok.expected_gudang }} di gudang ·
                                    {{ lok.total_unit }} total unit
                                </p>
                            </div>
                            <CheckCircle2
                                v-if="form.lokasi_gudang === lok.lokasi_gudang"
                                class="size-4 shrink-0 text-blue-600"
                            />
                        </button>
                    </div>
                    <Input
                        v-else
                        id="opname-lokasi"
                        v-model="form.lokasi_gudang"
                        placeholder="Contoh: Gudang Utama"
                        class="min-h-[44px]"
                        required
                    />
                    <InputError :message="form.errors.lokasi_gudang" />
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="opname-catatan"
                        class="text-xs font-semibold text-slate-700"
                    >
                        Catatan Awal (Opsional)
                    </Label>
                    <Input
                        id="opname-catatan"
                        v-model="form.catatan"
                        placeholder="Contoh: Audit rutin bulanan Rak A – C"
                        class="min-h-[44px] border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                    />
                    <InputError :message="form.errors.catatan" />
                </div>

                <Button
                    type="submit"
                    class="min-h-[48px] w-full rounded-xl bg-blue-600 font-bold text-white shadow-sm hover:bg-blue-700 active:scale-[0.99]"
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
        </section>

        <!-- Sessions List -->
        <section class="space-y-2.5">
            <h2
                class="px-0.5 text-xs font-semibold tracking-wider text-slate-500 uppercase tabular-nums"
            >
                Riwayat &amp; Sesi Berjalan ({{ sessions.total }})
            </h2>

            <div
                v-for="session in sessions.data"
                :key="session.id_opname"
                class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition-colors hover:border-blue-300"
            >
                <div class="flex items-start justify-between gap-2">
                    <Link
                        :href="show(session.id_opname)"
                        class="min-w-0 flex-1 space-y-2"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            <AssetCodeTag :code="`OPN-#${session.id_opname}`" />
                            <StatusBadge :status="session.status" />
                        </div>

                        <div>
                            <p
                                class="flex items-center gap-1.5 text-sm font-bold text-slate-900"
                            >
                                <MapPin class="size-3.5 text-blue-600" />
                                {{ session.lokasi_gudang }}
                            </p>
                            <p
                                class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500 tabular-nums"
                            >
                                <Calendar class="size-3.5 text-slate-400" />
                                {{ formatTanggal(session.tgl_opname) }} ·
                                {{ session.petugas?.name ?? '-' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                            <StatusBadge
                                status="cocok"
                                :label="`Cocok: ${session.cocok_count}`"
                                :show-dot="false"
                            />
                            <StatusBadge
                                status="rusak_ringan"
                                :label="`Salah Lokasi: ${session.salah_lokasi_count}`"
                                :show-dot="false"
                            />
                            <StatusBadge
                                status="hilang"
                                :label="`Hilang: ${session.hilang_count}`"
                                :show-dot="false"
                            />
                        </div>
                    </Link>

                    <div class="flex shrink-0 flex-col items-end gap-2">
                        <Link
                            :href="show(session.id_opname)"
                            class="flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        >
                            <ChevronRight class="size-4" />
                        </Link>
                        <Button
                            v-if="session.status === 'selesai'"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-[36px] rounded-lg border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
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
            </div>

            <div
                v-if="sessions.data.length === 0"
                class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-10 text-center shadow-2xs"
            >
                <ClipboardCheck class="size-9 text-slate-300" />
                <p class="text-sm font-semibold text-slate-900">
                    Belum ada sesi stock opname
                </p>
            </div>
        </section>

        <PaginationLinks
            :links="sessions.links"
            :from="sessions.from"
            :to="sessions.to"
            :total="sessions.total"
        />
    </div>
</template>
