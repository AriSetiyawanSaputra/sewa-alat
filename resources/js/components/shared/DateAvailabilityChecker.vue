<script setup lang="ts">
import {
    AlertCircle,
    Calendar,
    CheckCircle2,
    Clock,
    Loader2,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ketersediaan } from '@/routes/katalog';
import { formatTanggal } from '@/utils/format';

type BookedRange = {
    kode_transaksi: string;
    tgl_sewa: string;
    tgl_kembali_rencana: string;
    jumlah: number;
    status: string;
};

type AvailabilityResponse = {
    id_barang: number;
    nama_barang: string;
    tgl_mulai: string;
    tgl_selesai: string;
    usable_stock: number;
    booked_qty: number;
    available_qty: number;
    is_available: boolean;
    booked_ranges: BookedRange[];
};

const props = defineProps<{
    barangId: number;
    initialStart?: string;
    initialEnd?: string;
}>();

const todayIso = new Date().toISOString().slice(0, 10);
const tomorrowIso = new Date(Date.now() + 86400000).toISOString().slice(0, 10);

const tglMulai = ref(props.initialStart || todayIso);
const tglSelesai = ref(props.initialEnd || tomorrowIso);
const loading = ref(false);
const errorMessage = ref<string | null>(null);
const result = ref<AvailabilityResponse | null>(null);

async function checkAvailability(): Promise<void> {
    if (!props.barangId || !tglMulai.value || !tglSelesai.value) {
        return;
    }

    if (tglSelesai.value < tglMulai.value) {
        tglSelesai.value = tglMulai.value;
    }

    loading.value = true;
    errorMessage.value = null;

    try {
        const url = ketersediaan.url(props.barangId, {
            query: {
                tgl_mulai: tglMulai.value,
                tgl_selesai: tglSelesai.value,
            },
        });

        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            errorMessage.value = 'Gagal memeriksa ketersediaan tanggal.';
            result.value = null;
            return;
        }

        result.value = (await response.json()) as AvailabilityResponse;
    } catch {
        errorMessage.value = 'Koneksi terganggu saat mengecek jadwal.';
        result.value = null;
    } finally {
        loading.value = false;
    }
}

watch(
    () => [props.barangId, tglMulai.value, tglSelesai.value],
    () => {
        void checkAvailability();
    },
    { immediate: true },
);
</script>

<template>
    <div
        class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5"
    >
        <div class="flex items-center justify-between gap-2">
            <div
                class="flex items-center gap-1.5 text-xs font-semibold text-slate-800"
            >
                <Calendar class="size-3.5 text-blue-600" />
                <span>Cek Ketersediaan Rentang Tanggal</span>
            </div>
            <Loader2
                v-if="loading"
                class="size-3.5 animate-spin text-blue-600"
            />
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <div class="space-y-1">
                <Label class="text-[11px] text-slate-500">Tanggal Mulai</Label>
                <Input
                    v-model="tglMulai"
                    type="date"
                    :min="todayIso"
                    class="h-9 bg-white text-xs tabular-nums"
                />
            </div>
            <div class="space-y-1">
                <Label class="text-[11px] text-slate-500"
                    >Tanggal Selesai</Label
                >
                <Input
                    v-model="tglSelesai"
                    type="date"
                    :min="tglMulai"
                    class="h-9 bg-white text-xs tabular-nums"
                />
            </div>
        </div>

        <div
            v-if="errorMessage"
            class="flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
        >
            <AlertCircle class="size-3.5 shrink-0" />
            <span>{{ errorMessage }}</span>
        </div>

        <div
            v-else-if="result"
            class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs font-semibold"
            :class="
                result.available_qty > 0
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                    : 'border-rose-200 bg-rose-50 text-rose-700'
            "
        >
            <span class="flex items-center gap-1.5">
                <CheckCircle2
                    v-if="result.available_qty > 0"
                    class="size-4 shrink-0 text-emerald-600"
                />
                <AlertCircle v-else class="size-4 shrink-0 text-rose-600" />
                {{
                    result.available_qty > 0
                        ? `Tersedia ${result.available_qty} dari ${result.usable_stock} unit`
                        : 'Penuh / Tidak tersedia di tanggal ini'
                }}
            </span>
            <span
                v-if="result.booked_qty > 0"
                class="text-[11px] font-medium tabular-nums opacity-85"
            >
                {{ result.booked_qty }} terpesan
            </span>
        </div>

        <div
            v-if="result && result.booked_ranges.length > 0"
            class="space-y-1.5 border-t border-slate-200/80 pt-2.5"
        >
            <p
                class="flex items-center gap-1 text-[11px] font-semibold text-slate-600"
            >
                <Clock class="size-3 text-amber-600" />
                Jadwal Terpesan Mendatang:
            </p>
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-for="r in result.booked_ranges"
                    :key="r.kode_transaksi"
                    class="inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 tabular-nums"
                >
                    {{ formatTanggal(r.tgl_sewa) }} –
                    {{ formatTanggal(r.tgl_kembali_rencana) }}
                    <span class="font-semibold">({{ r.jumlah }} unit)</span>
                </span>
            </div>
        </div>
    </div>
</template>
