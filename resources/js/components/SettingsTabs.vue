<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { index as academicYears } from '@/routes/academic-years';
import { edit as pondokProfile } from '@/routes/pondok-profile';
import { edit as appearance } from '@/routes/appearance';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';

const { isCurrentOrParentUrl } = useCurrentUrl();

const page = usePage();

const tabs = computed(() => [
    // Profil pondok & tahun ajaran hanya untuk admin.
    ...(page.props.auth.isAdmin
        ? [
              { title: 'Profil pondok', href: pondokProfile() },
              { title: 'Tahun ajaran', href: academicYears() },
          ]
        : []),
    { title: 'Profil', href: profile() },
    { title: 'Keamanan', href: security() },
    { title: 'Tampilan', href: appearance() },
]);
</script>

<template>
    <nav aria-label="Bagian pengaturan" class="flex flex-wrap gap-2">
        <Link
            v-for="tab in tabs"
            :key="tab.title"
            :href="tab.href"
            :aria-current="isCurrentOrParentUrl(tab.href) ? 'page' : undefined"
            class="flex h-10 items-center rounded-full border px-[18px] text-sm font-semibold transition"
            :class="
                isCurrentOrParentUrl(tab.href)
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'bg-card text-sidebar-foreground hover:bg-accent'
            "
            >{{ tab.title }}</Link
        >
    </nav>
</template>
