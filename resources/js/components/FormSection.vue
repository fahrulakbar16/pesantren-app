<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <section
        class="grid gap-6 rounded-2xl border bg-card p-6 lg:grid-cols-[240px_1fr]"
    >
        <div>
            <h2 class="text-[17px] font-bold">{{ title }}</h2>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <slot />
        </div>
    </section>
</template>
