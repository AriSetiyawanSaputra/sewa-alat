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
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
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
import {
    beritaAcaraOpname,
    denda,
    index,
    inventarisAset,
    pendapatanSewa,
} from '@/routes/admin/laporan';
import { formatRupiah, formatTanggal } from '@/utils/format';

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
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                Pusat Laporan Keuangan, Aset &amp; Stock Opname
            </h1>
            <p class="text-sm text-muted-foreground">
                Saring periode atau lokasi gudang untuk pratinjau langsung
                maupun mengunduh dokumen laporan PDF resmi SewaAlat.
            </p>
        </div>

        <!-- Ringkasan Angka Cepat -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Pendapatan Sewa Lunas</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-xl font-bold">
                        {{ formatRupiah(summary.pendapatanLunas) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Belum bayar:
                        {{ formatRupiah(summary.pendapatanBelumBayar) }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Total Denda Terkumpul</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-xl font-bold">
                        {{ formatRupiah(summary.totalDendaLunas) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Belum lunas:
                        {{ formatRupiah(summary.totalDendaBelumLunas) }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Aset Tersedia / Dipinjam</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-xl font-bold">
                        {{ summary.unitTersedia }} / {{ summary.unitDipinjam }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Unit aktif operasional
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Aset Rusak / Hilang</CardDescription>
                </CardHeader>
                <CardContent>
                    <p
                        class="text-xl font-bold text-amber-600 dark:text-amber-400"
                    >
                        {{ summary.unitRusak }} / {{ summary.unitHilang }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Perlu tindak lanjut audit
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- 3 Main Report Export Cards -->
        <div class="grid gap-6 lg:grid-cols-3">
            <!-- 1. Laporan Pendapatan Sewa -->
            <Card class="flex flex-col justify-between">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Wallet class="size-4 text-primary" />
                        1. Laporan Pendapatan Sewa
                    </CardTitle>
                    <CardDescription>
                        Rekap transaksi sewa, status pembayaran lunas/piutang,
                        dan denda terkait per periode tanggal sewa.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="pendapatan-mulai" class="text-xs">
                                Dari Tanggal
                            </Label>
                            <Input
                                id="pendapatan-mulai"
                                v-model="pendapatanMulai"
                                type="date"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="pendapatan-selesai" class="text-xs">
                                Sampai Tanggal
                            </Label>
                            <Input
                                id="pendapatan-selesai"
                                v-model="pendapatanSelesai"
                                type="date"
                            />
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Button as-child size="sm" class="flex-1">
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
                        <Button as-child size="sm" variant="outline">
                            <a :href="pendapatanDownloadUrl">
                                <Download class="size-4" />
                                Unduh
                            </a>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- 2. Laporan Denda Keterlambatan -->
            <Card class="flex flex-col justify-between">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <AlertTriangle class="size-4 text-amber-500" />
                        2. Laporan Denda Keterlambatan
                    </CardTitle>
                    <CardDescription>
                        Rincian pengembalian terlambat, akumulasi denda, serta
                        status pelunasan denda.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="denda-mulai" class="text-xs">
                                Dari Tanggal
                            </Label>
                            <Input
                                id="denda-mulai"
                                v-model="dendaMulai"
                                type="date"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="denda-selesai" class="text-xs">
                                Sampai Tanggal
                            </Label>
                            <Input
                                id="denda-selesai"
                                v-model="dendaSelesai"
                                type="date"
                            />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="denda-status" class="text-xs">
                            Status Denda
                        </Label>
                        <select
                            id="denda-status"
                            v-model="dendaStatus"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        >
                            <option value="">Semua Status Denda</option>
                            <option value="belum_lunas">Belum Lunas</option>
                            <option value="lunas">Sudah Lunas</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <Button as-child size="sm" class="flex-1">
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
                        <Button as-child size="sm" variant="outline">
                            <a :href="dendaDownloadUrl">
                                <Download class="size-4" />
                                Unduh
                            </a>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- 3. Laporan Kondisi & Status Inventaris Aset -->
            <Card class="flex flex-col justify-between">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Boxes class="size-4 text-emerald-600" />
                        3. Laporan Inventaris &amp; Kondisi Aset
                    </CardTitle>
                    <CardDescription>
                        Daftar lengkap seluruh unit fisik, lokasi gudang/rak,
                        status operasional, dan kondisi fisik alat.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div class="grid gap-1.5">
                        <Label for="aset-lokasi" class="text-xs">
                            Lokasi Gudang
                        </Label>
                        <select
                            id="aset-lokasi"
                            v-model="asetLokasi"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        >
                            <option value="">Semua Status</option>
                            <option value="tersedia">Tersedia</option>
                            <option value="dipinjam">Dipinjam</option>
                            <option value="rusak">Rusak</option>
                            <option value="hilang">Hilang</option>
                        </select>
                    </div>
                    <div class="flex gap-2 pt-1">
                        <Button as-child size="sm" class="flex-1">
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
                        <Button as-child size="sm" variant="outline">
                            <a :href="asetDownloadUrl">
                                <Download class="size-4" />
                                Unduh
                            </a>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- 4. Berita Acara Stock Opname -->
        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                    <ClipboardCheck class="size-4 text-purple-600" />
                    4. Berita Acara Hasil Stock Opname Gudang
                </CardTitle>
                <CardDescription>
                    Ekspor dokumen berita acara resmi dari sesi stock opname
                    yang telah dilaksanakan petugas gudang.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Sesi</th>
                                <th class="px-4 py-3 font-semibold">
                                    Lokasi Gudang
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Tanggal &amp; Petugas
                                </th>
                                <th class="px-4 py-3 font-semibold">
                                    Temuan (Cocok / Salah / Hilang)
                                </th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Berita Acara PDF
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="op in opnames"
                                :key="op.id_opname"
                                class="hover:bg-muted/30"
                            >
                                <td
                                    class="px-4 py-3 font-mono text-xs font-bold"
                                >
                                    OPN-#{{ op.id_opname }}
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ op.lokasi_gudang }}
                                </td>
                                <td
                                    class="px-4 py-3 text-xs text-muted-foreground"
                                >
                                    {{ formatTanggal(op.tgl_opname) }} ·
                                    {{ op.petugas?.name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span
                                        class="font-semibold text-emerald-600 dark:text-emerald-400"
                                    >
                                        {{ op.cocok_count }}
                                    </span>
                                    /
                                    <span
                                        class="font-semibold text-amber-600 dark:text-amber-400"
                                    >
                                        {{ op.salah_lokasi_count }}
                                    </span>
                                    /
                                    <span
                                        class="font-semibold text-destructive"
                                    >
                                        {{ op.hilang_count }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            op.status === 'selesai'
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                        class="capitalize"
                                    >
                                        {{ op.status }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1.5"
                                    >
                                        <Button
                                            as-child
                                            size="sm"
                                            variant="outline"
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
                                            size="sm"
                                            variant="ghost"
                                        >
                                            <a
                                                :href="`${beritaAcaraOpname.url(op.id_opname)}?mode=download`"
                                            >
                                                <Download class="size-3.5" />
                                            </a>
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="opnames.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Belum ada sesi stock opname yang tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
