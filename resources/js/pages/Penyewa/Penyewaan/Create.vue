<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Calculator,
    Info,
    PackagePlus,
    ShieldAlert,
} from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import { create, store } from '@/routes/penyewa/penyewaan';
import { formatRupiah } from '@/utils/format';

type BarangOption = {
    id_barang: number;
    nama_barang: string;
    merk_model: string | null;
    tipe_pelabelan: string;
    tarif_sewa_harian: string;
    denda_per_hari: string;
    stok_tersedia: number;
    kategori: {
        kode_kategori: string;
        nama_kategori: string;
        kode_warna: string;
    } | null;
};

const props = defineProps<{
    barangs: BarangOption[];
    selectedBarangId: number | null;
    quota: {
        active: number;
        max: number;
    };
    today: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Ajukan Sewa', href: create() },
        ],
    },
});

const defaultBarangId =
    props.selectedBarangId ?? props.barangs[0]?.id_barang ?? '';

const form = useForm({
    id_barang: defaultBarangId as string | number,
    jumlah_sewa: 1,
    tgl_sewa: props.today,
    tgl_kembali_rencana: props.today,
    keperluan: '',
});

const selectedBarang = computed<BarangOption | null>(
    () =>
        props.barangs.find((b) => b.id_barang === Number(form.id_barang)) ??
        null,
);

watch(selectedBarang, (barang) => {
    if (barang && form.jumlah_sewa > barang.stok_tersedia) {
        form.jumlah_sewa = Math.max(1, barang.stok_tersedia);
    }
});

const durasiHari = computed<number>(() => {
    if (!form.tgl_sewa || !form.tgl_kembali_rencana) {
        return 1;
    }

    const start = new Date(`${form.tgl_sewa}T00:00:00`);
    const end = new Date(`${form.tgl_kembali_rencana}T00:00:00`);
    const diffDays = Math.round(
        (end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24),
    );

    return Math.max(1, Number.isNaN(diffDays) ? 1 : diffDays);
});

const estimasiBiaya = computed<number>(() => {
    if (!selectedBarang.value) {
        return 0;
    }

    const tarif = Number(selectedBarang.value.tarif_sewa_harian) || 0;
    const jumlah = Math.max(1, Number(form.jumlah_sewa) || 1);

    return durasiHari.value * jumlah * tarif;
});

const quotaReached = computed(() => props.quota.active >= props.quota.max);

function submit(): void {
    form.post(store.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Ajukan Penyewaan" />

    <div class="flex flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Form Pengajuan Penyewaan
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pilih peralatan, tentukan periode sewa, dan periksa estimasi
                    biaya secara transparan sebelum mengajukan.
                </p>
            </div>
            <Button
                as-child
                variant="outline"
                size="sm"
                class="self-start border-slate-300 bg-white text-slate-700 hover:bg-slate-50 sm:self-auto"
            >
                <Link :href="katalogIndex()">
                    <ArrowLeft class="size-4" />
                    Kembali ke Katalog
                </Link>
            </Button>
        </div>

        <!-- Quota Reached Warning -->
        <div
            v-if="quotaReached"
            class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-rose-600" />
            <span>
                Kuota transaksi aktif Anda sudah penuh ({{ quota.active }}/{{
                    quota.max
                }}). Selesaikan pengembalian alat yang sedang disewa terlebih
                dahulu sebelum membuat pengajuan baru.
            </span>
        </div>

        <!-- 2-Column Desktop Layout -->
        <div class="grid items-start gap-6 lg:grid-cols-12">
            <!-- Left Column: Rental Request Form -->
            <div
                class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-7"
            >
                <div class="mb-5 border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">
                        Detail Pengajuan Alat
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Tarif sewa akan dikunci (snapshot) pada saat pengajuan
                        dikirim ke petugas.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="sewa-barang">Pilih Peralatan</Label>
                        <select
                            id="sewa-barang"
                            v-model="form.id_barang"
                            required
                            :disabled="quotaReached"
                            class="flex h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-blue-500/20 disabled:opacity-50"
                        >
                            <option
                                v-for="b in barangs"
                                :key="b.id_barang"
                                :value="b.id_barang"
                            >
                                [{{ b.kategori?.kode_kategori ?? '?' }}]
                                {{ b.nama_barang }} — Stok:
                                {{ b.stok_tersedia }} ({{
                                    formatRupiah(b.tarif_sewa_harian)
                                }}/hari)
                            </option>
                        </select>
                        <InputError :message="form.errors.id_barang" />

                        <!-- Selected Equipment Mini Summary -->
                        <div
                            v-if="selectedBarang"
                            class="mt-1 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5"
                        >
                            <div class="flex items-center gap-2.5">
                                <AssetCodeTag
                                    v-if="selectedBarang.kategori"
                                    :code="
                                        selectedBarang.kategori.kode_kategori
                                    "
                                    :color-hex="
                                        selectedBarang.kategori.kode_warna
                                    "
                                />
                                <div class="text-xs">
                                    <p class="font-semibold text-slate-900">
                                        {{ selectedBarang.nama_barang }}
                                    </p>
                                    <p
                                        v-if="selectedBarang.merk_model"
                                        class="text-slate-500"
                                    >
                                        {{ selectedBarang.merk_model }}
                                    </p>
                                </div>
                            </div>
                            <StatusBadge
                                :status="
                                    selectedBarang.stok_tersedia > 0
                                        ? 'tersedia'
                                        : 'habis'
                                "
                                :label="`Stok: ${selectedBarang.stok_tersedia} unit`"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="sewa-tgl-mulai">Tanggal Mulai</Label>
                            <Input
                                id="sewa-tgl-mulai"
                                v-model="form.tgl_sewa"
                                type="date"
                                required
                                :disabled="quotaReached"
                                class="h-10 border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                            />
                            <InputError :message="form.errors.tgl_sewa" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="sewa-tgl-kembali"
                                >Tanggal Kembali Rencana</Label
                            >
                            <Input
                                id="sewa-tgl-kembali"
                                v-model="form.tgl_kembali_rencana"
                                type="date"
                                :min="form.tgl_sewa"
                                required
                                :disabled="quotaReached"
                                class="h-10 border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                            />
                            <InputError
                                :message="form.errors.tgl_kembali_rencana"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="sewa-jumlah">Jumlah Unit</Label>
                            <Input
                                id="sewa-jumlah"
                                v-model.number="form.jumlah_sewa"
                                type="number"
                                min="1"
                                :max="selectedBarang?.stok_tersedia ?? 1"
                                required
                                :disabled="quotaReached"
                                class="h-10 border-slate-200 bg-slate-50/70 tabular-nums focus-visible:bg-white"
                            />
                            <p
                                v-if="selectedBarang"
                                class="text-[11px] text-slate-500 tabular-nums"
                            >
                                Maks tersedia:
                                {{ selectedBarang.stok_tersedia }} unit
                            </p>
                            <InputError :message="form.errors.jumlah_sewa" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="sewa-keperluan">
                            Keperluan / Catatan Proyek
                        </Label>
                        <textarea
                            id="sewa-keperluan"
                            v-model="form.keperluan"
                            rows="3"
                            required
                            :disabled="quotaReached"
                            placeholder="Jelaskan keperluan penggunaan alat (misal: Liputan Seminar Kampus, Produksi Video Profil)"
                            class="flex min-h-24 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-blue-500/20 disabled:opacity-50"
                        />
                        <InputError :message="form.errors.keperluan" />
                    </div>

                    <InputError
                        :message="(form.errors as Record<string, string>).kuota"
                    />

                    <div
                        class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4"
                    >
                        <Button as-child variant="outline">
                            <Link :href="katalogIndex()">Batal</Link>
                        </Button>
                        <Button
                            type="submit"
                            class="bg-blue-600 px-5 text-white hover:bg-blue-700"
                            :disabled="
                                form.processing ||
                                quotaReached ||
                                !selectedBarang
                            "
                        >
                            <PackagePlus class="size-4" />
                            {{
                                form.processing
                                    ? 'Mengirim Pengajuan...'
                                    : 'Kirim Pengajuan Sewa'
                            }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Right Column: Sticky Real-Time Cost Summary Card -->
            <aside
                class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs lg:sticky lg:top-24 lg:col-span-5"
            >
                <div
                    class="flex items-center gap-2.5 border-b border-slate-100 pb-4"
                >
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <Calculator class="size-4.5" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Ringkasan Biaya Real-Time
                        </h2>
                        <p class="text-xs text-slate-500">
                            Estimasi otomatis sebelum pengajuan dikirim.
                        </p>
                    </div>
                </div>

                <div v-if="selectedBarang" class="mt-4 space-y-4">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">Peralatan</dt>
                            <dd class="text-right font-semibold text-slate-900">
                                {{ selectedBarang.nama_barang }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Tarif Sewa Harian</dt>
                            <dd class="font-medium text-slate-900">
                                <CurrencyText
                                    :amount="selectedBarang.tarif_sewa_harian"
                                    free-label="Gratis"
                                />
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Durasi Sewa</dt>
                            <dd class="font-medium text-slate-900 tabular-nums">
                                {{ durasiHari }} hari
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Jumlah Unit</dt>
                            <dd class="font-medium text-slate-900 tabular-nums">
                                {{ form.jumlah_sewa }} unit
                            </dd>
                        </div>
                    </dl>

                    <!-- Transparent Formula Pill -->
                    <div
                        class="rounded-xl border border-blue-200/80 bg-blue-50/60 p-4"
                    >
                        <p
                            class="text-[11px] font-medium text-blue-800/80 tabular-nums"
                        >
                            <CurrencyText
                                :amount="selectedBarang.tarif_sewa_harian"
                            />
                            × {{ durasiHari }} hari ×
                            {{ form.jumlah_sewa }} unit
                        </p>
                        <div
                            class="mt-1.5 flex items-baseline justify-between gap-2"
                        >
                            <span class="text-sm font-semibold text-slate-900">
                                Total Estimasi Sewa
                            </span>
                            <span class="text-xl font-bold text-blue-700">
                                <CurrencyText
                                    :amount="estimasiBiaya"
                                    free-label="Gratis"
                                />
                            </span>
                        </div>
                    </div>

                    <!-- Rules & Late Fee Info Box -->
                    <div
                        class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600"
                    >
                        <div class="flex items-start gap-2">
                            <Info
                                class="mt-0.5 size-3.5 shrink-0 text-blue-600"
                            />
                            <div
                                class="flex flex-1 items-center justify-between gap-2"
                            >
                                <span>Batas kuota sewa aktif</span>
                                <StatusBadge
                                    :status="
                                        quotaReached ? 'terlambat' : 'tersedia'
                                    "
                                    :label="`${quota.active} / ${quota.max} Aktif`"
                                    :show-dot="false"
                                />
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2 border-t border-slate-200/70 pt-2.5"
                        >
                            <ShieldAlert
                                class="mt-0.5 size-3.5 shrink-0 text-amber-600"
                            />
                            <p class="leading-relaxed">
                                Denda keterlambatan berlaku sebesar
                                <strong class="text-slate-900">
                                    <CurrencyText
                                        :amount="selectedBarang.denda_per_hari"
                                        suffix="/hari/unit"
                                    />
                                </strong>
                                jika pengembalian melewati tanggal rencana.
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500"
                >
                    Pilih peralatan terlebih dahulu untuk menampilkan estimasi
                    biaya sewa.
                </div>
            </aside>
        </div>
    </div>
</template>
