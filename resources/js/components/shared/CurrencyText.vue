<script setup lang="ts">
import { computed } from 'vue';
import { formatRupiah } from '@/utils/format';

const props = defineProps<{
    amount: number | string | null | undefined;
    suffix?: string;
    freeLabel?: string;
}>();

const numericValue = computed(() => {
    const parsed =
        typeof props.amount === 'string'
            ? Number.parseFloat(props.amount)
            : Number(props.amount ?? 0);

    return Number.isNaN(parsed) ? 0 : parsed;
});

const isFree = computed(
    () => Boolean(props.freeLabel) && numericValue.value === 0,
);

const formatted = computed(() => formatRupiah(numericValue.value));
</script>

<template>
    <span class="tabular-nums">
        <template v-if="isFree">{{ freeLabel }}</template>
        <template v-else>
            {{ formatted
            }}<span v-if="suffix" class="font-normal text-slate-500">{{
                suffix
            }}</span>
        </template>
    </span>
</template>
