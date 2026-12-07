<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Activity, Search } from '@lucide/vue';
import { ref } from 'vue';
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

function aksiBadgeClass(aksi: string): string {
    if (aksi.includes('DITOLAK') || aksi.includes('HAPUS')) {
        return 'bg-destructive/15 text-destructive';
    }
    if (
        aksi.includes('LUNAS') ||
        aksi.includes('SELESAI') ||
        aksi.includes('DIKEMBALIKAN')
    ) {
        return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
    }
    if (aksi.includes('DISETUJUI') || aksi.includes('REGISTRASI')) {
        return 'bg-blue-500/15 text-blue-700 dark:text-blue-300';
    }
    return 'bg-muted text-foreground';
}
</script>

<template>
    <Head title="Audit Trail (Log Aktivitas)" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                Audit Trail (Log Aktivitas Sistem)
            </h1>
            <p class="text-sm text-muted-foreground">
                Rekam jejak otomatis seluruh transaksi penyewaan, pembayaran,
                pengembalian, perubahan unit fisik, dan sesi stock opname.
            </p>
        </div>

        <Card>
            <CardHeader class="pb-4">
                <CardTitle class="text-base">Filter Riwayat Audit</CardTitle>
                <CardDescription>
                    Saring log berdasarkan kata kunci, aktor pengguna, jenis
                    aksi, modul/tabel, atau rentang tanggal.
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
                            placeholder="Cari deskripsi, aksi, atau IP..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="userFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:col-span-2 dark:bg-input/30"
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
                    <select
                        v-model="aksiFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:col-span-2 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Semua Aksi</option>
                        <option v-for="a in aksiOptions" :key="a" :value="a">
                            {{ a }}
                        </option>
                    </select>
                    <select
                        v-model="tabelFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:col-span-2 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Semua Modul</option>
                        <option v-for="t in tabelOptions" :key="t" :value="t">
                            {{ t }}
                        </option>
                    </select>
                    <Input
                        v-model="tglMulai"
                        type="date"
                        title="Dari tanggal"
                        class="lg:col-span-1"
                    />
                    <Input
                        v-model="tglSelesai"
                        type="date"
                        title="Sampai tanggal"
                        class="lg:col-span-1"
                    />
                    <div class="flex gap-1.5 lg:col-span-1">
                        <Button
                            type="submit"
                            variant="secondary"
                            size="sm"
                            class="w-full"
                            >Filter</Button
                        >
                    </div>
                </form>

                <div
                    v-if="
                        search ||
                        userFilter ||
                        aksiFilter ||
                        tabelFilter ||
                        tglMulai ||
                        tglSelesai
                    "
                    class="flex justify-end"
                >
                    <Button variant="ghost" size="sm" @click="resetFilters">
                        Reset Semua Filter
                    </Button>
                </div>

                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Waktu</th>
                                <th class="px-4 py-3 font-semibold">Aktor</th>
                                <th class="px-4 py-3 font-semibold">Aksi</th>
                                <th class="px-4 py-3 font-semibold">
                                    Modul / Ref
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Deskripsi
                                </th>
                                <th class="px-4 py-3 font-semibold">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="log in logs.data"
                                :key="log.id_log"
                                class="hover:bg-muted/30"
                            >
                                <td
                                    class="px-4 py-3 text-xs whitespace-nowrap text-muted-foreground"
                                >
                                    {{ formatTanggal(log.created_at, true) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        v-if="log.user"
                                        class="text-xs font-medium"
                                    >
                                        {{ log.user.name }}
                                        <span
                                            class="block text-[11px] font-normal text-muted-foreground"
                                        >
                                            {{ formatRoleLabel(log.user.role) }}
                                        </span>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        Sistem
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        variant="secondary"
                                        class="font-mono text-[11px]"
                                        :class="aksiBadgeClass(log.aksi)"
                                    >
                                        {{ log.aksi }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    {{ log.tabel_terkait }}#{{
                                        log.id_referensi
                                    }}
                                </td>
                                <td class="max-w-md px-4 py-3 text-xs">
                                    {{ log.deskripsi }}
                                </td>
                                <td
                                    class="px-4 py-3 font-mono text-xs text-muted-foreground"
                                >
                                    {{ log.ip_address ?? '-' }}
                                </td>
                            </tr>
                            <tr v-if="logs.data.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    <Activity
                                        class="mx-auto mb-2 size-8 opacity-40"
                                    />
                                    Belum ada catatan aktivitas yang sesuai
                                    filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationLinks
                    :links="logs.links"
                    :from="logs.from"
                    :to="logs.to"
                    :total="logs.total"
                />
            </CardContent>
        </Card>
    </div>
</template>
