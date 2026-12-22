<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { computed } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import SettingsTabs from '@/components/SettingsTabs.vue';
import { logout } from '@/routes';

const page = usePage();

// Judul mengikuti tab yang dibuka (untuk admin).
const titles: Record<string, string> = {
    'settings/Pondok': 'Profil pondok',
    'settings/Profile': 'Profil saya',
    'settings/Security': 'Keamanan akun',
    'settings/Appearance': 'Tampilan',
};

const title = computed(() =>
    page.props.auth.isAdmin
        ? (titles[page.component] ?? 'Pengaturan')
        : 'Akun saya',
);

// Profil pondok memakai dua kolom (form + pratinjau), jadi lebih lebar.
const wide = computed(() => page.component === 'settings/Pondok');
</script>

<template>
    <div
        class="flex flex-1 flex-col gap-5 px-4 py-6"
        :class="page.props.auth.isAdmin ? 'md:px-9 md:py-7' : 'md:px-0'"
    >
        <PageHeader
            :eyebrow="page.props.auth.isAdmin ? 'Pengaturan' : 'Profil'"
            :title="title"
        />
        <SettingsTabs />
        <div
            class="flex w-full flex-col gap-5"
            :class="wide ? 'max-w-7xl' : 'max-w-3xl'"
        >
            <slot />
            <!-- Di HP, ustadz & wali keluar dari sini (navigasi bawah tanpa tombol Keluar). -->
            <Link
                v-if="!page.props.auth.isAdmin"
                :href="logout()"
                as="button"
                class="flex h-12 items-center justify-center gap-2 rounded-2xl border bg-card text-sm font-bold text-destructive hover:bg-danger-soft md:hidden"
                @click="router.flushAll()"
            >
                <LogOut class="size-4" aria-hidden="true" />
                Keluar
            </Link>
        </div>
    </div>
</template>
