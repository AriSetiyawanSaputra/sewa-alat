<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Calendar,
    ChevronRight,
    FileText,
    MessageCircle,
    PackageCheck,
    Printer,
    QrCode,
    Search,
    User as UserIcon,
} from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import QrScanner from '@/components/QrScanner.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { unitLookup } from '@/routes/petugas';
import { index, lunasDenda, show } from '@/routes/petugas/pengembalian';
import { show as strukShow } from '@/routes/struk';
import { formatTanggal } from '@/utils/format';

type ActiveRental = {
    id_penyewaan: number;
    kode_transaksi: string;
    jumlah_sewa: number;
    tgl_kembali_rencana: string;
    wa_reminder_url?: string | null;
    penyewa: {
        name: string;
        no_hp: string | null;
    } | null;
    barang: {
        nama_barang: string;
    } | null;
    units: {
        id: number;
        unit: {
            kode_aset: string;
        } | null;
    }[];
};

type RecentReturn = {
    id_pengembalian: number;
    tgl_kembali: string;
    hari_terlambat: number;
    total_denda: string;
    status_denda: 'tidak_ada' | 'belum_lunas' | 'lunas';
    penyewaan: {
        id_penyewaan: number;
        kode_transaksi: string;
        penyewa: { name: string } | null;
        barang: { nama_barang: string } | null;
    } | null;
};

const props = defineProps<{
    activeRentals: ActiveRental[];
    recentReturns: RecentReturn[];
    today: string;
    filters: {
        search: string;
    };
}>();

defineOptions({
    layout: {
        title: 'Pengembalian Alat',
    },
});

const search = ref(props.filters.search);
const scannerRef = ref<InstanceType<typeof QrScanner> | null>(null);
const isLookingUp = ref(false);
const scanFeedbackStatus = ref<'idle' | 'success' | 'error'>('idle');
const scanFeedbackMessage = ref<string | null>(null);

async function handleScanToReturn(kodeAset: string): Promise<void> {
    if (isLookingUp.value) {
        return;
    }

    isLookingUp.value = true;

    try {
        const response = await fetch(unitLookup.url(kodeAset), {
            headers: { Accept: 'application/json' },
        });
        const data = (await response.json()) as {
            found?: boolean;
            message?: string;
            active_penyewaan?: {
                id_penyewaan: number;
                kode_transaksi: string;
            } | null;
        };

        if (!response.ok || !data.found) {
            const msg = data.message ?? `Unit ${kodeAset} tidak ditemukan.`;
            scannerRef.value?.playErrorFeedback();
            scanFeedbackStatus.value = 'error';
            scanFeedbackMessage.value = msg;
            toast.error(msg);
            return;
        }

        if (!data.active_penyewaan) {
            const msg = `Unit ${kodeAset} tidak sedang tercatat dalam transaksi sewa aktif.`;
            scannerRef.value?.playErrorFeedback();
            scanFeedbackStatus.value = 'error';
            scanFeedbackMessage.value = msg;
            toast.error(msg);
            return;
        }

        scanFeedbackStatus.value = 'success';
        scanFeedbackMessage.value = `Transaksi ${data.active_penyewaan.kode_transaksi} ditemukan. Membuka form pengembalian...`;
        router.visit(show.url(data.active_penyewaan.id_penyewaan));
    } catch {
        const msg = 'Gagal memeriksa kode aset ke server.';
        scannerRef.value?.playErrorFeedback();
        scanFeedbackStatus.value = 'error';
        scanFeedbackMessage.value = msg;
        toast.error(msg);
    } finally {
        isLookingUp.value = false;
    }
}

function applySearch(): void {
    router.get(
        index.url(),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function isOverdue(tglRencana: string): boolean {
    return tglRencana.slice(0, 10) < props.today;
}

function markPaid(idPengembalian: number): void {
    router.patch(lunasDenda.url(idPengembalian), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Pengembalian Alat" />

    <div class="flex flex-col gap-4">
        <!-- Fast Scan QR / Manual Asset Code to Locate Active Rental -->
        <section
            class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <div class="flex items-center gap-2">
                <div
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                >
                    <QrCode class="size-4" />
                </div>
                <div>
                    <h1 class="text-sm font-bold text-slate-900">
                        Scan QR Unit Kembali
                    </h1>
                    <p class="text-xs text-slate-500">
                        Pindai stiker QR atau ketik kode aset untuk langsung
                        membuka transaksi pengembalian.
                    </p>
                </div>
            </div>

            <QrScanner
                ref="scannerRef"
                manual-placeholder="Ketik kode aset kembali (mis. CAM-0001)"
                manual-button-label="Buka"
                :disabled="isLookingUp"
                :feedback-status="scanFeedbackStatus"
                :feedback-message="scanFeedbackMessage"
                @scan="handleScanToReturn"
            />
        </section>

        <!-- Search Filter -->
        <form @submit.prevent="applySearch" class="flex gap-2">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-3 left-3.5 size-4 text-slate-400"
                />
                <Input
                    v-model="search"
                    placeholder="Cari kode transaksi, kode aset, penyewa..."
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

        <!-- Active Rentals Awaiting Return -->
        <section class="space-y-2.5">
            <h2
                class="px-0.5 text-xs font-semibold tracking-wider text-slate-500 uppercase tabular-nums"
            >
                Sedang Disewa ({{ activeRentals.length }})
            </h2>

            <div
                v-for="rental in activeRentals"
                :key="rental.id_penyewaan"
                class="overflow-hidden rounded-xl border bg-white shadow-2xs transition-all hover:border-blue-300"
                :class="
                    isOverdue(rental.tgl_kembali_rencana)
                        ? 'border-rose-300'
                        : 'border-slate-200'
                "
            >
                <Link
                    :href="show(rental.id_penyewaan)"
                    class="group block space-y-2.5 p-4 active:scale-[0.995]"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <AssetCodeTag :code="rental.kode_transaksi" />
                            <StatusBadge
                                v-if="isOverdue(rental.tgl_kembali_rencana)"
                                status="terlambat"
                                label="Melewati Tenggat"
                            />
                            <StatusBadge
                                v-else
                                status="disewa"
                                label="Sedang Disewa"
                            />
                        </div>
                        <ChevronRight
                            class="size-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5"
                        />
                    </div>

                    <div>
                        <p class="text-base font-bold text-slate-900">
                            {{ rental.barang?.nama_barang ?? '-' }}
                            <span
                                class="text-sm font-medium text-slate-500 tabular-nums"
                            >
                                × {{ rental.jumlah_sewa }}
                            </span>
                        </p>
                        <div
                            class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500"
                        >
                            <span
                                class="flex items-center gap-1 font-medium text-slate-700"
                            >
                                <UserIcon class="size-3.5 text-slate-400" />
                                {{ rental.penyewa?.name ?? '-' }}
                            </span>
                            <span
                                class="flex items-center gap-1 tabular-nums"
                                :class="
                                    isOverdue(rental.tgl_kembali_rencana)
                                        ? 'font-semibold text-rose-700'
                                        : ''
                                "
                            >
                                <Calendar class="size-3.5" />
                                Tenggat:
                                {{ formatTanggal(rental.tgl_kembali_rencana) }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="rental.units.length > 0"
                        class="flex flex-wrap gap-1.5 pt-0.5"
                    >
                        <AssetCodeTag
                            v-for="u in rental.units"
                            :key="u.id"
                            :code="u.unit?.kode_aset ?? '-'"
                        />
                    </div>
                </Link>

                <div
                    class="flex flex-wrap gap-2 border-t border-slate-100 bg-slate-50/70 px-3 py-2.5"
                >
                    <a
                        :href="
                            strukShow.url(rental.id_penyewaan, {
                                query: { format: 'thermal' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-blue-800 transition hover:bg-blue-100 active:scale-[0.98]"
                    >
                        <Printer class="size-4" />
                        Struk Thermal
                    </a>
                    <a
                        :href="
                            strukShow.url(rental.id_penyewaan, {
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
                        v-if="rental.wa_reminder_url"
                        :href="rental.wa_reminder_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 active:scale-[0.98]"
                    >
                        <MessageCircle class="size-4" />
                        Kirim Pengingat WA
                    </a>
                </div>
            </div>

            <div
                v-if="activeRentals.length === 0"
                class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-10 text-center shadow-2xs"
            >
                <PackageCheck class="size-9 text-slate-300" />
                <p class="text-sm font-semibold text-slate-900">
                    Tidak ada alat yang sedang disewa
                </p>
            </div>
        </section>

        <!-- Recent Returns & Unpaid Fines -->
        <section
            v-if="recentReturns.length > 0"
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <h2 class="mb-2 text-sm font-bold text-slate-900">
                Riwayat Pengembalian Terbaru
            </h2>

            <div class="divide-y divide-slate-100">
                <div
                    v-for="ret in recentReturns"
                    :key="ret.id_pengembalian"
                    class="flex flex-col gap-2.5 py-3 text-xs"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="min-w-0 space-y-1">
                            <AssetCodeTag
                                :code="ret.penyewaan?.kode_transaksi ?? '-'"
                            />
                            <p class="truncate font-medium text-slate-800">
                                {{ ret.penyewaan?.penyewa?.name ?? '-' }} ·
                                {{ ret.penyewaan?.barang?.nama_barang ?? '-' }}
                            </p>
                            <p class="text-[11px] text-slate-500 tabular-nums">
                                Kembali: {{ formatTanggal(ret.tgl_kembali) }} ·
                                Denda:
                                <CurrencyText
                                    :amount="ret.total_denda"
                                    class="font-bold text-slate-800"
                                />
                            </p>
                        </div>

                        <div class="shrink-0">
                            <Button
                                v-if="ret.status_denda === 'belum_lunas'"
                                size="sm"
                                class="min-h-[40px] rounded-lg bg-rose-600 px-3 text-xs font-semibold text-white hover:bg-rose-700"
                                @click="markPaid(ret.id_pengembalian)"
                            >
                                Lunasi Denda
                            </Button>
                            <StatusBadge
                                v-else
                                :status="ret.status_denda"
                                :label="
                                    ret.status_denda === 'lunas'
                                        ? 'Denda Lunas'
                                        : 'Tepat Waktu'
                                "
                            />
                        </div>
                    </div>

                    <div v-if="ret.penyewaan" class="grid grid-cols-2 gap-2">
                        <a
                            :href="
                                strukShow.url(ret.penyewaan.id_penyewaan, {
                                    query: { format: 'thermal' },
                                })
                            "
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3 text-xs font-bold text-white shadow-2xs transition hover:bg-blue-700 active:scale-[0.98]"
                        >
                            <Printer class="size-4" />
                            Struk Thermal
                        </a>
                        <a
                            :href="
                                strukShow.url(ret.penyewaan.id_penyewaan, {
                                    query: { format: 'a5' },
                                })
                            "
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-50 active:scale-[0.98]"
                        >
                            <FileText class="size-4" />
                            Bukti A5
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
