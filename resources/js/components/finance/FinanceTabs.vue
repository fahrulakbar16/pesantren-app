<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { index as balances } from '@/routes/pocket-money';
import { index as topups } from '@/routes/pocket-money/topups';

const page = usePage();
const { currentUrl } = useCurrentUrl();

const tabs = [
    {
        title: 'Saldo santri',
        href: balances(),
        match: (u: string) => !u.includes('/konfirmasi'),
    },
    {
        title: 'Konfirmasi top up',
        href: topups(),
        match: (u: string) => u.includes('/konfirmasi'),
        badge: true,
    },
];
</script>

<template>
    <nav aria-label="Bagian uang saku" class="flex flex-wrap gap-2">
        <Link
            v-for="tab in tabs"
            :key="tab.title"
            :href="tab.href"
            :aria-current="tab.match(currentUrl) ? 'page' : undefined"
            class="flex h-10 items-center gap-2 rounded-full border px-[18px] text-sm font-semibold transition"
            :class="
                tab.match(currentUrl)
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'bg-card text-sidebar-foreground hover:bg-accent'
            "
        >
            {{ tab.title }}
            <span
                v-if="tab.badge && page.props.pendingTopups"
                class="rounded-full bg-warning px-2 py-0.5 text-xs font-bold text-warning-foreground"
                >{{ page.props.pendingTopups }}</span
            >
        </Link>
    </nav>
</template>
