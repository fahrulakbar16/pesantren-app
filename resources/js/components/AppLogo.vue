<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex aspect-square size-10 items-center justify-center rounded-xl bg-sidebar-primary text-sidebar-primary-foreground group-data-[collapsible=icon]:size-8 group-data-[collapsible=icon]:rounded-lg"
    >
        <AppLogoIcon
            class="size-[22px] fill-current text-sidebar-primary-foreground group-data-[collapsible=icon]:size-5"
        />
    </div>
    <div class="grid flex-1 text-left text-sm">
        <span
            class="mb-0.5 truncate text-[15px] leading-tight font-extrabold text-foreground"
            >{{ name }}</span
        >
        <span class="truncate text-xs text-muted-foreground"
            >Sistem Informasi Pesantren</span
        >
    </div>
</template>
