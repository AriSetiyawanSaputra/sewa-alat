<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Box,
    Boxes,
    ClipboardCheck,
    ClipboardList,
    FileBarChart2,
    Layers,
    LayoutGrid,
    PackageCheck,
    PackagePlus,
    QrCode,
    ScanLine,
    Settings,
    Store,
    Tags,
    Users,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminBarangIndex } from '@/routes/admin/barang';
import { index as adminCetakStikerIndex } from '@/routes/admin/cetak-stiker';
import { index as adminKategoriIndex } from '@/routes/admin/kategori';
import { index as adminLaporanIndex } from '@/routes/admin/laporan';
import { index as adminLogAktivitasIndex } from '@/routes/admin/log-aktivitas';
import { index as adminMaintenanceIndex } from '@/routes/admin/maintenance';
import { index as adminPaketBundlingIndex } from '@/routes/admin/paket-bundling';
import { index as adminSettingsIndex } from '@/routes/admin/settings';
import { index as adminUnitBarangIndex } from '@/routes/admin/unit-barang';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as penyewaKatalogIndex } from '@/routes/penyewa/katalog';
import {
    create as penyewaSewaCreate,
    index as penyewaSewaIndex,
} from '@/routes/penyewa/penyewaan';
import { index as petugasAntreanIndex } from '@/routes/petugas/antrean';
import { index as petugasPengembalianIndex } from '@/routes/petugas/pengembalian';
import { index as petugasScannerIndex } from '@/routes/petugas/scanner';
import { index as petugasStockOpnameIndex } from '@/routes/petugas/stock-opname';
import type { NavItem } from '@/types';

type NavGroup = {
    label: string;
    items: NavItem[];
};

const page = usePage();
const role = computed(() => page.props.auth.user?.role ?? 'penyewa');

const navGroups = computed<NavGroup[]>(() => {
    if (role.value === 'admin') {
        return [
            {
                label: 'Utama',
                items: [
                    {
                        title: 'Dashboard',
                        href: dashboard(),
                        icon: LayoutGrid,
                    },
                ],
            },
            {
                label: 'Master & Aset',
                items: [
                    {
                        title: 'Kategori',
                        href: adminKategoriIndex(),
                        icon: Tags,
                    },
                    {
                        title: 'Barang',
                        href: adminBarangIndex(),
                        icon: Box,
                    },
                    {
                        title: 'Unit Fisik',
                        href: adminUnitBarangIndex(),
                        icon: Boxes,
                    },
                    {
                        title: 'Perawatan Aset',
                        href: adminMaintenanceIndex(),
                        icon: Wrench,
                    },
                    {
                        title: 'Paket Bundling',
                        href: adminPaketBundlingIndex(),
                        icon: Layers,
                    },
                    {
                        title: 'Cetak Stiker QR',
                        href: adminCetakStikerIndex(),
                        icon: QrCode,
                    },
                ],
            },
            {
                label: 'Operasional & Audit',
                items: [
                    {
                        title: 'Pengguna',
                        href: adminUsersIndex(),
                        icon: Users,
                    },
                    {
                        title: 'Log Aktivitas',
                        href: adminLogAktivitasIndex(),
                        icon: Activity,
                    },
                    {
                        title: 'Laporan',
                        href: adminLaporanIndex(),
                        icon: FileBarChart2,
                    },
                    {
                        title: 'Pengaturan Toko',
                        href: adminSettingsIndex(),
                        icon: Settings,
                    },
                ],
            },
        ];
    }

    if (role.value === 'petugas') {
        return [
            {
                label: 'Operasional Lapangan',
                items: [
                    {
                        title: 'Dashboard Petugas',
                        href: dashboard(),
                        icon: LayoutGrid,
                    },
                    {
                        title: 'Antrean Sewa',
                        href: petugasAntreanIndex(),
                        icon: ClipboardList,
                    },
                    {
                        title: 'Quick Scan QR',
                        href: petugasScannerIndex(),
                        icon: ScanLine,
                    },
                    {
                        title: 'Pengembalian',
                        href: petugasPengembalianIndex(),
                        icon: PackageCheck,
                    },
                    {
                        title: 'Stock Opname',
                        href: petugasStockOpnameIndex(),
                        icon: ClipboardCheck,
                    },
                ],
            },
        ];
    }

    return [
        {
            label: 'Menu Penyewa',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutGrid,
                },
                {
                    title: 'Katalog Alat',
                    href: penyewaKatalogIndex(),
                    icon: Store,
                },
                {
                    title: 'Penyewaan Saya',
                    href: penyewaSewaIndex(),
                    icon: ClipboardList,
                },
                {
                    title: 'Ajukan Sewa',
                    href: penyewaSewaCreate(),
                    icon: PackagePlus,
                },
            ],
        },
    ];
});
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="sidebar"
        class="border-r border-slate-200 bg-white"
    >
        <SidebarHeader class="border-b border-slate-200 px-2.5 py-2.5">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="hover:bg-slate-100"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="gap-1 py-2">
            <NavMain
                v-for="group in navGroups"
                :key="group.label"
                :items="group.items"
                :label="group.label"
            />
        </SidebarContent>

        <SidebarFooter class="border-t border-slate-200 p-2">
            <NavUser />
        </SidebarFooter>
        <SidebarRail />
    </Sidebar>
    <slot />
</template>
