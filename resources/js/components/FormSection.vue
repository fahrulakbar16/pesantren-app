<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <!-- Container query: dua kolom hanya bila kartunya cukup lebar. -->
    <section
        class="@container grid gap-6 rounded-2xl border bg-card p-6 @3xl:grid-cols-[220px_1fr]"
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
