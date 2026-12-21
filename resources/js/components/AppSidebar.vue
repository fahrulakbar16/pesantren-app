<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BedDouble,
    BookOpen,
    BookOpenCheck,
    FileChartColumn,
    LayoutGrid,
    School,
    Settings,
    ShieldAlert,
    UserCog,
    UserPlus,
    Users,
    Wallet,
} from '@lucide/vue';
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
import { index as pengaturan } from '@/routes/academic-years';
import { index as asrama } from '@/routes/asrama';
import { index as kedisiplinan } from '@/routes/kedisiplinan';
import { index as keuangan } from '@/routes/keuangan';
import { index as laporan } from '@/routes/laporan';
import { index as madin } from '@/routes/madin';
import { index as pengajian } from '@/routes/pengajian';
import { index as psb } from '@/routes/psb';
import { index as setoran } from '@/routes/setoran';
import { index as pegawai } from '@/routes/staff';
import { index as santri } from '@/routes/students';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Penerimaan Santri (PSB)', href: psb(), icon: UserPlus },
    { title: 'Data Santri', href: santri(), icon: Users },
    { title: 'Ustadz & Pegawai', href: pegawai(), icon: UserCog },
    { title: 'Madrasah Diniyah', href: madin(), icon: School },
    { title: 'Pengajian Kitab', href: pengajian(), icon: BookOpen },
    { title: "Setoran Al-Qur'an", href: setoran(), icon: BookOpenCheck },
    { title: 'Asrama & Perizinan', href: asrama(), icon: BedDouble },
    {
        title: 'Pelanggaran & Prestasi',
        href: kedisiplinan(),
        icon: ShieldAlert,
    },
    { title: 'Keuangan', href: keuangan(), icon: Wallet },
    { title: 'Laporan', href: laporan(), icon: FileChartColumn },
    {
        title: 'Pengaturan',
        href: pengaturan(),
        icon: Settings,
        activePrefix: '/pengaturan',
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader
            class="px-4 pt-6 pb-0 group-data-[collapsible=icon]:px-2"
        >
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="gap-3 px-1.5 hover:bg-transparent active:bg-transparent"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
