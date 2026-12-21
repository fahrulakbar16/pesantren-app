<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import type { PaginationLink } from '@/types';

const props = defineProps<{ links: PaginationLink[] }>();

const prev = computed(() => props.links[0]);
const next = computed(() => props.links[props.links.length - 1]);
const pages = computed(() => props.links.slice(1, -1));

const base =
    'flex size-11 items-center justify-center rounded-[10px] text-sm transition';
</script>

<template>
    <nav
        v-if="links.length > 3"
        aria-label="Halaman"
        class="flex flex-wrap gap-1.5"
    >
        <component
            :is="prev?.url ? Link : 'span'"
            :href="prev?.url ?? undefined"
            preserve-scroll
            aria-label="Halaman sebelumnya"
            :class="[
                base,
                'border bg-card',
                prev?.url ? 'hover:bg-accent' : 'opacity-40',
            ]"
        >
            <ChevronLeft class="size-4" aria-hidden="true" />
        </component>
        <template v-for="(link, i) in pages" :key="i">
            <span
                v-if="!link.url"
                :class="[base, 'text-muted-foreground']"
                aria-hidden="true"
                >…</span
            >
            <Link
                v-else
                :href="link.url"
                preserve-scroll
                :aria-current="link.active ? 'page' : undefined"
                :class="[
                    base,
                    link.active
                        ? 'bg-primary font-bold text-primary-foreground'
                        : 'border bg-card hover:bg-accent',
                ]"
                >{{ link.label }}</Link
            >
        </template>
        <component
            :is="next?.url ? Link : 'span'"
            :href="next?.url ?? undefined"
            preserve-scroll
            aria-label="Halaman berikutnya"
            :class="[
                base,
                'border bg-card',
                next?.url ? 'hover:bg-accent' : 'opacity-40',
            ]"
        >
            <ChevronRight class="size-4" aria-hidden="true" />
        </component>
    </nav>
</template>
