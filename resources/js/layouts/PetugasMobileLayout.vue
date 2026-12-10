<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    FileText,
    Home,
    OctagonAlert,
    PackageCheck,
    Printer,
    QrCode,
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
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { getInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { index as antreanIndex } from '@/routes/petugas/antrean';
import { index as laporanIndex } from '@/routes/petugas/laporan';
import { index as pengembalianIndex } from '@/routes/petugas/pengembalian';
import { index as scannerIndex } from '@/routes/petugas/scanner';
import { index as stockOpnameIndex } from '@/routes/petugas/stock-opname';
import { show as strukShow } from '@/routes/struk';
import type { ReceiptFlash } from '@/types/auth';

const { title = 'Operasional Gudang' } = defineProps<{
    title?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const { isCurrentUrl } = useCurrentUrl();

const leftNavItems = [
    {
        title: 'Beranda',
        href: dashboard(),
        icon: Home,
    },
    {
        title: 'Antrean',
        href: antreanIndex(),
        icon: ClipboardList,
    },
];

const rightNavItems = [
    {
        title: 'Kembali',
        href: pengembalianIndex(),
        icon: PackageCheck,
    },
    {
        title: 'Opname',
        href: stockOpnameIndex(),
        icon: ClipboardCheck,
    },
];

const bannerSuccess = ref<string | null>(null);
const bannerError = ref<string | null>(null);
const bannerReceipt = ref<ReceiptFlash | null>(null);

watch(
    () =>
        [
            page.props.flash?.success,
            page.props.flash?.error,
            page.props.flash?.receipt_penyewaan,
        ] as const,
    ([success, error, receipt]) => {
        bannerSuccess.value = success ?? null;
        bannerError.value = error ?? null;
        bannerReceipt.value = receipt ?? null;
    },
    { immediate: true },
);
</script>

<template>
    <div class="flex min-h-svh flex-col bg-slate-50 text-slate-900">
        <!-- Compact Sticky Header -->
        <header
            class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-md supports-[backdrop-filter]:bg-white/90"
        >
            <div
                class="mx-auto flex h-14 w-full max-w-2xl items-center justify-between gap-3 px-4"
            >
                <Link
                    :href="dashboard()"
                    class="flex min-w-0 items-center gap-2.5"
                >
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-600/20"
                    >
                        <QrCode class="size-4.5" />
                    </div>
                    <div class="min-w-0 leading-tight">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="truncate text-sm font-bold tracking-tight text-slate-900"
                            >
                                {{ title }}
                            </span>
                            <span
                                class="inline-flex shrink-0 items-center rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                            >
                                Petugas
                            </span>
                        </div>
                        <p
                            v-if="user"
                            class="truncate text-[11px] text-slate-500"
                        >
                            SEWAALAT · {{ user.name }}
                        </p>
                    </div>
                </Link>

                <div class="flex shrink-0 items-center gap-1.5">
                    <Link
                        :href="laporanIndex()"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border px-2.5 text-xs font-semibold transition-colors active:scale-95"
                        :class="
                            isCurrentUrl(laporanIndex())
                                ? 'border-blue-200 bg-blue-50 text-blue-700'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-blue-50/60 hover:text-blue-700'
                        "
                        aria-label="Laporan & Riwayat Transaksi"
                    >
                        <FileText class="size-4" />
                        <span class="hidden sm:inline">Laporan</span>
                    </Link>

                    <NotificationBell />

                    <DropdownMenu v-if="user">
                        <DropdownMenuTrigger :as-child="true">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-10 rounded-full hover:bg-slate-100"
                                aria-label="Menu akun petugas"
                            >
                                <Avatar class="size-8 border border-slate-200">
                                    <AvatarImage
                                        v-if="user.avatar"
                                        :src="user.avatar"
                                        :alt="user.name"
                                    />
                                    <AvatarFallback
                                        class="bg-blue-50 text-xs font-bold text-blue-700"
                                    >
                                        {{ getInitials(user.name) }}
                                    </AvatarFallback>
                                </Avatar>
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
                </div>
            </div>
        </header>

        <!-- Flash Banners -->
        <div
            v-if="bannerSuccess || bannerError || bannerReceipt"
            class="mx-auto flex w-full max-w-2xl flex-col gap-2 px-4 pt-3"
        >
            <div
                v-if="bannerSuccess || bannerReceipt"
                role="status"
                class="flex flex-col gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-xs font-medium text-emerald-700"
            >
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-start gap-2">
                        <CheckCircle2
                            class="mt-0.5 size-4 shrink-0 text-emerald-600"
                        />
                        <span>{{
                            bannerSuccess ??
                            `Transaksi ${bannerReceipt?.kode_transaksi} siap dicetak.`
                        }}</span>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup notifikasi"
                        class="rounded p-0.5 text-emerald-700/70 hover:bg-emerald-100"
                        @click="
                            bannerSuccess = null;
                            bannerReceipt = null;
                        "
                    >
                        <X class="size-3.5" />
                    </button>
                </div>

                <!-- Immediate Receipt Print Action Bar -->
                <div
                    v-if="bannerReceipt"
                    class="flex flex-wrap items-center gap-2 border-t border-emerald-200/80 pt-2.5"
                >
                    <a
                        :href="
                            strukShow.url(bannerReceipt.id_penyewaan, {
                                query: { format: 'thermal' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-3.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <Printer class="size-4" />
                        Cetak Struk Sekarang (80mm)
                    </a>
                    <a
                        :href="
                            strukShow.url(bannerReceipt.id_penyewaan, {
                                query: { format: 'a5' },
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-lg border border-blue-200 bg-white px-3.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 active:scale-[0.98]"
                    >
                        <FileText class="size-4" />
                        Bukti A5
                    </a>
                </div>
            </div>

            <div
                v-if="bannerError"
                role="alert"
                class="flex items-start justify-between gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700"
            >
                <div class="flex items-start gap-2">
                    <OctagonAlert
                        class="mt-0.5 size-4 shrink-0 text-rose-600"
                    />
                    <span>{{ bannerError }}</span>
                </div>
                <button
                    type="button"
                    aria-label="Tutup notifikasi"
                    class="rounded p-0.5 text-rose-700/70 hover:bg-rose-100"
                    @click="bannerError = null"
                >
                    <X class="size-3.5" />
                </button>
            </div>
        </div>

        <!-- Main Scrollable Content (pb-24 keeps content clear of bottom nav) -->
        <main
            class="mx-auto flex w-full max-w-2xl flex-1 flex-col px-4 pt-4 pb-24"
        >
            <slot />
        </main>

        <!-- Fixed Mobile-First Bottom Navigation Bar + Elevated Center Scan QR CTA -->
        <nav
            aria-label="Navigasi Petugas"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_rgba(15,23,42,0.06)] backdrop-blur-md supports-[backdrop-filter]:bg-white/90"
        >
            <div
                class="mx-auto grid h-16 w-full max-w-lg grid-cols-5 items-center px-2"
            >
                <Link
                    v-for="item in leftNavItems"
                    :key="item.title"
                    :href="item.href"
                    class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-[11px] font-medium transition-colors"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'font-semibold text-blue-600'
                            : 'text-slate-500 hover:text-slate-900'
                    "
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.title }}</span>
                </Link>

                <!-- Prominent Floating Center Scan QR Button -->
                <div class="flex flex-col items-center justify-center">
                    <Link
                        :href="scannerIndex()"
                        class="-mt-6 flex size-14 flex-col items-center justify-center rounded-full bg-blue-600 text-white shadow-lg ring-4 shadow-blue-600/30 ring-slate-50 transition hover:bg-blue-700 active:scale-95 active:bg-blue-800"
                        :class="
                            isCurrentUrl(scannerIndex())
                                ? 'bg-blue-700 ring-blue-100'
                                : ''
                        "
                        aria-label="Scan QR Cepat"
                    >
                        <QrCode class="size-6" />
                    </Link>
                    <span
                        class="mt-0.5 text-[10px] font-bold tracking-tight"
                        :class="
                            isCurrentUrl(scannerIndex())
                                ? 'text-blue-700'
                                : 'text-slate-600'
                        "
                    >
                        Scan QR
                    </span>
                </div>

                <Link
                    v-for="item in rightNavItems"
                    :key="item.title"
                    :href="item.href"
                    class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-[11px] font-medium transition-colors"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'font-semibold text-blue-600'
                            : 'text-slate-500 hover:text-slate-900'
                    "
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.title }}</span>
                </Link>
            </div>
        </nav>

        <FlashToast />
    </div>
</template>
