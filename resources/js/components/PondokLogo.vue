<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { HTMLAttributes } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { cn } from '@/lib/utils';

/**
 * Logo pondok dari Profil pondok; bila belum diunggah memakai ikon bawaan
 * di dalam ubin berwarna.
 */
const props = defineProps<{
    class?: HTMLAttributes['class'];
    iconClass?: HTMLAttributes['class'];
}>();

const page = usePage();
</script>

<template>
    <span
        :class="
            cn(
                'flex flex-none items-center justify-center overflow-hidden',
                page.props.pondok.logoUrl ? 'bg-white' : '',
                props.class,
            )
        "
    >
        <img
            v-if="page.props.pondok.logoUrl"
            :src="page.props.pondok.logoUrl"
            alt=""
            class="size-full object-contain p-0.5"
        />
        <AppLogoIcon v-else :class="iconClass" />
    </span>
</template>
