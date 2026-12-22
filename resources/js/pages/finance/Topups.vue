<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import FinanceTabs from '@/components/finance/FinanceTabs.vue';
import TopupCard from '@/components/finance/TopupCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { useTableFilters } from '@/composables/useTableFilters';
import { index as balances } from '@/routes/pocket-money';
import { index } from '@/routes/pocket-money/topups';
import type { Option, Paginated, Topup } from '@/types';

const props = defineProps<{
    topups: Paginated<Topup>;
    filters: { status: string; q: string };
    counts: Record<string, number>;
    options: { statuses: Option[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Uang saku', href: balances() },
            { title: 'Konfirmasi top up', href: index() },
        ],
    },
});

const { form } = useTableFilters({ ...props.filters }, () => index.url());

const emptyText: Record<string, string> = {
    menunggu: 'Tidak ada top up yang menunggu konfirmasi.',
    diterima: 'Belum ada top up yang diterima.',
    ditolak: 'Belum ada top up yang ditolak.',
};
</script>

<template>
    <Head title="Konfirmasi top up" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Keuangan" title="Konfirmasi top up" />
        <FinanceTabs />

        <div
            class="flex flex-wrap items-center gap-3 rounded-[14px] border bg-card p-3.5"
        >
            <div
                role="radiogroup"
                aria-label="Status"
                class="flex flex-wrap gap-1.5"
            >
                <button
                    v-for="o in options.statuses"
                    :key="o.value"
                    type="button"
                    role="radio"
                    :aria-checked="form.status === o.value"
                    class="flex h-11 items-center gap-2 rounded-[10px] px-3.5 text-sm font-semibold transition"
                    :class="
                        form.status === o.value
                            ? 'bg-sidebar-accent text-primary'
                            : 'text-muted-foreground hover:bg-accent'
                    "
                    @click="form.status = o.value"
                >
                    {{ o.label }}
                    <span class="text-xs tabular-nums opacity-80">{{
                        counts[o.value] ?? 0
                    }}</span>
                </button>
            </div>
            <label
                class="flex h-11 min-w-0 flex-[1_1_240px] items-center gap-2 rounded-[10px] border border-input px-3.5 text-sm focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/40"
            >
                <Search
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="form.q"
                    type="search"
                    placeholder="Cari santri atau nama pengirim"
                    aria-label="Cari top up"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
        </div>

        <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
            <TopupCard
                v-for="t in topups.data"
                :key="t.id"
                :topup="t"
                reviewable
                show-student
            />
        </div>
        <p
            v-if="!topups.data.length"
            class="rounded-2xl border bg-card px-5 py-12 text-center text-sm text-muted-foreground"
        >
            {{ emptyText[filters.status] }}
        </p>

        <div v-if="topups.last_page > 1" class="flex justify-end text-[13px]">
            <Pagination :links="topups.links" />
        </div>
    </div>
</template>
