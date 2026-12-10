<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { QrCode, ShieldCheck, Sparkles, User as UserIcon } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Masuk ke Akun SewaAlat',
        description:
            'Masukkan email dan password Anda atau pilih akun demo 1-klik di bawah',
    },
});

const props = withDefaults(
    defineProps<{
        status?: string;
        canResetPassword: boolean;
        demoMode?: boolean;
    }>(),
    {
        demoMode: false,
    },
);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const activeDemoRole = ref<string | null>(null);

const demoAccounts = [
    {
        role: 'admin',
        title: 'Admin / Owner',
        subtitle: 'Master Data, Stiker QR PDF, Laporan & Audit',
        email: 'admin@sewaalat.test',
        password: 'password',
        icon: ShieldCheck,
        iconBoxClass: 'bg-blue-100 text-blue-700',
    },
    {
        role: 'petugas',
        title: 'Petugas Operasional',
        subtitle: 'Mobile QR Scanner, Serah Terima, Stock Opname',
        email: 'petugas@sewaalat.test',
        password: 'password',
        icon: QrCode,
        iconBoxClass: 'bg-sky-100 text-sky-700',
    },
    {
        role: 'penyewa',
        title: 'Penyewa / Pelanggan',
        subtitle: 'Katalog Real-Time, Ajukan Sewa, Pantau Denda',
        email: 'penyewa@sewaalat.test',
        password: 'password',
        icon: UserIcon,
        iconBoxClass: 'bg-amber-100 text-amber-700',
    },
] as const;

function submit(): void {
    if (form.processing) {
        return;
    }

    activeDemoRole.value = null;
    form.post(store.url(), {
        onFinish: () => {
            form.reset('password');
        },
    });
}

function loginAsDemo(account: (typeof demoAccounts)[number]): void {
    if (form.processing || !props.demoMode) {
        return;
    }

    activeDemoRole.value = account.role;
    form.email = account.email;
    form.password = account.password;
    form.remember = false;

    form.post(store.url(), {
        onFinish: () => {
            activeDemoRole.value = null;
            form.reset('password');
        },
    });
}
</script>

<template>
    <Head title="Masuk" />

    <div
        v-if="status"
        class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-center text-sm font-medium text-emerald-700"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <form @submit.prevent="submit" class="flex flex-col gap-5">
        <div class="grid gap-4">
            <div class="grid gap-1.5">
                <Label for="email" class="text-xs font-semibold text-slate-700">
                    Alamat Email
                </Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="email"
                    :disabled="form.processing"
                    placeholder="email@sewaalat.test"
                    class="border-slate-300 bg-white focus-visible:border-blue-500 focus-visible:ring-blue-500/20"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-1.5">
                <div class="flex items-center justify-between">
                    <Label
                        for="password"
                        class="text-xs font-semibold text-slate-700"
                    >
                        Password
                    </Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-xs font-medium text-blue-600 hover:text-blue-700"
                        :tabindex="5"
                    >
                        Lupa password?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    :disabled="form.processing"
                    placeholder="Masukkan password"
                    class="border-slate-300 bg-white focus-visible:border-blue-500 focus-visible:ring-blue-500/20"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <Label
                    for="remember"
                    class="flex items-center gap-2.5 text-xs font-medium text-slate-600"
                >
                    <Checkbox
                        id="remember"
                        name="remember"
                        :model-value="form.remember"
                        :disabled="form.processing"
                        :tabindex="3"
                        @update:model-value="
                            (val) => (form.remember = val === true)
                        "
                    />
                    <span>Ingat sesi login saya</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-1 h-10 w-full bg-blue-600 font-semibold text-white shadow-sm hover:bg-blue-700 active:bg-blue-800"
                :tabindex="4"
                :disabled="form.processing"
                data-test="login-button"
            >
                <Spinner v-if="form.processing && activeDemoRole === null" />
                {{
                    form.processing && activeDemoRole === null
                        ? 'Memproses...'
                        : 'Masuk'
                }}
            </Button>
        </div>

        <div class="text-center text-xs text-slate-500">
            Belum punya akun penyewa?
            <TextLink
                :href="register()"
                :tabindex="5"
                class="font-semibold text-blue-600 hover:text-blue-700"
            >
                Daftar di sini
            </TextLink>
        </div>
    </form>

    <!-- Portfolio 1-Click Quick Demo Login Panel -->
    <div
        v-if="demoMode"
        class="mt-6 border-t border-slate-200 pt-5"
        data-test="quick-demo-login-panel"
    >
        <div class="mb-3 flex items-center justify-between gap-2">
            <div
                class="flex items-center gap-1.5 text-xs font-semibold text-slate-800"
            >
                <Sparkles class="size-3.5 text-blue-600" />
                <span>Akses Cepat Demo (1-Klik)</span>
            </div>
            <Badge
                variant="outline"
                class="border-blue-200 bg-blue-50 text-[10px] font-semibold text-blue-700"
            >
                Portofolio
            </Badge>
        </div>

        <div class="flex flex-col gap-2.5">
            <button
                v-for="account in demoAccounts"
                :key="account.role"
                type="button"
                :disabled="form.processing"
                :data-test="`demo-login-${account.role}`"
                class="group flex w-full items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-left transition-all hover:border-blue-300 hover:bg-blue-50/70 disabled:cursor-not-allowed disabled:opacity-60"
                @click="loginAsDemo(account)"
            >
                <div
                    class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg"
                    :class="account.iconBoxClass"
                >
                    <Spinner
                        v-if="
                            form.processing && activeDemoRole === account.role
                        "
                        class="size-4"
                    />
                    <component :is="account.icon" v-else class="size-4" />
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-900">
                            {{ account.title }}
                        </span>
                        <span
                            class="text-[11px] font-semibold text-blue-600 transition-transform group-hover:translate-x-0.5"
                        >
                            {{
                                form.processing &&
                                activeDemoRole === account.role
                                    ? 'Masuk...'
                                    : 'Masuk →'
                            }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-[11px] leading-snug text-slate-600">
                        {{ account.subtitle }}
                    </p>
                    <p
                        class="mt-1.5 inline-flex max-w-full items-center truncate rounded border border-slate-200 bg-white px-2 py-0.5 font-mono text-xs text-slate-600"
                    >
                        {{ account.email }} · {{ account.password }}
                    </p>
                </div>
            </button>
        </div>
    </div>
</template>
