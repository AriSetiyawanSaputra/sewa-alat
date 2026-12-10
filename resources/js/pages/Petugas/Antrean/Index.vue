<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Calendar,
    ChevronRight,
    ClipboardList,
    FileText,
    MessageCircle,
    Phone,
    Printer,
    QrCode,
    Search,
    User as UserIcon,
} from '@lucide/vue';
import { ref } from 'vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/petugas/antrean';
import { show as strukShow } from '@/routes/struk';
import { formatTanggal } from '@/utils/format';

type AntreanRow = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    durasi_hari: number;
    total_biaya_sewa: string;
    status_pembayaran: 'belum_bayar' | 'lunas';
    status: 'menunggu' | 'disetujui' | 'dikembalikan' | 'ditolak';
    wa_reminder_url?: string | null;
    penyewa: {
        name: string;
        no_hp: string | null;
    } | null;
    barang: {
        nama_barang: string;
        kategori: {
            kode_kategori: string;
            kode_warna: string;
        } | null;
    } | null;
};

type PaginatedAntrean = {
    data: AntreanRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    penyewaans: PaginatedAntrean;
    counts: {
        menunggu: number;
        disetujui: number;
    };
    filters: {
        tab: string;
        search: string;
    };
}>();

defineOptions({
    layout: {
        title: 'Antrean Penyewaan',
    },
});

const search = ref(props.filters.search);

function navigate(tab: string): void {
    router.get(
        index.url(),
        {
            tab,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Antrean Penyewaan" />

    <div class="flex flex-col gap-4">
        <!-- Segmented Mobile Tabs (Thumb-Friendly) -->
        <div
            class="grid grid-cols-3 gap-1.5 rounded-xl border border-slate-200 bg-white p-1.5 shadow-2xs"
        >
            <button
                type="button"
                class="min-h-[44px] rounded-lg px-2 text-xs font-semibold tabular-nums transition-all"
                :class="
                    filters.tab === 'menunggu'
                        ? 'bg-blue-600 text-white shadow-2xs'
                        : 'text-slate-600 hover:bg-slate-100'
                "
                @click="navigate('menunggu')"
            >
                Menunggu ({{ counts.menunggu }})
            </button>
            <button
                type="button"
                class="min-h-[44px] rounded-lg px-2 text-xs font-semibold tabular-nums transition-all"
                :class="
                    filters.tab === 'disetujui'
                        ? 'bg-blue-600 text-white shadow-2xs'
                        : 'text-slate-600 hover:bg-slate-100'
                "
                @click="navigate('disetujui')"
            >
                Disewa ({{ counts.disetujui }})
            </button>
            <button
                type="button"
                class="min-h-[44px] rounded-lg px-2 text-xs font-semibold transition-all"
                :class="
                    filters.tab === 'riwayat'
                        ? 'bg-blue-600 text-white shadow-2xs'
                        : 'text-slate-600 hover:bg-slate-100'
                "
                @click="navigate('riwayat')"
            >
                Riwayat
            </button>
        </div>

        <!-- Search Input -->
        <form @submit.prevent="navigate(filters.tab)" class="flex gap-2">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-3 left-3.5 size-4 text-slate-400"
                />
                <Input
                    v-model="search"
                    placeholder="Cari kode transaksi, penyewa, atau alat..."
                    class="min-h-[44px] rounded-xl border-slate-200 bg-white pl-10"
                />
            </div>
            <Button
                type="submit"
                variant="outline"
                class="min-h-[44px] rounded-xl border-slate-200 bg-white px-4 font-semibold text-slate-700 hover:bg-slate-50"
            >
                Cari
            </Button>
        </form>

        <!-- Large Thumb-Friendly Transaction Cards -->
        <div class="flex flex-col gap-3">
            <div
                v-for="item in penyewaans.data"
                :key="item.id_penyewaan"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs transition-all hover:border-blue-300"
            >
                <Link
                    :href="show(item.id_penyewaan)"
                    class="group block active:scale-[0.995]"
                >
                    <!-- Header -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3"
                    >
                        <AssetCodeTag
                            :code="item.kode_transaksi"
                            :color-hex="item.barang?.kategori?.kode_warna"
                        />
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge :status="item.status" />
                            <StatusBadge
                                v-if="item.status !== 'ditolak'"
                                :status="item.status_pembayaran"
                                :label="
                                    item.status_pembayaran === 'lunas'
                                        ? 'Lunas'
                                        : 'Belum Bayar'
                                "
                                :show-dot="false"
                            />
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="space-y-2.5 px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p
                                    class="text-base leading-snug font-bold text-slate-900"
                                >
                                    {{ item.barang?.nama_barang ?? '-' }}
                                </p>
                                <p
                                    class="mt-0.5 text-xs font-medium text-slate-500 tabular-nums"
                                >
                                    {{ item.jumlah_sewa }} unit ·
                                    {{ item.durasi_hari }} hari
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-[11px] text-slate-500">Total</p>
                                <p class="text-sm font-bold text-slate-900">
                                    <CurrencyText
                                        :amount="item.total_biaya_sewa"
                                        free-label="Gratis"
                                    />
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-1.5 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600"
                        >
                            <span class="flex items-center gap-1.5 font-medium">
                                <UserIcon class="size-3.5 text-slate-400" />
                                {{ item.penyewa?.name ?? '-' }}
                            </span>
                            <span
                                v-if="item.penyewa?.no_hp"
                                class="flex items-center gap-1 text-slate-500 tabular-nums"
                            >
                                <Phone class="size-3.5 text-slate-400" />
                                {{ item.penyewa.no_hp }}
                            </span>
                            <span
                                class="flex items-center gap-1.5 text-slate-500 tabular-nums"
                            >
                                <Calendar class="size-3.5 text-slate-400" />
                                {{ formatTanggal(item.tgl_sewa) }} –
                                {{ formatTanggal(item.tgl_kembali_rencana) }}
                            </span>
                        </div>
                    </div>

                    <!-- Action Strip Footer -->
                    <div
                        class="flex items-center justify-between border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 text-xs font-semibold"
                        :class="
                            item.status === 'menunggu'
                                ? 'text-blue-700'
                                : item.status === 'disetujui'
                                  ? 'text-blue-700'
                                  : 'text-slate-600'
                        "
                    >
                        <span class="flex items-center gap-1.5">
                            <QrCode
                                v-if="item.status === 'menunggu'"
                                class="size-4"
                            />
                            {{
                                item.status === 'menunggu'
                                    ? 'Scan QR & Proses Serah Terima'
                                    : item.status === 'disetujui'
                                      ? 'Lihat Unit & Proses Pengembalian'
                                      : 'Lihat Rincian Transaksi'
                            }}
                        </span>
                        <ChevronRight
                            class="size-4 transition-transform group-hover:translate-x-0.5"
                        />
                    </div>
                </Link>

                <!-- Quick Receipt & WA Reminder Actions for Approved / Returned Transactions -->
                <div
                    v-if="
                        item.status === 'disetujui' ||
                        item.status === 'dikembalikan'
                    "
                    class="flex flex-wrap gap-2 border-t border-slate-100 bg-white px-3 py-2.5"
                >
                    <a
                        :href="
                            strukShow.url(item.id_penyewaan, {
                                query: { format: 'thermal' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3 text-xs font-bold text-white shadow-2xs transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <Printer class="size-4" />
                        Struk Thermal
                    </a>
                    <a
                        :href="
                            strukShow.url(item.id_penyewaan, {
                                query: { format: 'a5' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-50 active:scale-[0.98]"
                    >
                        <FileText class="size-4" />
                        Bukti A5
                    </a>
                    <a
                        v-if="
                            item.status === 'disetujui' && item.wa_reminder_url
                        "
                        :href="item.wa_reminder_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 active:scale-[0.98]"
                    >
                        <MessageCircle class="size-4" />
                        Kirim Pengingat WA
                    </a>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="penyewaans.data.length === 0"
                class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-12 text-center shadow-2xs"
            >
                <ClipboardList class="size-9 text-slate-300" />
                <p class="text-sm font-semibold text-slate-900">
                    Antrean kosong
                </p>
                <p class="text-xs text-slate-500">
                    Tidak ada transaksi penyewaan pada tab ini.
                </p>
            </div>
        </div>

        <PaginationLinks
            :links="penyewaans.links"
            :from="penyewaans.from"
            :to="penyewaans.to"
            :total="penyewaans.total"
        />
    </div>
</template>
