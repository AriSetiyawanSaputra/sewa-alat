<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ChevronDown,
    ClipboardList,
    LayoutGrid,
    Menu,
    OctagonAlert,
    PackagePlus,
    QrCode,
    ShoppingCart,
    Store,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FlashToast from '@/components/FlashToast.vue';
import NotificationBell from '@/components/shared/NotificationBell.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useInitials } from '@/composables/useInitials';
import { useRentalCart } from '@/composables/useRentalCart';
import { dashboard } from '@/routes';
import { index as katalogIndex } from '@/routes/penyewa/katalog';
import {
    create as ajukanSewaCreate,
    index as penyewaanIndex,
} from '@/routes/penyewa/penyewaan';
import type { BreadcrumbItem, NavItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const appSettings = computed(() => page.props.appSettings);
const appName = computed(
    () =>
        appSettings.value?.nama_toko ||
        (page.props.name as string) ||
        'SewaAlat',
);
const { isCurrentUrl } = useCurrentUrl();
const { getInitials } = useInitials();
const { totalCount: cartCount } = useRentalCart();

const mobileMenuOpen = ref(false);

const navItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Katalog Alat',
        href: katalogIndex(),
        icon: Store,
    },
    {
        title: 'Riwayat Penyewaan',
        href: penyewaanIndex(),
        icon: ClipboardList,
    },
];

type QuotaDisplay = {
    active: number;
    max: number;
};

const quotaInfo = computed<QuotaDisplay | null>(() => {
    const rawProps = page.props as Record<string, unknown>;
    const quota = rawProps.quota as
        | { active?: number; max?: number }
        | undefined;
    if (
        quota &&
        typeof quota.active === 'number' &&
        typeof quota.max === 'number'
    ) {
        return { active: quota.active, max: quota.max };
    }

    const stats = rawProps.stats as
        | { transaksiAktif?: number; kuotaMaksimal?: number }
        | undefined;
    if (
        stats &&
        typeof stats.transaksiAktif === 'number' &&
        typeof stats.kuotaMaksimal === 'number'
    ) {
        return { active: stats.transaksiAktif, max: stats.kuotaMaksimal };
    }

    return null;
});

const bannerSuccess = ref<string | null>(null);
const bannerError = ref<string | null>(null);

watch(
    () => [page.props.flash?.success, page.props.flash?.error] as const,
    ([success, error]) => {
        bannerSuccess.value = success ?? null;
        bannerError.value = error ?? null;
    },
    { immediate: true },
);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
        <!-- Clean Sticky Top Navigation Bar -->
        <header
            class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md supports-[backdrop-filter]:bg-white/90"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <!-- Left: Brand + Desktop Nav -->
                <div class="flex items-center gap-6">
                    <Link
                        :href="dashboard()"
                        class="flex items-center gap-2.5 focus:outline-none"
                    >
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-600/20"
                        >
                            <QrCode class="size-5" />
                        </div>
                        <div class="leading-tight">
                            <span
                                class="block text-base font-bold tracking-tight text-slate-900"
                            >
                                {{ appName }}
                            </span>
                            <span
                                class="hidden text-[11px] font-medium text-slate-500 sm:block"
                            >
                                Portal Penyewa
                            </span>
                        </div>
                    </Link>

                    <nav
                        aria-label="Navigasi Penyewa"
                        class="hidden items-center gap-1 md:flex"
                    >
                        <Link
                            v-for="item in navItems"
                            :key="item.title"
                            :href="item.href"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                            :class="
                                isCurrentUrl(item.href)
                                    ? 'bg-blue-50 font-semibold text-blue-700'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                            "
                        >
                            <component :is="item.icon" class="size-4" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </nav>
                </div>

                <!-- Right: Quota Pill + Quick CTA + Profile + Mobile Toggle -->
                <div class="flex items-center gap-2.5">
                    <div
                        v-if="quotaInfo"
                        class="hidden items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold tabular-nums sm:inline-flex"
                        :class="
                            quotaInfo.active >= quotaInfo.max
                                ? 'border-rose-200 bg-rose-50 text-rose-700'
                                : 'border-blue-200 bg-blue-50 text-blue-700'
                        "
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="
                                quotaInfo.active >= quotaInfo.max
                                    ? 'bg-rose-600'
                                    : 'bg-blue-600'
                            "
                        />
                        <span>
                            {{ quotaInfo.active }} / {{ quotaInfo.max }} Aktif
                        </span>
                    </div>

                    <Button
                        as-child
                        size="sm"
                        class="hidden bg-blue-600 text-white shadow-sm hover:bg-blue-700 active:bg-blue-800 lg:inline-flex"
                        :class="
                            quotaInfo && quotaInfo.active >= quotaInfo.max
                                ? 'pointer-events-none opacity-50'
                                : ''
                        "
                    >
                        <Link :href="ajukanSewaCreate()">
                            <ShoppingCart v-if="cartCount > 0" class="size-4" />
                            <PackagePlus v-else class="size-4" />
                            <span>{{
                                cartCount > 0
                                    ? `Keranjang (${cartCount})`
                                    : 'Ajukan Sewa'
                            }}</span>
                        </Link>
                    </Button>

                    <NotificationBell v-if="user" />

                    <!-- Profile Dropdown -->
                    <DropdownMenu v-if="user">
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="h-9 gap-2 rounded-lg px-2 text-slate-700 hover:bg-slate-100"
                            >
                                <Avatar
                                    class="size-7 overflow-hidden rounded-md border border-slate-200"
                                >
                                    <AvatarImage
                                        v-if="user.avatar"
                                        :src="user.avatar"
                                        :alt="user.name"
                                    />
                                    <AvatarFallback
                                        class="rounded-md bg-blue-50 text-xs font-semibold text-blue-700"
                                    >
                                        {{ getInitials(user.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <span
                                    class="hidden max-w-32 truncate text-xs font-semibold sm:inline"
                                >
                                    {{ user.name }}
                                </span>
                                <ChevronDown class="size-3.5 text-slate-400" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            :side-offset="6"
                            class="w-56 rounded-xl border-slate-200/80 bg-white shadow-md"
                        >
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>

                    <!-- Mobile Navigation Drawer -->
                    <div class="md:hidden">
                        <Sheet v-model:open="mobileMenuOpen">
                            <SheetTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Buka menu navigasi"
                                    class="text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                >
                                    <Menu class="size-5" />
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="right"
                                class="w-72 border-l border-slate-200 bg-white p-0"
                            >
                                <SheetHeader
                                    class="border-b border-slate-200 px-5 py-4 text-left"
                                >
                                    <SheetTitle
                                        class="flex items-center gap-2.5 text-base font-bold text-slate-900"
                                    >
                                        <span
                                            class="flex size-8 items-center justify-center rounded-lg bg-blue-600 text-white"
                                        >
                                            <QrCode class="size-4" />
                                        </span>
                                        {{ appName }}
                                    </SheetTitle>
                                    <SheetDescription class="text-xs">
                                        Portal Katalog &amp; Penyewaan Alat
                                    </SheetDescription>
                                </SheetHeader>

                                <div class="flex flex-col gap-4 p-4">
                                    <div
                                        v-if="quotaInfo"
                                        class="flex items-center justify-between rounded-xl border px-3.5 py-2.5 text-xs font-semibold tabular-nums"
                                        :class="
                                            quotaInfo.active >= quotaInfo.max
                                                ? 'border-rose-200 bg-rose-50 text-rose-700'
                                                : 'border-blue-200 bg-blue-50 text-blue-700'
                                        "
                                    >
                                        <span>Kuota Sewa Aktif</span>
                                        <span>
                                            {{ quotaInfo.active }} /
                                            {{ quotaInfo.max }}
                                        </span>
                                    </div>

                                    <nav class="flex flex-col gap-1">
                                        <Link
                                            v-for="item in navItems"
                                            :key="item.title"
                                            :href="item.href"
                                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
                                            :class="
                                                isCurrentUrl(item.href)
                                                    ? 'bg-blue-50 font-semibold text-blue-700'
                                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                            "
                                            @click="mobileMenuOpen = false"
                                        >
                                            <component
                                                :is="item.icon"
                                                class="size-4"
                                            />
                                            <span>{{ item.title }}</span>
                                        </Link>
                                    </nav>

                                    <Button
                                        as-child
                                        class="w-full bg-blue-600 text-white hover:bg-blue-700"
                                        :class="
                                            quotaInfo &&
                                            quotaInfo.active >= quotaInfo.max
                                                ? 'pointer-events-none opacity-50'
                                                : ''
                                        "
                                    >
                                        <Link
                                            :href="ajukanSewaCreate()"
                                            @click="mobileMenuOpen = false"
                                        >
                                            <PackagePlus class="size-4" />
                                            Ajukan Sewa Baru
                                        </Link>
                                    </Button>
                                </div>
                            </SheetContent>
                        </Sheet>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash Notifications Below Header -->
        <div
            v-if="bannerSuccess || bannerError"
            class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8"
        >
            <div
                v-if="bannerSuccess"
                role="status"
                class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
            >
                <div class="flex items-start gap-2.5">
                    <CheckCircle2
                        class="mt-0.5 size-4 shrink-0 text-emerald-600"
                    />
                    <span class="font-medium">{{ bannerSuccess }}</span>
                </div>
                <button
                    type="button"
                    aria-label="Tutup notifikasi"
                    class="rounded-md p-0.5 text-emerald-700/70 transition-colors hover:bg-emerald-100 hover:text-emerald-900"
                    @click="bannerSuccess = null"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div
                v-if="bannerError"
                role="alert"
                class="mt-2 flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 first:mt-0"
            >
                <div class="flex items-start gap-2.5">
                    <OctagonAlert
                        class="mt-0.5 size-4 shrink-0 text-rose-600"
                    />
                    <span class="font-medium">{{ bannerError }}</span>
                </div>
                <button
                    type="button"
                    aria-label="Tutup notifikasi"
                    class="rounded-md p-0.5 text-rose-700/70 transition-colors hover:bg-rose-100 hover:text-rose-900"
                    @click="bannerError = null"
                >
                    <X class="size-4" />
                </button>
            </div>
        </div>

        <!-- Centered Main Content Container -->
        <main
            class="mx-auto flex w-full max-w-7xl flex-1 flex-col px-4 py-6 sm:px-6 lg:px-8"
        >
            <slot />
        </main>

        <FlashToast />
    </div>
</template>
