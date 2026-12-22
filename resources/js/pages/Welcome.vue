<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { dashboard, login } from '@/routes';

const page = usePage();
</script>

<template>
    <Head title="Selamat datang" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-background p-6 text-foreground"
    >
        <main
            class="flex w-full max-w-md flex-col items-center gap-6 rounded-2xl border bg-card p-10 text-center"
        >
            <div
                class="flex size-16 items-center justify-center rounded-2xl bg-primary text-primary-foreground"
            >
                <AppLogoIcon class="size-9" />
            </div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">
                    {{ page.props.pondok.name }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Sistem Informasi Pesantren
                </p>
            </div>
            <Link
                :href="page.props.auth.user ? dashboard() : login()"
                class="inline-flex h-11 w-full items-center justify-center rounded-[10px] bg-primary px-[18px] text-sm font-bold text-primary-foreground hover:bg-primary/90"
            >
                {{ page.props.auth.user ? 'Buka dashboard' : 'Masuk' }}
            </Link>
        </main>
    </div>
</template>
