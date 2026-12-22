<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { newsDot } from '@/types';
import type { NewsItem } from '@/types';

defineProps<{ items: NewsItem[] }>();
</script>

<template>
    <ul class="flex flex-col">
        <li v-for="n in items" :key="n.id">
            <component
                :is="n.url ? Link : 'div'"
                v-bind="n.url ? { href: n.url } : {}"
                class="-mx-2 flex gap-3 rounded-xl px-2 py-2.5"
                :class="{ 'hover:bg-accent': n.url }"
            >
                <span
                    class="mt-1.5 size-2 flex-none rounded-full"
                    :class="newsDot[n.tone] ?? 'bg-primary'"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <p class="text-sm" :class="{ 'font-bold': !n.read }">
                        {{ n.title }}
                        <span v-if="!n.read" class="sr-only"
                            >(belum dibaca)</span
                        >
                    </p>
                    <p v-if="n.body" class="text-[13px] text-muted-foreground">
                        {{ n.body }}
                    </p>
                    <p class="text-xs text-muted-foreground">{{ n.time }}</p>
                </div>
            </component>
        </li>
    </ul>
</template>
