<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

defineProps<{
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}>();

function cleanLabel(label: string): string {
    return label
        .replace(/&laquo;\s*/g, '‹')
        .replace(/\s*&raquo;/g, ' ›')
        .replace(/Previous/i, 'Sebelumnya')
        .replace(/Next/i, 'Berikutnya');
}
</script>

<template>
    <div
        v-if="total > 0"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 pt-4 sm:flex-row"
    >
        <p class="text-xs text-slate-500 tabular-nums">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ from ?? 0 }}</span>
            –
            <span class="font-semibold text-slate-700">{{ to ?? 0 }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ total }}</span>
            data
        </p>

        <div v-if="links.length > 3" class="flex flex-wrap items-center gap-1">
            <template v-for="link in links" :key="link.label">
                <Button
                    v-if="link.url"
                    as-child
                    size="sm"
                    :variant="link.active ? 'default' : 'outline'"
                    class="h-8 rounded-lg px-2.5 text-xs tabular-nums"
                    :class="
                        link.active
                            ? 'border-blue-600 bg-blue-600 text-white hover:bg-blue-700'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-blue-50/70 hover:text-blue-700'
                    "
                >
                    <Link :href="link.url" preserve-scroll preserve-state>
                        {{ cleanLabel(link.label) }}
                    </Link>
                </Button>
                <Button
                    v-else
                    size="sm"
                    variant="outline"
                    disabled
                    class="h-8 rounded-lg border-slate-200 bg-white px-2.5 text-xs text-slate-400 opacity-60"
                >
                    {{ cleanLabel(link.label) }}
                </Button>
            </template>
        </div>
    </div>
</template>
