<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    Building2,
    CreditCard,
    Database,
    Download,
    Image as ImageIcon,
    Save,
    SlidersHorizontal,
    Trash2,
    UploadCloud,
} from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { download as backupDownload } from '@/routes/admin/backup';
import { index, update } from '@/routes/admin/settings';
import type { AppSettings } from '@/types/auth';

const props = defineProps<{
    settings: AppSettings;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pengaturan Toko', href: index() },
        ],
    },
});

type TabKey = 'toko' | 'pembayaran' | 'operasional';
const activeTab = ref<TabKey>('toko');

const form = useForm({
    nama_toko: props.settings.nama_toko,
    tagline_toko: props.settings.tagline_toko,
    alamat_gudang: props.settings.alamat_gudang,
    no_whatsapp: props.settings.no_whatsapp,
    jam_operasional: props.settings.jam_operasional,
    nama_bank: props.settings.nama_bank,
    nomor_rekening: props.settings.nomor_rekening,
    atas_nama_rekening: props.settings.atas_nama_rekening,
    max_active_rentals: props.settings.max_active_rentals,
    require_kyc_for_rental: Boolean(props.settings.require_kyc_for_rental),
    footer_struk: props.settings.footer_struk,
    logo_toko: null as File | null,
    qris_image: null as File | null,
    hapus_logo: false,
    hapus_qris: false,
});

const logoPreview = ref<string | null>(props.settings.logo_url);
const qrisPreview = ref<string | null>(props.settings.qris_url);
let logoBlobUrl: string | null = null;
let qrisBlobUrl: string | null = null;

onBeforeUnmount(() => {
    if (logoBlobUrl) {
        URL.revokeObjectURL(logoBlobUrl);
    }
    if (qrisBlobUrl) {
        URL.revokeObjectURL(qrisBlobUrl);
    }
});

function handleLogoChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (logoBlobUrl) {
        URL.revokeObjectURL(logoBlobUrl);
        logoBlobUrl = null;
    }
    form.logo_toko = file;
    form.hapus_logo = false;
    if (file) {
        logoBlobUrl = URL.createObjectURL(file);
        logoPreview.value = logoBlobUrl;
    }
}

function removeLogo(): void {
    if (logoBlobUrl) {
        URL.revokeObjectURL(logoBlobUrl);
        logoBlobUrl = null;
    }
    form.logo_toko = null;
    form.hapus_logo = true;
    logoPreview.value = null;
}

function handleQrisChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (qrisBlobUrl) {
        URL.revokeObjectURL(qrisBlobUrl);
        qrisBlobUrl = null;
    }
    form.qris_image = file;
    form.hapus_qris = false;
    if (file) {
        qrisBlobUrl = URL.createObjectURL(file);
        qrisPreview.value = qrisBlobUrl;
    }
}

function removeQris(): void {
    if (qrisBlobUrl) {
        URL.revokeObjectURL(qrisBlobUrl);
        qrisBlobUrl = null;
    }
    form.qris_image = null;
    form.hapus_qris = true;
    qrisPreview.value = null;
}

function submit(): void {
    form.post(update.url(), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Pengaturan Toko" />

        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Pengaturan Toko Dinamis
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola profil usaha, rekening &amp; QRIS pembayaran, batas
                    kuota transaksi aktif, serta footer struk cetak PDF.
                </p>
            </div>
        </div>

        <!-- Tabs Navigation -->
        <div
            class="flex flex-wrap gap-2 rounded-xl border border-slate-200/80 bg-white p-2 shadow-sm"
        >
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all"
                :class="
                    activeTab === 'toko'
                        ? 'bg-blue-600 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-700'
                "
                @click="activeTab = 'toko'"
            >
                <Building2 class="size-4" />
                Identitas Toko
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all"
                :class="
                    activeTab === 'pembayaran'
                        ? 'bg-blue-600 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-700'
                "
                @click="activeTab = 'pembayaran'"
            >
                <CreditCard class="size-4" />
                Pembayaran &amp; QRIS
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all"
                :class="
                    activeTab === 'operasional'
                        ? 'bg-blue-600 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-700'
                "
                @click="activeTab = 'operasional'"
            >
                <SlidersHorizontal class="size-4" />
                Aturan Operasional &amp; Footer Struk
            </button>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Tab 1: Identitas Toko -->
            <section
                v-show="activeTab === 'toko'"
                class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6"
            >
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-semibold text-slate-900">
                        Identitas &amp; Profil Usaha
                    </h2>
                    <p class="text-xs text-slate-500">
                        Ditampilkan di halaman publik, portal penyewa, dan
                        header struk PDF.
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="nama-toko">Nama Usaha / Rental</Label>
                        <Input
                            id="nama-toko"
                            v-model="form.nama_toko"
                            required
                            placeholder="Contoh: SewaAlat Pro Rental"
                        />
                        <InputError :message="form.errors.nama_toko" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="tagline-toko">Tagline Singkat</Label>
                        <Input
                            id="tagline-toko"
                            v-model="form.tagline_toko"
                            placeholder="Platform Penyewaan & Pelacakan Aset QR"
                        />
                        <InputError :message="form.errors.tagline_toko" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="no-wa"
                            >Nomor WhatsApp Bisnis (Format 628xxx)</Label
                        >
                        <Input
                            id="no-wa"
                            v-model="form.no_whatsapp"
                            placeholder="6281234567890"
                            class="font-mono"
                        />
                        <InputError :message="form.errors.no_whatsapp" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="jam-ops">Jam Operasional Gudang</Label>
                        <Input
                            id="jam-ops"
                            v-model="form.jam_operasional"
                            placeholder="Senin–Minggu, 08.00–20.00 WIB"
                        />
                        <InputError :message="form.errors.jam_operasional" />
                    </div>

                    <div class="space-y-1.5 md:col-span-2">
                        <Label for="alamat-gudang">Alamat Gudang Utama</Label>
                        <textarea
                            id="alamat-gudang"
                            v-model="form.alamat_gudang"
                            rows="2"
                            class="flex w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                            placeholder="Alamat lengkap lokasi pengambilan & pengembalian alat"
                        />
                        <InputError :message="form.errors.alamat_gudang" />
                    </div>
                </div>

                <!-- Logo Upload -->
                <div class="space-y-2 border-t border-slate-100 pt-4">
                    <Label>Logo Toko (Opsional, JPG/PNG/WEBP maks 2 MB)</Label>
                    <div class="flex flex-wrap items-center gap-4">
                        <div
                            class="flex size-20 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50"
                        >
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
                                alt="Logo Toko"
                                class="size-full object-contain p-1.5"
                            />
                            <ImageIcon v-else class="size-7 text-slate-300" />
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <label
                                for="logo-upload"
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-blue-50 hover:text-blue-700"
                            >
                                <UploadCloud class="size-4" />
                                {{ logoPreview ? 'Ganti Logo' : 'Unggah Logo' }}
                            </label>
                            <input
                                id="logo-upload"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                                @change="handleLogoChange"
                            />
                            <Button
                                v-if="logoPreview"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="border-rose-200 text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                @click="removeLogo"
                            >
                                <Trash2 class="size-3.5" />
                                Hapus Logo
                            </Button>
                        </div>
                    </div>
                    <InputError :message="form.errors.logo_toko" />
                </div>
            </section>

            <!-- Tab 2: Pembayaran & QRIS -->
            <section
                v-show="activeTab === 'pembayaran'"
                class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6"
            >
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-semibold text-slate-900">
                        Rekening Bank &amp; QRIS Statis Toko
                    </h2>
                    <p class="text-xs text-slate-500">
                        Ditampilkan otomatis kepada penyewa saat memilih metode
                        pembayaran Transfer Bank atau QRIS.
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="space-y-1.5">
                        <Label for="nama-bank">Nama Bank</Label>
                        <Input
                            id="nama-bank"
                            v-model="form.nama_bank"
                            placeholder="Contoh: Bank BCA / Mandiri"
                        />
                        <InputError :message="form.errors.nama_bank" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="no-rek">Nomor Rekening</Label>
                        <Input
                            id="no-rek"
                            v-model="form.nomor_rekening"
                            placeholder="1234567890"
                            class="font-mono"
                        />
                        <InputError :message="form.errors.nomor_rekening" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="atas-nama">Atas Nama Rekening</Label>
                        <Input
                            id="atas-nama"
                            v-model="form.atas_nama_rekening"
                            placeholder="PT SewaAlat Indonesia"
                        />
                        <InputError :message="form.errors.atas_nama_rekening" />
                    </div>
                </div>

                <div class="space-y-2 border-t border-slate-100 pt-4">
                    <Label
                        >Gambar QRIS Statis Toko (JPG/PNG/WEBP maks 2 MB)</Label
                    >
                    <div class="flex flex-wrap items-start gap-4">
                        <div
                            class="flex size-36 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50"
                        >
                            <img
                                v-if="qrisPreview"
                                :src="qrisPreview"
                                alt="QRIS Toko"
                                class="size-full object-contain p-2"
                            />
                            <div
                                v-else
                                class="flex flex-col items-center gap-1 text-center text-xs text-slate-400"
                            >
                                <ImageIcon class="size-7" />
                                <span>Belum ada QRIS</span>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <div class="flex flex-wrap gap-2">
                                <label
                                    for="qris-upload"
                                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-blue-50 hover:text-blue-700"
                                >
                                    <UploadCloud class="size-4" />
                                    {{
                                        qrisPreview
                                            ? 'Ganti Gambar QRIS'
                                            : 'Unggah QRIS'
                                    }}
                                </label>
                                <input
                                    id="qris-upload"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="sr-only"
                                    @change="handleQrisChange"
                                />
                                <Button
                                    v-if="qrisPreview"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="border-rose-200 text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                    @click="removeQris"
                                >
                                    <Trash2 class="size-3.5" />
                                    Hapus QRIS
                                </Button>
                            </div>
                            <p class="max-w-sm text-xs text-slate-500">
                                Unggah gambar kode QRIS resmi toko agar penyewa
                                dapat langsung memindai saat checkout.
                            </p>
                        </div>
                    </div>
                    <InputError :message="form.errors.qris_image" />
                </div>
            </section>

            <!-- Tab 3: Aturan Operasional & Footer Struk -->
            <section
                v-show="activeTab === 'operasional'"
                class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6"
            >
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-semibold text-slate-900">
                        Aturan Operasional &amp; Catatan Kaki Struk
                    </h2>
                    <p class="text-xs text-slate-500">
                        Berlaku langsung secara real-time pada validasi checkout
                        penyewa dan cetakan struk PDF.
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="max-active"
                            >Batas Maksimal Transaksi Aktif per Penyewa</Label
                        >
                        <Input
                            id="max-active"
                            v-model.number="form.max_active_rentals"
                            type="number"
                            min="1"
                            max="50"
                            required
                            class="max-w-xs font-mono tabular-nums"
                        />
                        <p class="text-xs text-slate-500">
                            Default 3 transaksi aktif (berstatus Menunggu atau
                            Disetujui) secara bersamaan.
                        </p>
                        <InputError :message="form.errors.max_active_rentals" />
                    </div>

                    <div
                        class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <div class="space-y-1">
                            <Label
                                for="require-kyc"
                                class="text-sm font-semibold text-slate-900"
                            >
                                Wajib Verifikasi KYC Sebelum Checkout
                            </Label>
                            <p class="text-xs text-slate-500">
                                Jika diaktifkan, penyewa wajib berstatus KYC
                                Terverifikasi untuk mengajukan transaksi baru.
                            </p>
                        </div>
                        <input
                            id="require-kyc"
                            v-model="form.require_kyc_for_rental"
                            type="checkbox"
                            class="mt-1 size-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="footer-struk"
                        >Catatan Kaki (Footer) Struk Thermal &amp; Bukti
                        A5</Label
                    >
                    <textarea
                        id="footer-struk"
                        v-model="form.footer_struk"
                        rows="3"
                        class="flex w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                        placeholder="Catatan ketentuan pengembalian & ucapan terima kasih di bagian bawah struk"
                    />
                    <InputError :message="form.errors.footer_struk" />
                </div>

                <!-- Pure-PHP Database Backup Card -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50/60 p-4"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-white"
                        >
                            <Database class="size-4.5" />
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                Backup Database (.sql) Pure-PHP
                            </p>
                            <p class="text-xs text-slate-600">
                                Unduh dump SQL penuh berbasis PDO murni (ramah
                                cPanel shared hosting tanpa shell).
                            </p>
                        </div>
                    </div>
                    <Button
                        as-child
                        type="button"
                        size="sm"
                        class="bg-blue-600 text-white hover:bg-blue-700"
                    >
                        <a :href="backupDownload.url()">
                            <Download class="size-4" />
                            Unduh Backup (.sql)
                        </a>
                    </Button>
                </div>
            </section>

            <!-- Save Footer -->
            <div class="flex justify-end">
                <Button
                    type="submit"
                    class="min-h-[42px] bg-blue-600 px-6 font-semibold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                    :disabled="form.processing"
                >
                    <Save class="size-4" />
                    {{
                        form.processing
                            ? 'Menyimpan Pengaturan...'
                            : 'Simpan Semua Pengaturan'
                    }}
                </Button>
            </div>
        </form>
    </div>
</template>
