<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center bg-gradient-to-br from-slate-50 via-blue-50/60 to-white px-4 py-10 text-slate-900 sm:px-6"
    >
        <div class="w-full max-w-md">
            <div class="mb-6 flex flex-col items-center gap-2 text-center">
                <Link
                    :href="home()"
                    class="inline-flex items-center gap-2.5 font-bold tracking-tight text-slate-900 transition-opacity hover:opacity-90"
                >
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-600/25"
                    >
                        <AppLogoIcon class="size-5 fill-current" />
                    </div>
                    <div class="text-left leading-tight">
                        <span class="block text-lg font-bold tracking-tight">
                            SEWAALAT
                        </span>
                        <span
                            class="block text-[11px] font-medium text-slate-500"
                        >
                            QR Rental &amp; Asset Tracking
                        </span>
                    </div>
                </Link>
            </div>

            <div
                class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xl shadow-blue-900/5 sm:p-8"
            >
                <div class="mb-6 space-y-1.5 text-center">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-slate-500">
                        {{ description }}
                    </p>
                </div>

                <slot />
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                <Link
                    :href="home()"
                    class="font-medium text-slate-600 transition-colors hover:text-blue-600"
                >
                    ← Kembali ke Katalog Publik SewaAlat
                </Link>
            </p>
        </div>
    </div>
</template>
