<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { QrCode } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const name = computed(() => (page.props.name as string) || 'SewaAlat');
</script>

<template>
    <div
        class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-white shadow-sm shadow-blue-600/20"
    >
        <QrCode class="size-4.5" />
    </div>
    <div class="ml-1 grid flex-1 text-left leading-tight">
        <span class="truncate text-sm font-bold tracking-tight text-slate-900">
            {{ name }}
        </span>
        <span class="truncate text-[11px] font-medium text-slate-500">
            Asset &amp; Rental OS
        </span>
    </div>
</template>
