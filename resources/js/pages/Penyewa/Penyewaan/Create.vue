<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, Calculator, PackagePlus } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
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

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Form Pengajuan Penyewaan
                </h1>
                <p class="text-sm text-muted-foreground">
                    Pilih peralatan, tentukan tanggal sewa, dan lihat kalkulasi
                    estimasi biaya secara otomatis.
                </p>
            </div>
            <Button as-child variant="outline" size="sm">
                <Link :href="katalogIndex()">
                    <ArrowLeft class="size-4" />
                    Kembali ke Katalog
                </Link>
            </Button>
        </div>

        <div
            v-if="quotaReached"
            class="flex items-start gap-2 rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive"
        >
            <AlertCircle class="mt-0.5 size-4 shrink-0" />
            <span>
                Kuota aktif Anda sudah penuh ({{ quota.active }}/{{
                    quota.max
                }}). Anda tidak dapat mengajukan transaksi baru sebelum
                menyelesaikan pengembalian alat yang sedang disewa.
            </span>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle class="text-base">Detail Pengajuan</CardTitle>
                    <CardDescription>
                        Tarif sewa akan dikunci (snapshot) pada saat pengajuan
                        dikirim.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="grid gap-2">
                            <Label for="sewa-barang">Pilih Peralatan</Label>
                            <select
                                id="sewa-barang"
                                v-model="form.id_barang"
                                required
                                :disabled="quotaReached"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 dark:bg-input/30"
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
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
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
                                />
                                <p
                                    v-if="selectedBarang"
                                    class="text-xs text-muted-foreground"
                                >
                                    Maks tersedia:
                                    {{ selectedBarang.stok_tersedia }}
                                </p>
                                <InputError
                                    :message="form.errors.jumlah_sewa"
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="sewa-tgl-mulai">Tanggal Sewa</Label>
                                <Input
                                    id="sewa-tgl-mulai"
                                    v-model="form.tgl_sewa"
                                    type="date"
                                    required
                                    :disabled="quotaReached"
                                />
                                <InputError :message="form.errors.tgl_sewa" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="sewa-tgl-kembali"
                                    >Rencana Kembali</Label
                                >
                                <Input
                                    id="sewa-tgl-kembali"
                                    v-model="form.tgl_kembali_rencana"
                                    type="date"
                                    :min="form.tgl_sewa"
                                    required
                                    :disabled="quotaReached"
                                />
                                <InputError
                                    :message="form.errors.tgl_kembali_rencana"
                                />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="sewa-keperluan">
                                Keperluan / Proyek
                            </Label>
                            <textarea
                                id="sewa-keperluan"
                                v-model="form.keperluan"
                                rows="3"
                                required
                                :disabled="quotaReached"
                                placeholder="Jelaskan keperluan penggunaan alat (misal: Liputan Seminar Kampus, Produksi Video Profil)"
                                class="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 dark:bg-input/30"
                            />
                            <InputError :message="form.errors.keperluan" />
                        </div>

                        <InputError
                            :message="
                                (form.errors as Record<string, string>).kuota
                            "
                        />

                        <div class="flex justify-end pt-2">
                            <Button
                                type="submit"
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
                </CardContent>
            </Card>

            <!-- Live Cost Estimator Card -->
            <Card class="h-fit">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Calculator class="size-4" />
                        Estimasi Biaya Sewa
                    </CardTitle>
                    <CardDescription>
                        Kalkulasi otomatis sebelum pengajuan dikirim.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div v-if="selectedBarang" class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted-foreground">Alat</span>
                            <span class="text-right font-medium">
                                {{ selectedBarang.nama_barang }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted-foreground"
                                >Tarif Harian</span
                            >
                            <span>
                                {{
                                    formatRupiah(
                                        selectedBarang.tarif_sewa_harian,
                                    )
                                }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted-foreground">Durasi</span>
                            <span>{{ durasiHari }} hari</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted-foreground">Jumlah</span>
                            <span>{{ form.jumlah_sewa }} unit</span>
                        </div>

                        <div
                            class="flex items-center justify-between border-t pt-3"
                        >
                            <span class="font-semibold">Total Estimasi</span>
                            <span class="text-lg font-bold text-primary">
                                {{ formatRupiah(estimasiBiaya) }}
                            </span>
                        </div>

                        <div
                            class="rounded-lg border bg-muted/30 p-3 text-xs text-muted-foreground"
                        >
                            Denda keterlambatan:
                            <strong>
                                {{
                                    formatRupiah(selectedBarang.denda_per_hari)
                                }}
                            </strong>
                            / hari / unit apabila pengembalian melewati tanggal
                            rencana.
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between border-t pt-3 text-xs"
                    >
                        <span class="text-muted-foreground">
                            Kuota Transaksi Aktif
                        </span>
                        <Badge
                            :variant="
                                quotaReached ? 'destructive' : 'secondary'
                            "
                        >
                            {{ quota.active }} / {{ quota.max }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
