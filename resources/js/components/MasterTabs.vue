<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { index as academicYears } from '@/routes/academic-years';
import { index as classrooms } from '@/routes/classrooms';
import { edit as profile } from '@/routes/profile';
import { index as rooms } from '@/routes/rooms';

const { isCurrentUrl } = useCurrentUrl();

const tabs = [
    { title: 'Tahun ajaran', href: academicYears() },
    { title: 'Kelas diniyah', href: classrooms() },
    { title: 'Kamar asrama', href: rooms() },
];
</script>

<template>
    <nav
        aria-label="Bagian pengaturan"
        class="flex flex-wrap items-center gap-2"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.title"
            :href="tab.href"
            :aria-current="isCurrentUrl(tab.href) ? 'page' : undefined"
            class="flex h-10 items-center rounded-full border px-[18px] text-sm font-semibold transition"
            :class="
                isCurrentUrl(tab.href)
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'bg-card text-sidebar-foreground hover:bg-accent'
            "
            >{{ tab.title }}</Link
        >
        <Link
            :href="profile()"
            class="ml-auto text-sm font-semibold text-primary hover:underline"
            >Pengaturan akun</Link
        >
    </nav>
</template>
