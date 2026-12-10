<script setup lang="ts">
defineProps<{
    code: string;
    colorHex?: string | null;
}>();
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold tracking-wider text-slate-800"
    >
        <span
            v-if="colorHex"
            class="size-2 shrink-0 rounded-full ring-1 ring-black/10"
            :style="{ backgroundColor: colorHex }"
        />
        <span>{{ code }}</span>
    </span>
</template>
