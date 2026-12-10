<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Activity, Clock, Search } from '@lucide/vue';
import { ref } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { index } from '@/routes/admin/log-aktivitas';
import { formatRoleLabel, formatTanggal } from '@/utils/format';

type UserOption = {
    id: number;
    name: string;
    role: string;
};

type LogRow = {
    id_log: number;
    aksi: string;
    tabel_terkait: string;
    id_referensi: number;
    deskripsi: string;
    ip_address: string | null;
    created_at: string;
    user: {
        id: number;
        name: string;
        email: string;
        role: string;
    } | null;
};

type PaginatedLogs = {
    data: LogRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    logs: PaginatedLogs;
    users: UserOption[];
    aksiOptions: string[];
    tabelOptions: string[];
    filters: {
        search: string;
        id_user: string;
        aksi: string;
        tabel_terkait: string;
        tgl_mulai: string;
        tgl_selesai: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Audit Trail', href: index() },
        ],
    },
});

const search = ref(props.filters.search);
const userFilter = ref(props.filters.id_user);
const aksiFilter = ref(props.filters.aksi);
const tabelFilter = ref(props.filters.tabel_terkait);
const tglMulai = ref(props.filters.tgl_mulai);
const tglSelesai = ref(props.filters.tgl_selesai);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            id_user: userFilter.value || undefined,
            aksi: aksiFilter.value || undefined,
            tabel_terkait: tabelFilter.value || undefined,
            tgl_mulai: tglMulai.value || undefined,
            tgl_selesai: tglSelesai.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    userFilter.value = '';
    aksiFilter.value = '';
    tabelFilter.value = '';
    tglMulai.value = '';
    tglSelesai.value = '';
    applyFilters();
}

function mapAksiTone(aksi: string): string {
    const upper = aksi.toUpperCase();
    if (
        upper.includes('DITOLAK') ||
        upper.includes('HAPUS') ||
        upper.includes('HILANG') ||
        upper.includes('RUSAK')
    ) {
        return 'ditolak';
    }
    if (
        upper.includes('LUNAS') ||
        upper.includes('SELESAI') ||
        upper.includes('DIKEMBALIKAN') ||
        upper.includes('PENGEMBALIAN')
    ) {
        return 'selesai';
    }
    if (
        upper.includes('DISETUJUI') ||
        upper.includes('REGISTRASI') ||
        upper.includes('SERAH')
    ) {
        return 'disetujui';
    }
    return 'menunggu';
}
</script>

<template>
    <Head title="Audit Trail (Log Aktivitas)" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Audit Trail (Log Aktivitas)
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Rekam jejak kronologis otomatis seluruh transaksi penyewaan,
                    pembayaran, pengembalian, perubahan unit fisik, dan stock
                    opname.
                </p>
            </div>
            <span
                class="inline-flex items-center gap-1.5 self-start rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums sm:self-auto"
            >
                <Activity class="size-3.5 text-blue-600" />
                {{ logs.total }} entri tercatat
            </span>
        </div>

        <!-- Structured Filter Bar Card -->
        <div
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form @submit.prevent="applyFilters" class="space-y-3">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="grid gap-1.5 lg:col-span-4">
                        <Label
                            for="log-search"
                            class="text-xs font-medium text-slate-500"
                        >
                            Kata Kunci
                        </Label>
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                            />
                            <Input
                                id="log-search"
                                v-model="search"
                                placeholder="Cari deskripsi, aksi, atau IP..."
                                class="border-slate-200 bg-slate-50/70 pl-9 focus-visible:bg-white"
                            />
                        </div>
                    </div>

                    <div class="grid gap-1.5 lg:col-span-3">
                        <Label
                            for="log-user"
                            class="text-xs font-medium text-slate-500"
                        >
                            Aktor Pengguna
                        </Label>
                        <select
                            id="log-user"
                            v-model="userFilter"
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            @change="applyFilters"
                        >
                            <option value="">Semua Aktor</option>
                            <option
                                v-for="u in users"
                                :key="u.id"
                                :value="String(u.id)"
                            >
                                {{ u.name }} ({{ u.role }})
                            </option>
                        </select>
                    </div>

                    <div class="grid gap-1.5 lg:col-span-3">
                        <Label
                            for="log-aksi"
                            class="text-xs font-medium text-slate-500"
                        >
                            Jenis Aksi
                        </Label>
                        <select
                            id="log-aksi"
                            v-model="aksiFilter"
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            @change="applyFilters"
                        >
                            <option value="">Semua Aksi</option>
                            <option
                                v-for="a in aksiOptions"
                                :key="a"
                                :value="a"
                            >
                                {{ a }}
                            </option>
                        </select>
                    </div>

                    <div class="grid gap-1.5 lg:col-span-2">
                        <Label
                            for="log-modul"
                            class="text-xs font-medium text-slate-500"
                        >
                            Modul / Tabel
                        </Label>
                        <select
                            id="log-modul"
                            v-model="tabelFilter"
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            @change="applyFilters"
                        >
                            <option value="">Semua Modul</option>
                            <option
                                v-for="t in tabelOptions"
                                :key="t"
                                :value="t"
                            >
                                {{ t }}
                            </option>
                        </select>
                    </div>
                </div>

                <div
                    class="flex flex-col items-stretch justify-between gap-3 border-t border-slate-100 pt-3 sm:flex-row sm:items-end"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label
                                for="log-tgl-mulai"
                                class="text-xs font-medium text-slate-500"
                            >
                                Dari Tanggal
                            </Label>
                            <Input
                                id="log-tgl-mulai"
                                v-model="tglMulai"
                                type="date"
                                class="border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label
                                for="log-tgl-selesai"
                                class="text-xs font-medium text-slate-500"
                            >
                                Sampai Tanggal
                            </Label>
                            <Input
                                id="log-tgl-selesai"
                                v-model="tglSelesai"
                                type="date"
                                class="border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            v-if="
                                search ||
                                userFilter ||
                                aksiFilter ||
                                tabelFilter ||
                                tglMulai ||
                                tglSelesai
                            "
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="text-slate-500 hover:text-slate-900"
                            @click="resetFilters"
                        >
                            Reset Filter
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            class="bg-blue-600 text-white hover:bg-blue-700"
                        >
                            Terapkan Filter
                        </Button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Chronological Audit Table Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Aktor</th>
                            <th class="px-5 py-3">Aksi</th>
                            <th class="px-5 py-3">Modul / Ref</th>
                            <th class="px-5 py-3">Deskripsi</th>
                            <th class="px-5 py-3">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="log in logs.data"
                            :key="log.id_log"
                            class="transition-colors hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 tabular-nums"
                                >
                                    <Clock
                                        class="size-3.5 shrink-0 text-slate-400"
                                    />
                                    <span>{{
                                        formatTanggal(log.created_at, true)
                                    }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div v-if="log.user" class="text-xs">
                                    <span class="font-semibold text-slate-900">
                                        {{ log.user.name }}
                                    </span>
                                    <span
                                        class="block text-[11px] text-slate-500"
                                    >
                                        {{ formatRoleLabel(log.user.role) }}
                                    </span>
                                </div>
                                <span
                                    v-else
                                    class="text-xs font-medium text-slate-400 italic"
                                >
                                    Sistem
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <StatusBadge
                                    :status="mapAksiTone(log.aksi)"
                                    :label="log.aksi"
                                    class="font-mono text-[11px] tracking-wider"
                                />
                            </td>
                            <td class="px-5 py-3.5">
                                <AssetCodeTag
                                    :code="`${log.tabel_terkait}#${log.id_referensi}`"
                                />
                            </td>
                            <td
                                class="max-w-md px-5 py-3.5 text-xs leading-relaxed text-slate-700"
                            >
                                {{ log.deskripsi }}
                            </td>
                            <td
                                class="px-5 py-3.5 font-mono text-xs text-slate-500 tabular-nums"
                            >
                                {{ log.ip_address ?? '-' }}
                            </td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-slate-500"
                            >
                                <Activity
                                    class="mx-auto mb-2 size-8 text-slate-300"
                                />
                                <p class="text-sm font-medium">
                                    Belum ada catatan aktivitas yang sesuai
                                    filter.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 pb-4">
                <PaginationLinks
                    :links="logs.links"
                    :from="logs.from"
                    :to="logs.to"
                    :total="logs.total"
                />
            </div>
        </div>
    </div>
</template>
