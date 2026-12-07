<script setup lang="ts">
import FlashToast from '@/components/FlashToast.vue';
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AuthLayout :title="title" :description="description">
        <slot />
        <FlashToast />
    </AuthLayout>
</template>
