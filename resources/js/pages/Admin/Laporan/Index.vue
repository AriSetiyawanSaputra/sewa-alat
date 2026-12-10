<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Boxes,
    ClipboardCheck,
    Download,
    ExternalLink,
    FileBarChart2,
    FileText,
    ShieldAlert,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AssetCodeTag from '@/components/shared/AssetCodeTag.vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import {
    beritaAcaraOpname,
    denda,
    index,
    inventarisAset,
    pendapatanSewa,
} from '@/routes/admin/laporan';
import { formatTanggal } from '@/utils/format';

type KategoriOption = {
    id_kategori: number;
    kode_kategori: string;
    nama_kategori: string;
    kode_warna: string;
};

type OpnameSummary = {
    id_opname: number;
    lokasi_gudang: string;
    tgl_opname: string;
    status: 'berjalan' | 'selesai';
    cocok_count: number;
    salah_lokasi_count: number;
    hilang_count: number;
    petugas: { name: string } | null;
};

const props = defineProps<{
    kategoris: KategoriOption[];
    lokasiOptions: string[];
    opnames: OpnameSummary[];
    defaultPeriode: {
        tgl_mulai: string;
        tgl_selesai: string;
    };
    summary: {
        totalTransaksi: number;
        pendapatanLunas: number;
        pendapatanBelumBayar: number;
        totalDendaLunas: number;
        totalDendaBelumLunas: number;
        unitTersedia: number;
        unitDipinjam: number;
        unitRusak: number;
        unitHilang: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Laporan PDF', href: index() },
        ],
    },
});

const pendapatanMulai = ref(props.defaultPeriode.tgl_mulai);
const pendapatanSelesai = ref(props.defaultPeriode.tgl_selesai);

const dendaMulai = ref(props.defaultPeriode.tgl_mulai);
const dendaSelesai = ref(props.defaultPeriode.tgl_selesai);
const dendaStatus = ref('');

const asetLokasi = ref('');
const asetKategori = ref('');
const asetStatus = ref('');

function buildQuery(
    baseUrl: string,
    params: Record<string, string | undefined>,
): string {
    const query = new URLSearchParams();
    for (const [key, val] of Object.entries(params)) {
        if (val) {
            query.set(key, val);
        }
    }
    const qs = query.toString();
    return qs ? `${baseUrl}?${qs}` : baseUrl;
}

const pendapatanStreamUrl = computed(() =>
    buildQuery(pendapatanSewa.url(), {
        tgl_mulai: pendapatanMulai.value,
        tgl_selesai: pendapatanSelesai.value,
        mode: 'stream',
    }),
);
const pendapatanDownloadUrl = computed(() =>
    buildQuery(pendapatanSewa.url(), {
        tgl_mulai: pendapatanMulai.value,
        tgl_selesai: pendapatanSelesai.value,
        mode: 'download',
    }),
);

const dendaStreamUrl = computed(() =>
    buildQuery(denda.url(), {
        tgl_mulai: dendaMulai.value,
        tgl_selesai: dendaSelesai.value,
        status_denda: dendaStatus.value,
        mode: 'stream',
    }),
);
const dendaDownloadUrl = computed(() =>
    buildQuery(denda.url(), {
        tgl_mulai: dendaMulai.value,
        tgl_selesai: dendaSelesai.value,
        status_denda: dendaStatus.value,
        mode: 'download',
    }),
);

const asetStreamUrl = computed(() =>
    buildQuery(inventarisAset.url(), {
        lokasi_gudang: asetLokasi.value,
        id_kategori: asetKategori.value,
        status_unit: asetStatus.value,
        mode: 'stream',
    }),
);
const asetDownloadUrl = computed(() =>
    buildQuery(inventarisAset.url(), {
        lokasi_gudang: asetLokasi.value,
        id_kategori: asetKategori.value,
        status_unit: asetStatus.value,
        mode: 'download',
    }),
);
</script>

<template>
    <Head title="Laporan Keuangan & Aset PDF" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Pusat Laporan Keuangan, Aset &amp; Stock Opname
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Saring periode tanggal atau lokasi gudang untuk pratinjau
                langsung maupun mengunduh dokumen laporan PDF resmi SewaAlat.
            </p>
        </div>

        <!-- 4-Column Financial & Asset Summary KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Pendapatan Sewa Lunas
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-slate-900"
                        >
                            <CurrencyText :amount="summary.pendapatanLunas" />
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                    >
                        <Wallet class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    <span>Belum bayar</span>
                    <span class="font-semibold text-amber-700">
                        <CurrencyText :amount="summary.pendapatanBelumBayar" />
                    </span>
                </div>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Total Denda Terkumpul
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-slate-900"
                        >
                            <CurrencyText :amount="summary.totalDendaLunas" />
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600"
                    >
                        <AlertTriangle class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    <span>Denda belum lunas</span>
                    <span class="font-semibold text-rose-700">
                        <CurrencyText :amount="summary.totalDendaBelumLunas" />
                    </span>
                </div>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Aset Tersedia / Dipinjam
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                        >
                            {{ summary.unitTersedia }}
                            <span class="text-base font-normal text-slate-400">
                                / {{ summary.unitDipinjam }}
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                    >
                        <Boxes class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 tabular-nums"
                >
                    <span>Total transaksi tercatat</span>
                    <span class="font-semibold text-slate-800">
                        {{ summary.totalTransaksi }}
                    </span>
                </div>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Aset Rusak / Hilang
                        </p>
                        <p
                            class="mt-2 text-2xl font-bold tracking-tight text-rose-600 tabular-nums"
                        >
                            {{ summary.unitRusak }}
                            <span class="text-base font-normal text-slate-400">
                                / {{ summary.unitHilang }}
                            </span>
                        </p>
                    </div>
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600"
                    >
                        <ShieldAlert class="size-5" />
                    </div>
                </div>
                <div
                    class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500"
                >
                    Perlu tindak lanjut audit &amp; perawatan
                </div>
            </div>
        </div>

        <!-- 3 Main Report Export Panels -->
        <div class="grid gap-6 lg:grid-cols-3">
            <!-- 1. Laporan Pendapatan Sewa -->
            <div
                class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div>
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                        >
                            <Wallet class="size-4.5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">
                                1. Pendapatan Sewa
                            </h2>
                            <p class="text-xs text-slate-500">
                                Rekap sewa, status lunas/piutang &amp; periode.
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label
                                for="pendapatan-mulai"
                                class="text-xs text-slate-600"
                            >
                                Dari Tanggal
                            </Label>
                            <Input
                                id="pendapatan-mulai"
                                v-model="pendapatanMulai"
                                type="date"
                                class="border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label
                                for="pendapatan-selesai"
                                class="text-xs text-slate-600"
                            >
                                Sampai Tanggal
                            </Label>
                            <Input
                                id="pendapatan-selesai"
                                v-model="pendapatanSelesai"
                                type="date"
                                class="border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                            />
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4">
                    <Button
                        as-child
                        size="sm"
                        class="flex-1 bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    >
                        <a
                            :href="pendapatanStreamUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <FileBarChart2 class="size-4" />
                            Pratinjau PDF
                            <ExternalLink class="size-3" />
                        </a>
                    </Button>
                    <Button
                        as-child
                        size="sm"
                        variant="outline"
                        class="border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        <a :href="pendapatanDownloadUrl">
                            <Download class="size-4" />
                            Unduh
                        </a>
                    </Button>
                </div>
            </div>

            <!-- 2. Laporan Denda Keterlambatan -->
            <div
                class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div>
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600"
                        >
                            <AlertTriangle class="size-4.5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">
                                2. Denda Keterlambatan
                            </h2>
                            <p class="text-xs text-slate-500">
                                Pengembalian terlambat &amp; status pelunasan.
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-3">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <Label
                                    for="denda-mulai"
                                    class="text-xs text-slate-600"
                                >
                                    Dari Tanggal
                                </Label>
                                <Input
                                    id="denda-mulai"
                                    v-model="dendaMulai"
                                    type="date"
                                    class="border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label
                                    for="denda-selesai"
                                    class="text-xs text-slate-600"
                                >
                                    Sampai Tanggal
                                </Label>
                                <Input
                                    id="denda-selesai"
                                    v-model="dendaSelesai"
                                    type="date"
                                    class="border-slate-200 bg-slate-50/70 focus-visible:bg-white"
                                />
                            </div>
                        </div>
                        <div class="grid gap-1.5">
                            <Label
                                for="denda-status"
                                class="text-xs text-slate-600"
                            >
                                Status Denda
                            </Label>
                            <select
                                id="denda-status"
                                v-model="dendaStatus"
                                class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option value="">Semua Status Denda</option>
                                <option value="belum_lunas">Belum Lunas</option>
                                <option value="lunas">Sudah Lunas</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4">
                    <Button
                        as-child
                        size="sm"
                        class="flex-1 bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    >
                        <a
                            :href="dendaStreamUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <FileBarChart2 class="size-4" />
                            Pratinjau PDF
                            <ExternalLink class="size-3" />
                        </a>
                    </Button>
                    <Button
                        as-child
                        size="sm"
                        variant="outline"
                        class="border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        <a :href="dendaDownloadUrl">
                            <Download class="size-4" />
                            Unduh
                        </a>
                    </Button>
                </div>
            </div>

            <!-- 3. Laporan Kondisi & Status Inventaris Aset -->
            <div
                class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs"
            >
                <div>
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600"
                        >
                            <Boxes class="size-4.5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">
                                3. Inventaris &amp; Kondisi Aset
                            </h2>
                            <p class="text-xs text-slate-500">
                                Daftar unit fisik, lokasi rak &amp; kondisi
                                alat.
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-3">
                        <div class="grid gap-1.5">
                            <Label
                                for="aset-lokasi"
                                class="text-xs text-slate-600"
                            >
                                Lokasi Gudang
                            </Label>
                            <select
                                id="aset-lokasi"
                                v-model="asetLokasi"
                                class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option value="">Semua Gudang</option>
                                <option
                                    v-for="lok in lokasiOptions"
                                    :key="lok"
                                    :value="lok"
                                >
                                    {{ lok }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <select
                                v-model="asetKategori"
                                class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option value="">Semua Kategori</option>
                                <option
                                    v-for="kat in kategoris"
                                    :key="kat.id_kategori"
                                    :value="String(kat.id_kategori)"
                                >
                                    {{ kat.kode_kategori }} —
                                    {{ kat.nama_kategori }}
                                </option>
                            </select>
                            <select
                                v-model="asetStatus"
                                class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            >
                                <option value="">Semua Status</option>
                                <option value="tersedia">Tersedia</option>
                                <option value="dipinjam">Dipinjam</option>
                                <option value="rusak">Rusak</option>
                                <option value="hilang">Hilang</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4">
                    <Button
                        as-child
                        size="sm"
                        class="flex-1 bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    >
                        <a
                            :href="asetStreamUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <FileBarChart2 class="size-4" />
                            Pratinjau PDF
                            <ExternalLink class="size-3" />
                        </a>
                    </Button>
                    <Button
                        as-child
                        size="sm"
                        variant="outline"
                        class="border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        <a :href="asetDownloadUrl">
                            <Download class="size-4" />
                            Unduh
                        </a>
                    </Button>
                </div>
            </div>
        </div>

        <!-- 4. Berita Acara Stock Opname Table Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div
                class="flex items-center gap-3 border-b border-slate-200 px-5 py-4"
            >
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                >
                    <ClipboardCheck class="size-4.5" />
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        4. Berita Acara Hasil Stock Opname Gudang
                    </h2>
                    <p class="text-xs text-slate-500">
                        Ekspor dokumen berita acara resmi dari sesi stock opname
                        yang telah dilaksanakan petugas gudang.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Sesi Opname</th>
                            <th class="px-5 py-3">Lokasi Gudang</th>
                            <th class="px-5 py-3">Tanggal &amp; Petugas</th>
                            <th class="px-5 py-3">
                                Temuan (Cocok / Salah / Hilang)
                            </th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">
                                Berita Acara PDF
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="op in opnames"
                            :key="op.id_opname"
                            class="transition-colors hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3.5">
                                <AssetCodeTag :code="`OPN-#${op.id_opname}`" />
                            </td>
                            <td
                                class="px-5 py-3.5 font-semibold text-slate-900"
                            >
                                {{ op.lokasi_gudang }}
                            </td>
                            <td
                                class="px-5 py-3.5 text-xs text-slate-600 tabular-nums"
                            >
                                {{ formatTanggal(op.tgl_opname) }} ·
                                {{ op.petugas?.name ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums">
                                <span class="font-bold text-emerald-700">
                                    {{ op.cocok_count }}
                                </span>
                                <span class="mx-1 text-slate-300">/</span>
                                <span class="font-bold text-amber-700">
                                    {{ op.salah_lokasi_count }}
                                </span>
                                <span class="mx-1 text-slate-300">/</span>
                                <span class="font-bold text-rose-700">
                                    {{ op.hilang_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <StatusBadge :status="op.status" />
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div
                                    class="flex items-center justify-end gap-1.5"
                                >
                                    <Button
                                        as-child
                                        size="sm"
                                        variant="outline"
                                        class="border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                                    >
                                        <a
                                            :href="
                                                beritaAcaraOpname.url(
                                                    op.id_opname,
                                                )
                                            "
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <FileText class="size-3.5" />
                                            Pratinjau
                                        </a>
                                    </Button>
                                    <Button
                                        as-child
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Unduh Berita Acara PDF"
                                    >
                                        <a
                                            :href="`${beritaAcaraOpname.url(op.id_opname)}?mode=download`"
                                        >
                                            <Download class="size-4" />
                                        </a>
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="opnames.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Belum ada sesi stock opname yang tercatat.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
