<script setup lang="ts">
import {
    Boxes,
    Camera,
    Compass,
    Headphones,
    Laptop,
    Wrench,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CurrencyText from '@/components/shared/CurrencyText.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';

const props = defineProps<{
    namaBarang: string;
    merkModel?: string | null;
    deskripsi?: string | null;
    fotoUrl?: string | null;
    tarifSewaHarian: string | number;
    dendaPerHari?: string | number | null;
    stokTersedia: number;
    kategori?: {
        kode_kategori: string;
        nama_kategori?: string;
        kode_warna: string;
    } | null;
    staggerIndex?: number;
}>();

const imageError = ref(false);

watch(
    () => props.fotoUrl,
    () => {
        imageError.value = false;
    },
);

const hasValidImage = computed(
    () => Boolean(props.fotoUrl) && !imageError.value,
);

const accentHex = computed(() => props.kategori?.kode_warna || '#2563EB');

const categoryIcon = computed(() => {
    const code = props.kategori?.kode_kategori?.toUpperCase() ?? '';
    if (code.startsWith('CAM')) {
        return Camera;
    }
    if (code.startsWith('AUD')) {
        return Headphones;
    }
    if (code.startsWith('TLS')) {
        return Wrench;
    }
    if (code.startsWith('OUT')) {
        return Compass;
    }
    if (code.startsWith('IT')) {
        return Laptop;
    }
    return Boxes;
});

const placeholderStyle = computed(() => ({
    backgroundColor: `${accentHex.value}14`,
    backgroundImage: `radial-gradient(${accentHex.value}28 1px, transparent 1px)`,
    backgroundSize: '14px 14px',
}));

const animationStyle = computed(() =>
    props.staggerIndex !== undefined
        ? { animationDelay: `${Math.min(props.staggerIndex, 8) * 35}ms` }
        : undefined,
);
</script>

<template>
    <article
        class="group animate-fade-up flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-lg"
        :style="animationStyle"
    >
        <!-- Media Header (4:3) -->
        <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
            <template v-if="hasValidImage">
                <img
                    :src="fotoUrl!"
                    :alt="namaBarang"
                    loading="lazy"
                    class="h-full w-full object-cover transition-transform duration-300 ease-out group-hover:scale-105"
                    @error="imageError = true"
                />
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-b from-slate-900/35 via-transparent to-slate-900/25"
                />
            </template>
            <div
                v-else
                class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 transition-transform duration-300 ease-out group-hover:scale-[1.03]"
                :style="placeholderStyle"
            >
                <div
                    class="flex size-14 items-center justify-center rounded-2xl border border-white/90 bg-white/95 shadow-xs backdrop-blur-sm"
                >
                    <component
                        :is="categoryIcon"
                        class="size-7"
                        :style="{ color: accentHex }"
                    />
                </div>
                <span
                    v-if="kategori?.nama_kategori"
                    class="max-w-[85%] truncate rounded-full bg-white/90 px-2.5 py-0.5 text-[11px] font-medium text-slate-700 backdrop-blur-sm"
                >
                    {{ kategori.nama_kategori }}
                </span>
            </div>

            <!-- Top-Left Category Badge -->
            <div
                v-if="kategori"
                class="absolute top-3 left-3 z-10 inline-flex max-w-[52%] items-center gap-1.5 rounded-full border border-white/80 bg-white/90 px-2.5 py-1 text-[11px] font-semibold text-slate-800 shadow-sm backdrop-blur-sm"
            >
                <span
                    class="size-2 shrink-0 rounded-full ring-1 ring-black/15"
                    :style="{ backgroundColor: accentHex }"
                />
                <span class="truncate font-mono tracking-wider">
                    {{ kategori.kode_kategori }}
                </span>
            </div>

            <!-- Top-Right Stock Status Badge -->
            <div
                class="absolute top-3 right-3 z-10 rounded-full bg-white/95 p-0.5 shadow-sm backdrop-blur-sm"
            >
                <StatusBadge
                    :status="stokTersedia > 0 ? 'tersedia' : 'habis'"
                    :label="
                        stokTersedia > 0
                            ? `Tersedia ${stokTersedia} unit`
                            : 'Stok Habis'
                    "
                />
            </div>
        </div>

        <!-- Card Body -->
        <div class="flex flex-1 flex-col p-4 sm:p-5">
            <h3
                class="line-clamp-1 text-base font-semibold text-slate-900 transition-colors group-hover:text-blue-700"
                :title="namaBarang"
            >
                {{ namaBarang }}
            </h3>
            <p
                v-if="merkModel"
                class="mt-0.5 truncate text-xs font-medium text-slate-500"
            >
                {{ merkModel }}
            </p>
            <p
                class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-500 sm:text-sm"
            >
                {{
                    deskripsi ||
                    'Peralatan terverifikasi QR Code siap pakai dari gudang SewaAlat.'
                }}
            </p>

            <!-- Bottom-Aligned Pricing & Actions -->
            <div class="mt-auto">
                <div class="my-3.5 border-t border-slate-100" />

                <div>
                    <CurrencyText
                        :amount="tarifSewaHarian"
                        suffix="/hari"
                        free-label="Gratis"
                        class="block text-lg font-bold text-slate-900 tabular-nums"
                    />
                    <p
                        v-if="
                            dendaPerHari !== null && dendaPerHari !== undefined
                        "
                        class="mt-0.5 text-xs text-slate-500"
                    >
                        Denda terlambat:
                        <CurrencyText
                            :amount="dendaPerHari"
                            suffix="/hari"
                            class="font-medium text-slate-700"
                        />
                    </p>
                </div>

                <div class="mt-3.5">
                    <slot name="actions" />
                </div>
            </div>
        </div>
    </article>
</template>
