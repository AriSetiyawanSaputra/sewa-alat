<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChevronDown, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NotificationBell from '@/components/shared/NotificationBell.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import type { BreadcrumbItem } from '@/types';
import { formatRoleLabel } from '@/utils/format';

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
const roleLabel = computed(() => formatRoleLabel(user.value?.role));
const { getInitials } = useInitials();

const roleBadgeClass = computed(() => {
    switch (user.value?.role) {
        case 'admin':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        case 'petugas':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        default:
            return 'border-slate-200 bg-slate-100 text-slate-700';
    }
});
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-14 w-full shrink-0 items-center justify-between gap-2 border-b border-slate-200/80 bg-white/95 px-3 backdrop-blur-md transition-[width,height] ease-linear supports-[backdrop-filter]:bg-white/90 sm:px-4 md:px-6"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden">
            <SidebarTrigger
                class="-ml-0.5 shrink-0 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
            />
            <Separator
                v-if="breadcrumbs && breadcrumbs.length > 0"
                orientation="vertical"
                class="h-4 shrink-0 bg-slate-200"
            />
            <div
                v-if="breadcrumbs && breadcrumbs.length > 0"
                class="min-w-0 flex-1 overflow-hidden"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>

        <div v-if="user" class="flex shrink-0 items-center gap-2">
            <span
                class="hidden items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold sm:inline-flex"
                :class="roleBadgeClass"
            >
                <ShieldCheck class="size-3.5 shrink-0" />
                <span class="whitespace-nowrap">{{ roleLabel }}</span>
            </span>

            <NotificationBell />

            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-9 shrink-0 gap-2 rounded-lg px-1.5 text-slate-700 hover:bg-slate-100 sm:px-2"
                    >
                        <Avatar
                            class="size-7 shrink-0 overflow-hidden rounded-md border border-slate-200"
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
                            class="hidden max-w-28 truncate text-xs font-semibold md:inline"
                        >
                            {{ user.name }}
                        </span>
                        <ChevronDown
                            class="hidden size-3.5 shrink-0 text-slate-400 sm:block"
                        />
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
    </header>
</template>
