<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    BedDouble,
    BookOpen,
    BookOpenCheck,
    DoorOpen,
    FileChartColumn,
    GraduationCap,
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
import { edit as pengaturan } from '@/routes/pondok-profile';
import { index as asrama } from '@/routes/asrama';
import { index as kelas } from '@/routes/classrooms';
import { index as kedisiplinan } from '@/routes/kedisiplinan';
import { index as keuangan } from '@/routes/pocket-money';
import { index as laporan } from '@/routes/laporan';
import { index as madin } from '@/routes/madin';
import { index as pengajian } from '@/routes/study-circles';
import { index as psb } from '@/routes/psb';
import { index as kamar } from '@/routes/rooms';
import { index as setoran } from '@/routes/setoran';
import { index as pegawai } from '@/routes/staff';
import { index as santri } from '@/routes/students';
import type { NavGroup } from '@/types';

const page = usePage();

const navGroups = computed<NavGroup[]>(() => [
    {
        items: [{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid }],
    },
    {
        label: 'Master data',
        items: [
            { title: 'Data Santri', href: santri(), icon: Users },
            { title: 'Kamar', href: kamar(), icon: BedDouble },
            { title: 'Kelas Diniyah', href: kelas(), icon: School },
            { title: 'Ustadz & Pegawai', href: pegawai(), icon: UserCog },
        ],
    },
    {
        label: 'Kesantrian',
        items: [
            { title: 'Penerimaan Santri (PSB)', href: psb(), icon: UserPlus },
            { title: 'Asrama & Perizinan', href: asrama(), icon: DoorOpen },
            {
                title: 'Pelanggaran & Prestasi',
                href: kedisiplinan(),
                icon: ShieldAlert,
            },
        ],
    },
    {
        label: 'Pendidikan',
        items: [
            { title: 'Madrasah Diniyah', href: madin(), icon: GraduationCap },
            { title: 'Pengajian Kitab', href: pengajian(), icon: BookOpen },
            {
                title: "Setoran Al-Qur'an",
                href: setoran(),
                icon: BookOpenCheck,
            },
        ],
    },
    {
        label: 'Administrasi',
        items: [
            {
                title: 'Keuangan',
                href: keuangan(),
                icon: Wallet,
                activePrefix: '/keuangan',
                badge: page.props.pendingTopups,
            },
            { title: 'Laporan', href: laporan(), icon: FileChartColumn },
            {
                title: 'Pengaturan',
                href: pengaturan(),
                icon: Settings,
                activePrefix: ['/pengaturan', '/settings'],
            },
        ],
    },
]);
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
            <NavMain :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
