<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ClipboardCheck,
    ClipboardList,
    Home,
    PackageCheck,
    QrCode,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import FlashToast from '@/components/FlashToast.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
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
import { index as pengembalianIndex } from '@/routes/petugas/pengembalian';
import { index as scannerIndex } from '@/routes/petugas/scanner';
import { index as stockOpnameIndex } from '@/routes/petugas/stock-opname';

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
</script>

<template>
    <div class="flex min-h-svh flex-col bg-muted/30 dark:bg-background">
        <!-- Sticky Mobile Top Header -->
        <header
            class="sticky top-0 z-30 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/85"
        >
            <div
                class="mx-auto flex h-14 w-full max-w-2xl items-center justify-between gap-3 px-4"
            >
                <Link
                    :href="dashboard()"
                    class="flex min-w-0 items-center gap-2.5"
                >
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <AppLogoIcon class="size-5 fill-current" />
                    </div>
                    <div class="min-w-0 leading-tight">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="truncate text-sm font-bold tracking-tight"
                            >
                                SEWAALAT
                            </span>
                            <Badge
                                variant="secondary"
                                class="px-1.5 py-0 text-[10px]"
                            >
                                Petugas
                            </Badge>
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ title }}
                        </p>
                    </div>
                </Link>

                <DropdownMenu v-if="user">
                    <DropdownMenuTrigger :as-child="true">
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-9 rounded-full"
                            aria-label="Menu akun petugas"
                        >
                            <Avatar class="size-8">
                                <AvatarFallback
                                    class="bg-primary/10 text-xs font-semibold text-primary"
                                >
                                    {{ getInitials(user.name) }}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <UserMenuContent :user="user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>

        <!-- Main Scrollable Content -->
        <main
            class="mx-auto flex w-full max-w-2xl flex-1 flex-col px-4 pt-4 pb-24"
        >
            <slot />
        </main>

        <!-- Thumb-Friendly Sticky Bottom Navigation Bar -->
        <nav
            aria-label="Navigasi Petugas"
            class="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-2px_10px_rgba(0,0,0,0.06)] backdrop-blur supports-[backdrop-filter]:bg-background/90"
        >
            <div
                class="mx-auto grid h-16 w-full max-w-2xl grid-cols-5 items-center px-2"
            >
                <Link
                    v-for="item in leftNavItems"
                    :key="item.title"
                    :href="item.href"
                    class="flex flex-col items-center justify-center gap-1 rounded-lg py-1.5 text-[11px] font-medium transition-colors"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'text-primary'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.title }}</span>
                </Link>

                <!-- Elevated Center Scan QR CTA -->
                <div class="flex flex-col items-center justify-center">
                    <Link
                        :href="scannerIndex()"
                        class="-mt-6 flex size-14 flex-col items-center justify-center rounded-full border-4 border-background bg-primary text-primary-foreground shadow-lg transition-transform active:scale-95"
                        :class="
                            isCurrentUrl(scannerIndex())
                                ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                                : ''
                        "
                        aria-label="Scan QR Cepat"
                    >
                        <QrCode class="size-6" />
                    </Link>
                    <span
                        class="mt-0.5 text-[10px] font-semibold"
                        :class="
                            isCurrentUrl(scannerIndex())
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                    >
                        Scan QR
                    </span>
                </div>

                <Link
                    v-for="item in rightNavItems"
                    :key="item.title"
                    :href="item.href"
                    class="flex flex-col items-center justify-center gap-1 rounded-lg py-1.5 text-[11px] font-medium transition-colors"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'text-primary'
                            : 'text-muted-foreground hover:text-foreground'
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
