<script setup lang="ts">
defineProps<{
    eyebrow?: string;
    title: string;
}>();
</script>

<template>
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p v-if="eyebrow" class="text-sm text-muted-foreground">
                {{ eyebrow }}
            </p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight">
                {{ title }}
            </h1>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap gap-3">
            <slot />
        </div>
    </header>
</template>
