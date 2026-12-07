<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Box,
    Boxes,
    ClipboardCheck,
    ClipboardList,
    FileBarChart2,
    LayoutGrid,
    PackageCheck,
    PackagePlus,
    QrCode,
    ScanLine,
    Store,
    Tags,
    Users,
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
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminBarangIndex } from '@/routes/admin/barang';
import { index as adminCetakStikerIndex } from '@/routes/admin/cetak-stiker';
import { index as adminKategoriIndex } from '@/routes/admin/kategori';
import { index as adminLaporanIndex } from '@/routes/admin/laporan';
import { index as adminLogAktivitasIndex } from '@/routes/admin/log-aktivitas';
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
import { formatRoleLabel } from '@/utils/format';

const page = usePage();
const role = computed(() => page.props.auth.user?.role ?? 'penyewa');

const navGroupLabel = computed(() => `Menu ${formatRoleLabel(role.value)}`);

const mainNavItems = computed<NavItem[]>(() => {
    if (role.value === 'admin') {
        return [
            {
                title: 'Dashboard',
                href: dashboard(),
                icon: LayoutGrid,
            },
            {
                title: 'Pengguna',
                href: adminUsersIndex(),
                icon: Users,
            },
            {
                title: 'Kategori',
                href: adminKategoriIndex(),
                icon: Tags,
            },
            {
                title: 'Katalog Barang',
                href: adminBarangIndex(),
                icon: Box,
            },
            {
                title: 'Unit Fisik',
                href: adminUnitBarangIndex(),
                icon: Boxes,
            },
            {
                title: 'Cetak Stiker QR',
                href: adminCetakStikerIndex(),
                icon: QrCode,
            },
            {
                title: 'Laporan PDF',
                href: adminLaporanIndex(),
                icon: FileBarChart2,
            },
            {
                title: 'Audit Log',
                href: adminLogAktivitasIndex(),
                icon: Activity,
            },
        ];
    }

    if (role.value === 'petugas') {
        return [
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
        ];
    }

    return [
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
    ];
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" :label="navGroupLabel" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
