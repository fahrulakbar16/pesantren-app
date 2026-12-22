<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import PondokLogo from '@/components/PondokLogo.vue';

const page = usePage();
</script>

<template>
    <PondokLogo
        class="aspect-square size-10 rounded-xl bg-sidebar-primary text-sidebar-primary-foreground group-data-[collapsible=icon]:size-8 group-data-[collapsible=icon]:rounded-lg"
        icon-class="size-[22px] group-data-[collapsible=icon]:size-5"
    />
    <div class="grid flex-1 text-left text-sm">
        <span
            class="mb-0.5 truncate text-[15px] leading-tight font-extrabold text-foreground"
            :title="page.props.pondok.name"
            >{{ page.props.pondok.shortName }}</span
        >
        <span class="truncate text-xs text-muted-foreground">{{
            page.props.pondok.city
                ? `Sistem Informasi Pesantren · ${page.props.pondok.city}`
                : 'Sistem Informasi Pesantren'
        }}</span>
    </div>
</template>
