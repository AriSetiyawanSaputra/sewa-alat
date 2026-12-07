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
            'Masukkan email dan password Anda atau gunakan akses cepat demo di bawah',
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
        badgeClass: 'bg-blue-500/15 text-blue-700 dark:text-blue-300',
    },
    {
        role: 'petugas',
        title: 'Petugas Operasional',
        subtitle: 'Mobile QR Scanner, Serah Terima, Stock Opname',
        email: 'petugas@sewaalat.test',
        password: 'password',
        icon: QrCode,
        badgeClass: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
    },
    {
        role: 'penyewa',
        title: 'Penyewa / Pelanggan',
        subtitle: 'Katalog Real-Time, Ajukan Sewa, Pantau Denda',
        email: 'penyewa@sewaalat.test',
        password: 'password',
        icon: UserIcon,
        badgeClass: 'bg-purple-500/15 text-purple-700 dark:text-purple-300',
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
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <form @submit.prevent="submit" class="flex flex-col gap-6">
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Alamat Email</Label>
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
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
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
                    placeholder="Password"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3">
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
                    <span>Ingat saya</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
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

        <div class="text-center text-sm text-muted-foreground">
            Belum punya akun?
            <TextLink :href="register()" :tabindex="5">Daftar</TextLink>
        </div>
    </form>

    <!-- Portfolio 1-Click Quick Demo Login Panel -->
    <div
        v-if="demoMode"
        class="mt-6 rounded-xl border border-dashed border-primary/35 bg-muted/30 p-4"
        data-test="quick-demo-login-panel"
    >
        <div class="mb-3 flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-xs font-semibold">
                <Sparkles class="size-3.5 text-primary" />
                <span>Akses Cepat Demo (1-Klik)</span>
            </div>
            <Badge variant="outline" class="text-[10px]">Portofolio</Badge>
        </div>

        <div class="flex flex-col gap-2">
            <button
                v-for="account in demoAccounts"
                :key="account.role"
                type="button"
                :disabled="form.processing"
                :data-test="`demo-login-${account.role}`"
                class="group flex w-full items-start gap-3 rounded-lg border bg-background p-3 text-left transition-all hover:border-primary/50 hover:bg-accent/40 disabled:cursor-not-allowed disabled:opacity-60"
                @click="loginAsDemo(account)"
            >
                <div
                    class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md"
                    :class="account.badgeClass"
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
                        <span class="text-xs font-semibold text-foreground">
                            {{ account.title }}
                        </span>
                        <span
                            class="text-[10px] font-medium text-primary opacity-80 group-hover:opacity-100"
                        >
                            {{
                                form.processing &&
                                activeDemoRole === account.role
                                    ? 'Masuk...'
                                    : 'Masuk →'
                            }}
                        </span>
                    </div>
                    <p
                        class="mt-0.5 text-[11px] leading-snug text-muted-foreground"
                    >
                        {{ account.subtitle }}
                    </p>
                    <p
                        class="mt-1 truncate font-mono text-[10px] text-muted-foreground/80"
                    >
                        {{ account.email }} · {{ account.password }}
                    </p>
                </div>
            </button>
        </div>
    </div>
</template>
