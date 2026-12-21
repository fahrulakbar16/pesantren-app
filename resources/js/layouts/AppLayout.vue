<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import SidebarLayout from '@/layouts/app/AppSidebarLayout.vue';
import PortalLayout from '@/layouts/PortalLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

// Admin memakai panel bersidebar; ustadz & wali memakai tata letak aplikasi.
const page = usePage();
</script>

<template>
    <SidebarLayout v-if="page.props.auth.isAdmin" :breadcrumbs="breadcrumbs">
        <slot />
    </SidebarLayout>
    <PortalLayout v-else>
        <slot />
    </PortalLayout>
</template>
