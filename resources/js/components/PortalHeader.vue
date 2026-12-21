<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';

/**
 * Kepala halaman hijau seperti desain aplikasi HP. Konten di bawahnya
 * bisa "menumpang" dengan margin negatif (-mt-9).
 */
defineProps<{
    title: string;
    subtitle?: string;
    eyebrow?: string;
    back?: NonNullable<InertiaLinkProps['href']>;
}>();
</script>

<template>
    <header
        class="flex flex-col gap-3.5 bg-primary px-5 pt-5 pb-14 text-primary-foreground md:rounded-2xl md:px-7 md:pt-6"
    >
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    v-if="back"
                    :href="back"
                    aria-label="Kembali"
                    class="flex size-11 flex-none items-center justify-center rounded-xl bg-white/15 hover:bg-white/25"
                >
                    <ChevronLeft class="size-5" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <p v-if="eyebrow" class="text-[13px] opacity-90">
                        {{ eyebrow }}
                    </p>
                    <h1 class="truncate text-[19px] font-bold md:text-2xl">
                        {{ title }}
                    </h1>
                </div>
            </div>
            <slot name="action" />
        </div>
        <p v-if="subtitle" class="text-[13px] opacity-90">{{ subtitle }}</p>
    </header>
</template>
