<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Hammer } from '@lucide/vue';
import { dashboard } from '@/routes';

defineProps<{
    title: string;
}>();
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-1 flex-col gap-6 px-4 py-6 md:px-9 md:py-7">
        <h1 class="text-3xl font-extrabold tracking-tight">{{ title }}</h1>
        <div
            class="flex flex-col items-start gap-4 rounded-2xl border bg-card p-8"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-success-soft text-primary"
            >
                <Hammer class="size-6" aria-hidden="true" />
            </div>
            <div>
                <h2 class="text-lg font-bold">Modul ini sedang dibangun</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Halaman {{ title }} belum tersedia. Silakan kembali ke
                    dashboard untuk sementara.
                </p>
            </div>
            <Link
                :href="dashboard()"
                class="inline-flex h-11 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                >Kembali ke Dashboard</Link
            >
        </div>
    </div>
</template>
