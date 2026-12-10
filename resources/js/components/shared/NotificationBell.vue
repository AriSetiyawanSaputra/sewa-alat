<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, ExternalLink } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    read as markNotificationRead,
    readAll as markAllNotificationsRead,
} from '@/routes/notifications';
import type { NotificationItem } from '@/types/auth';

const page = usePage();
const summary = computed(
    () =>
        page.props.notifications ?? {
            unread_count: 0,
            items: [] as NotificationItem[],
        },
);

const busy = ref(false);

function formatRelativeTime(iso: string | null): string {
    if (!iso) {
        return '';
    }
    const diffMs = Date.now() - new Date(iso).getTime();
    const minutes = Math.max(0, Math.floor(diffMs / 60000));
    if (minutes < 1) {
        return 'Baru saja';
    }
    if (minutes < 60) {
        return `${minutes} mnt lalu`;
    }
    const hours = Math.floor(minutes / 60);
    if (hours < 24) {
        return `${hours} jam lalu`;
    }
    const days = Math.floor(hours / 24);
    return `${days} hari lalu`;
}

function openNotification(item: NotificationItem): void {
    const navigate = () => {
        if (item.url) {
            router.visit(item.url);
        }
    };

    if (item.read_at) {
        navigate();
        return;
    }

    router.post(
        markNotificationRead.url(item.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => navigate(),
        },
    );
}

function markAllRead(): void {
    if (summary.value.unread_count === 0 || busy.value) {
        return;
    }

    busy.value = true;
    router.post(
        markAllNotificationsRead.url(),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

function categoryBadgeClass(category: string): string {
    switch (category) {
        case 'pembayaran':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'kyc':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'pengembalian':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        default:
            return 'bg-blue-50 text-blue-700 border-blue-200';
    }
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon-sm"
                class="relative size-9 rounded-lg text-slate-600 hover:bg-blue-50 hover:text-blue-700"
                aria-label="Notifikasi"
            >
                <Bell class="size-4.5" />
                <span
                    v-if="summary.unread_count > 0"
                    class="absolute -top-0.5 -right-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white tabular-nums ring-2 ring-white"
                >
                    {{
                        summary.unread_count > 99 ? '99+' : summary.unread_count
                    }}
                </span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent
            align="end"
            :side-offset="8"
            class="w-80 overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-0 shadow-lg sm:w-96"
        >
            <div
                class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-3"
            >
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-slate-900">
                        Notifikasi
                    </span>
                    <span
                        v-if="summary.unread_count > 0"
                        class="rounded-full bg-blue-600 px-2 py-0.5 text-[11px] font-semibold text-white tabular-nums"
                    >
                        {{ summary.unread_count }} baru
                    </span>
                </div>
                <button
                    v-if="summary.unread_count > 0"
                    type="button"
                    :disabled="busy"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 transition hover:text-blue-700 disabled:opacity-50"
                    @click="markAllRead"
                >
                    <CheckCheck class="size-3.5" />
                    Tandai semua dibaca
                </button>
            </div>

            <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                <div
                    v-if="summary.items.length === 0"
                    class="px-4 py-8 text-center text-xs text-slate-500"
                >
                    Belum ada notifikasi untuk akun Anda.
                </div>

                <button
                    v-for="item in summary.items"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-blue-50/50"
                    :class="!item.read_at ? 'bg-blue-50/30' : 'bg-white'"
                    @click="openNotification(item)"
                >
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="!item.read_at ? 'bg-blue-600' : 'bg-slate-200'"
                    />
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="truncate text-xs font-semibold text-slate-900"
                            >
                                {{ item.title }}
                            </span>
                            <span
                                class="shrink-0 text-[10px] text-slate-400 tabular-nums"
                            >
                                {{ formatRelativeTime(item.created_at) }}
                            </span>
                        </div>
                        <p class="line-clamp-2 text-xs text-slate-600">
                            {{ item.message }}
                        </p>
                        <div class="flex items-center justify-between pt-0.5">
                            <span
                                class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-medium capitalize"
                                :class="categoryBadgeClass(item.category)"
                            >
                                {{ item.category }}
                            </span>
                            <span
                                v-if="item.url"
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-blue-600"
                            >
                                Buka
                                <ExternalLink class="size-3" />
                            </span>
                        </div>
                    </div>
                </button>
            </div>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
