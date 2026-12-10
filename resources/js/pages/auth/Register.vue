<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Daftar Akun SewaAlat',
        description:
            'Lengkapi data di bawah ini untuk membuat akun penyewa baru',
    },
});
</script>

<template>
    <Head title="Daftar Akun" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5"
    >
        <div class="grid gap-4">
            <div class="grid gap-1.5">
                <Label for="name" class="text-xs font-semibold text-slate-700">
                    Nama Lengkap
                </Label>
                <Input
                    id="name"
                    type="text"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    placeholder="Nama lengkap sesuai identitas"
                    class="border-slate-300 bg-white focus-visible:border-blue-600 focus-visible:ring-blue-500/20"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-1.5">
                <Label for="email" class="text-xs font-semibold text-slate-700">
                    Alamat Email
                </Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    placeholder="nama@contoh.com"
                    class="border-slate-300 bg-white focus-visible:border-blue-600 focus-visible:ring-blue-500/20"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label
                        for="nik_identitas"
                        class="text-xs font-semibold text-slate-700"
                    >
                        NIK / KTP / SIM
                    </Label>
                    <Input
                        id="nik_identitas"
                        type="text"
                        :tabindex="3"
                        name="nik_identitas"
                        placeholder="Opsional"
                        class="border-slate-300 bg-white font-mono text-xs tracking-wider focus-visible:border-blue-600 focus-visible:ring-blue-500/20"
                    />
                    <InputError :message="errors.nik_identitas" />
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="no_hp"
                        class="text-xs font-semibold text-slate-700"
                    >
                        Nomor HP / WhatsApp
                    </Label>
                    <Input
                        id="no_hp"
                        type="tel"
                        :tabindex="4"
                        autocomplete="tel"
                        name="no_hp"
                        placeholder="08xxxxxxxxxx"
                        class="border-slate-300 bg-white focus-visible:border-blue-600 focus-visible:ring-blue-500/20"
                    />
                    <InputError :message="errors.no_hp" />
                </div>
            </div>

            <div class="grid gap-1.5">
                <Label
                    for="alamat"
                    class="text-xs font-semibold text-slate-700"
                >
                    Alamat Lengkap
                </Label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="2"
                    :tabindex="5"
                    placeholder="Alamat domisili saat ini (opsional)"
                    class="flex min-h-16 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-slate-400 focus-visible:border-blue-600 focus-visible:ring-[3px] focus-visible:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-50"
                />
                <InputError :message="errors.alamat" />
            </div>

            <div class="grid gap-1.5">
                <Label
                    for="password"
                    class="text-xs font-semibold text-slate-700"
                >
                    Password
                </Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="6"
                    autocomplete="new-password"
                    name="password"
                    placeholder="Password"
                    :passwordrules="passwordRules"
                    class="border-slate-300 bg-white focus-visible:border-blue-600 focus-visible:ring-blue-500/20"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-1.5">
                <Label
                    for="password_confirmation"
                    class="text-xs font-semibold text-slate-700"
                >
                    Konfirmasi Password
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="7"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Ulangi password"
                    :passwordrules="passwordRules"
                    class="border-slate-300 bg-white focus-visible:border-blue-600 focus-visible:ring-blue-500/20"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-1 h-10 w-full bg-blue-600 font-semibold text-white hover:bg-blue-700"
                :tabindex="8"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ processing ? 'Mendaftarkan...' : 'Daftar Akun' }}
            </Button>
        </div>

        <div class="text-center text-xs text-slate-500">
            Sudah punya akun?
            <TextLink
                :href="login()"
                class="font-semibold text-blue-700 hover:text-blue-800"
                :tabindex="9"
            >
                Masuk di sini
            </TextLink>
        </div>
    </Form>
</template>
