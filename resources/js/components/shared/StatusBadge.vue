<script setup lang="ts">
import { computed } from 'vue';

type Tone = 'amber' | 'blue' | 'emerald' | 'rose';

const props = withDefaults(
    defineProps<{
        status: string;
        label?: string;
        showDot?: boolean;
    }>(),
    {
        showDot: true,
    },
);

const normalizedStatus = computed(() =>
    props.status.trim().toLowerCase().replace(/\s+/g, '_'),
);

const statusMap: Record<string, { tone: Tone; defaultLabel: string }> = {
    // Amber: Menunggu / Belum Bayar / Rusak Ringan / Berjalan / Perawatan / Menunggu Verifikasi KYC
    menunggu: { tone: 'amber', defaultLabel: 'Menunggu' },
    menunggu_verifikasi: { tone: 'amber', defaultLabel: 'Menunggu Verifikasi' },
    belum_lengkap: { tone: 'amber', defaultLabel: 'KYC Belum Lengkap' },
    belum_bayar: { tone: 'amber', defaultLabel: 'Belum Bayar' },
    belum_lunas: { tone: 'amber', defaultLabel: 'Belum Lunas' },
    rusak_ringan: { tone: 'amber', defaultLabel: 'Rusak Ringan' },
    berjalan: { tone: 'amber', defaultLabel: 'Berjalan' },
    perawatan: { tone: 'amber', defaultLabel: 'Perawatan' },
    dijadwalkan: { tone: 'amber', defaultLabel: 'Dijadwalkan' },
    dalam_servis: { tone: 'amber', defaultLabel: 'Dalam Servis' },

    // Blue: Disewa / Disetujui / Aktif / Dipinjam
    disewa: { tone: 'blue', defaultLabel: 'Disewa' },
    disetujui: { tone: 'blue', defaultLabel: 'Disetujui' },
    aktif: { tone: 'blue', defaultLabel: 'Aktif' },
    dipinjam: { tone: 'blue', defaultLabel: 'Dipinjam' },

    // Emerald: Selesai / Dikembalikan / Tersedia / Lunas / Baik / Cocok / Terverifikasi
    selesai: { tone: 'emerald', defaultLabel: 'Selesai' },
    dikembalikan: { tone: 'emerald', defaultLabel: 'Dikembalikan' },
    tersedia: { tone: 'emerald', defaultLabel: 'Tersedia' },
    terverifikasi: { tone: 'emerald', defaultLabel: 'Terverifikasi' },
    lunas: { tone: 'emerald', defaultLabel: 'Lunas' },
    baik: { tone: 'emerald', defaultLabel: 'Baik' },
    cocok: { tone: 'emerald', defaultLabel: 'Cocok' },
    tidak_ada: { tone: 'emerald', defaultLabel: 'Tidak Ada Denda' },

    // Rose: Terlambat / Ditolak / Rusak / Rusak Berat / Hilang / Salah Lokasi / Habis / Nonaktif / Blacklist
    terlambat: { tone: 'rose', defaultLabel: 'Terlambat' },
    ditolak: { tone: 'rose', defaultLabel: 'Ditolak' },
    rusak: { tone: 'rose', defaultLabel: 'Rusak' },
    rusak_berat: { tone: 'rose', defaultLabel: 'Rusak Berat' },
    hilang: { tone: 'rose', defaultLabel: 'Hilang' },
    salah_lokasi: { tone: 'rose', defaultLabel: 'Salah Lokasi' },
    habis: { tone: 'rose', defaultLabel: 'Stok Habis' },
    nonaktif: { tone: 'rose', defaultLabel: 'Nonaktif' },
    diblokir: { tone: 'rose', defaultLabel: 'Blacklist' },
    blacklisted: { tone: 'rose', defaultLabel: 'Blacklist' },
};

const resolved = computed(() => {
    const entry = statusMap[normalizedStatus.value];
    if (entry) {
        return entry;
    }

    const fallbackLabel = props.status
        .replace(/_/g, '')
        .replace(/\b\w/g, (char) => char.toUpperCase());

    return {
        tone: 'amber' as Tone,
        defaultLabel: fallbackLabel,
    };
});

const badgeClasses = computed(() => {
    switch (resolved.value.tone) {
        case 'amber':
            return 'border border-amber-200 bg-amber-50 text-amber-700';
        case 'blue':
            return 'border border-blue-200 bg-blue-50 text-blue-700';
        case 'emerald':
            return 'border border-emerald-200 bg-emerald-50 text-emerald-700';
        case 'rose':
            return 'border border-rose-200 bg-rose-50 text-rose-700';
    }
});

const dotClasses = computed(() => {
    switch (resolved.value.tone) {
        case 'amber':
            return 'bg-amber-500';
        case 'blue':
            return 'bg-blue-600';
        case 'emerald':
            return 'bg-emerald-600';
        case 'rose':
            return 'bg-rose-600';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="badgeClasses"
    >
        <span
            v-if="showDot"
            class="size-1.5 shrink-0 rounded-full"
            :class="dotClasses"
        />
        <span>{{ label ?? resolved.defaultLabel }}</span>
    </span>
</template>
