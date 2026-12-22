<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Terang' },
    { value: 'dark', Icon: Moon, label: 'Gelap' },
    { value: 'system', Icon: Monitor, label: 'Ikuti perangkat' },
] as const;
</script>

<template>
    <div
        class="inline-flex flex-wrap gap-1 rounded-xl bg-muted p-1"
        role="group"
        aria-label="Mode tampilan"
    >
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            :aria-pressed="appearance === value"
            @click="updateAppearance(value)"
            :class="[
                'flex h-10 items-center rounded-[10px] px-4 text-sm font-semibold transition-colors',
                appearance === value
                    ? 'bg-card text-primary shadow-xs'
                    : 'text-muted-foreground hover:bg-accent hover:text-foreground',
            ]"
        >
            <component :is="Icon" class="-ml-1 size-4" aria-hidden="true" />
            <span class="ml-2">{{ label }}</span>
        </button>
    </div>
</template>
