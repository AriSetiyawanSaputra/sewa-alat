<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
                    class="mt-1 flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm dark:bg-input/30"
                />
                <InputError class="mt-2" :message="errors.alamat" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Alamat email Anda belum terverifikasi.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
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
    </div>

    <DeleteUser />
</template>
