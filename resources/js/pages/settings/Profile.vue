<script setup lang="ts">
import { Form, Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ExternalLink,
    FileCheck2,
    ShieldAlert,
    ShieldCheck,
    UploadCloud,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { submit as submitKyc } from '@/routes/kyc';
import { kyc as privateKycRoute } from '@/routes/private-files';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import { formatRoleLabel } from '@/utils/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan Profil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const kycForm = useForm<{
    nik_identitas: string;
    no_whatsapp: string;
    alamat: string;
    kyc_foto: File | null;
}>({
    nik_identitas: user.value?.nik_identitas ?? '',
    no_whatsapp: user.value?.no_whatsapp ?? user.value?.no_hp ?? '',
    alamat: user.value?.alamat ?? '',
    kyc_foto: null,
});

const kycPreviewUrl = ref<string | null>(null);

function handleKycFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (kycPreviewUrl.value) {
        URL.revokeObjectURL(kycPreviewUrl.value);
        kycPreviewUrl.value = null;
    }
    kycForm.kyc_foto = file;
    if (file) {
        kycPreviewUrl.value = URL.createObjectURL(file);
    }
}

function submitKycVerification(): void {
    kycForm.post(submitKyc.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            kycForm.kyc_foto = null;
            if (kycPreviewUrl.value) {
                URL.revokeObjectURL(kycPreviewUrl.value);
                kycPreviewUrl.value = null;
            }
        },
    });
}

onBeforeUnmount(() => {
    if (kycPreviewUrl.value) {
        URL.revokeObjectURL(kycPreviewUrl.value);
    }
});
</script>

<template>
    <Head title="Pengaturan Profil" />

    <h1 class="sr-only">Pengaturan Profil</h1>

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Heading
                variant="small"
                title="Informasi Profil"
                description="Perbarui nama, email, nomor identitas, kontak, dan alamat Anda"
            />
            <Badge variant="secondary">
                Peran: {{ formatRoleLabel(user.role) }}
            </Badge>
        </div>

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nama Lengkap</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Nama lengkap"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Alamat Email</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Alamat email"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="nik_identitas">NIK / KTP / SIM / Paspor</Label>
                    <Input
                        id="nik_identitas"
                        type="text"
                        class="mt-1 block w-full"
                        name="nik_identitas"
                        :default-value="user.nik_identitas ?? ''"
                        placeholder="Nomor identitas untuk verifikasi jaminan"
                    />
                    <InputError class="mt-2" :message="errors.nik_identitas" />
                </div>

                <div class="grid gap-2">
                    <Label for="no_hp">Nomor HP / WhatsApp</Label>
                    <Input
                        id="no_hp"
                        type="tel"
                        class="mt-1 block w-full"
                        name="no_hp"
                        :default-value="user.no_hp ?? ''"
                        autocomplete="tel"
                        placeholder="08xxxxxxxxxx"
                    />
                    <InputError class="mt-2" :message="errors.no_hp" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="alamat">Alamat Lengkap</Label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="3"
                    :value="user.alamat ?? ''"
                    placeholder="Alamat domisili lengkap"
                    class="mt-1 flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                />
                <InputError class="mt-2" :message="errors.alamat" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Alamat email Anda belum terverifikasi.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current!"
                    >
                        Klik di sini untuk mengirim ulang tautan verifikasi.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Tautan verifikasi baru telah dikirim ke alamat email Anda.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button"
                    >Simpan Perubahan</Button
                >
            </div>
        </Form>

        <!-- Verifikasi Identitas (KYC Privat) -->
        <div
            v-if="user.role === 'penyewa'"
            class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm"
        >
            <div
                class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4"
            >
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="size-5 text-blue-600" />
                        <h3 class="text-base font-semibold text-slate-900">
                            Verifikasi Identitas (KYC Privat)
                        </h3>
                    </div>
                    <p class="text-xs text-slate-500">
                        Lengkapi NIK, WhatsApp aktif, alamat, dan unggah foto
                        KTP/SIM/Kartu Pelajar. Dokumen disimpan terenkripsi di
                        penyimpanan privat.
                    </p>
                </div>
                <StatusBadge :status="user.kyc_status ?? 'belum_lengkap'" />
            </div>

            <div
                v-if="user.is_blacklisted"
                class="mt-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800"
            >
                <ShieldAlert class="mt-0.5 size-4 shrink-0 text-rose-600" />
                <div>
                    <p class="font-semibold">
                        Akun Ditangguhkan (Daftar Hitam / Blacklist)
                    </p>
                    <p class="mt-0.5">
                        {{
                            user.blacklist_alasan ||
                            'Hubungi administrator untuk informasi pemulihan akun.'
                        }}
                    </p>
                </div>
            </div>

            <div
                v-if="user.kyc_status === 'ditolak' && user.kyc_catatan"
                class="mt-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800"
            >
                <AlertTriangle class="mt-0.5 size-4 shrink-0 text-rose-600" />
                <div>
                    <p class="font-semibold">Catatan Penolakan KYC:</p>
                    <p class="mt-0.5">{{ user.kyc_catatan }}</p>
                </div>
            </div>

            <div
                v-if="user.has_kyc_foto"
                class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-blue-100 bg-blue-50/70 px-3.5 py-2.5 text-xs text-blue-800"
            >
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <FileCheck2 class="size-4 text-blue-600" />
                    Dokumen identitas privat sudah tersimpan.
                </span>
                <a
                    :href="privateKycRoute.url(user.id)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-semibold text-blue-700 hover:underline"
                >
                    Lihat Dokumen
                    <ExternalLink class="size-3.5" />
                </a>
            </div>

            <form
                class="mt-4 space-y-4"
                @submit.prevent="submitKycVerification"
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="kyc_nik">NIK / Nomor Identitas</Label>
                        <Input
                            id="kyc_nik"
                            v-model="kycForm.nik_identitas"
                            type="text"
                            required
                            placeholder="16 digit NIK / nomor KTP/SIM"
                            class="border-slate-300 bg-white font-mono focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        />
                        <InputError :message="kycForm.errors.nik_identitas" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="kyc_wa">Nomor WhatsApp Aktif</Label>
                        <Input
                            id="kyc_wa"
                            v-model="kycForm.no_whatsapp"
                            type="tel"
                            required
                            placeholder="0812xxxxxxxx"
                            class="border-slate-300 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        />
                        <InputError :message="kycForm.errors.no_whatsapp" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="kyc_alamat">Alamat Domisili Lengkap</Label>
                    <textarea
                        id="kyc_alamat"
                        v-model="kycForm.alamat"
                        rows="2"
                        required
                        placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    />
                    <InputError :message="kycForm.errors.alamat" />
                </div>

                <div class="space-y-1.5">
                    <Label for="kyc_foto">
                        Foto KTP / SIM / Kartu Pelajar (JPG, PNG, WEBP · maks 2
                        MB)
                    </Label>
                    <label
                        for="kyc_foto"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center transition hover:border-blue-400 hover:bg-blue-50/40"
                    >
                        <UploadCloud class="size-6 text-blue-600" />
                        <span class="text-xs font-medium text-slate-700">
                            {{
                                kycForm.kyc_foto
                                    ? kycForm.kyc_foto.name
                                    : user.has_kyc_foto
                                      ? 'Klik untuk mengganti dokumen identitas'
                                      : 'Klik untuk memilih foto identitas'
                            }}
                        </span>
                        <input
                            id="kyc_foto"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            @change="handleKycFileChange"
                        />
                    </label>
                    <img
                        v-if="kycPreviewUrl"
                        :src="kycPreviewUrl"
                        alt="Pratinjau dokumen KYC"
                        class="mt-2 max-h-40 rounded-lg border border-slate-200 object-contain"
                    />
                    <InputError :message="kycForm.errors.kyc_foto" />
                </div>

                <div class="flex justify-end">
                    <Button
                        type="submit"
                        :disabled="kycForm.processing"
                        class="bg-blue-600 text-white hover:bg-blue-700"
                    >
                        {{
                            kycForm.processing
                                ? 'Mengirim KYC...'
                                : user.kyc_status === 'terverifikasi'
                                  ? 'Perbarui Dokumen KYC'
                                  : 'Ajukan Verifikasi KYC'
                        }}
                    </Button>
                </div>
            </form>
        </div>
    </div>

    <DeleteUser />
</template>
