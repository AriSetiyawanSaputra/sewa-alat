<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, OctagonAlert, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import FlashToast from '@/components/FlashToast.vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const bannerSuccess = ref<string | null>(null);
const bannerError = ref<string | null>(null);

watch(
    () => [page.props.flash?.success, page.props.flash?.error] as const,
    ([success, error]) => {
        bannerSuccess.value = success ?? null;
        bannerError.value = error ?? null;
    },
    { immediate: true },
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="min-w-0 flex-1 overflow-x-hidden bg-slate-50 text-slate-900"
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-1 opacity-0"
            >
                <div
                    v-if="bannerSuccess || bannerError"
                    class="flex flex-col gap-2 px-4 pt-4 md:px-6"
                >
                    <div
                        v-if="bannerSuccess"
                        role="status"
                        class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
                    >
                        <div class="flex min-w-0 items-start gap-2.5">
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                            />
                            <span class="font-medium break-words">{{
                                bannerSuccess
                            }}</span>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup notifikasi"
                            class="shrink-0 rounded-md p-0.5 text-emerald-700/70 transition-colors hover:bg-emerald-100 hover:text-emerald-900"
                            @click="bannerSuccess = null"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <div
                        v-if="bannerError"
                        role="alert"
                        class="flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                    >
                        <div class="flex min-w-0 items-start gap-2.5">
                            <OctagonAlert
                                class="mt-0.5 size-4 shrink-0 text-rose-600"
                            />
                            <span class="font-medium break-words">{{
                                bannerError
                            }}</span>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup notifikasi"
                            class="shrink-0 rounded-md p-0.5 text-rose-700/70 transition-colors hover:bg-rose-100 hover:text-rose-900"
                            @click="bannerError = null"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                </div>
            </Transition>

            <slot />
        </AppContent>
        <FlashToast />
    </AppShell>
</template>
