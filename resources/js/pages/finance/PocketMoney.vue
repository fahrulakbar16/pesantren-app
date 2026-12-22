<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Clock, HandCoins, Search, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import FinanceTabs from '@/components/finance/FinanceTabs.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { useTableFilters } from '@/composables/useTableFilters';
import { rupiah } from '@/lib/format';
import { index, show } from '@/routes/pocket-money';
import { index as topups } from '@/routes/pocket-money/topups';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    nis: string;
    name: string;
    classroom: string | null;
    room: string | null;
    balance: number;
    pendingTopups: number;
};

const props = defineProps<{
    students: Paginated<Row>;
    filters: { q: string; gender: string };
    summary: {
        totalBalance: number;
        pendingCount: number;
        pendingAmount: number;
        withdrawnToday: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Uang saku', href: index() }],
    },
});

const { form } = useTableFilters({ ...props.filters }, () => index.url());

const summaryText = computed(() => {
    const { from, to, total } = props.students;

    return total
        ? `Menampilkan ${from}–${to} dari ${total} santri`
        : 'Tidak ada santri yang cocok';
});
</script>

<template>
    <Head title="Uang saku" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Keuangan" title="Uang saku santri" />
        <FinanceTabs />

        <div class="grid gap-3 sm:grid-cols-3">
            <div
                class="flex items-center gap-3.5 rounded-2xl border bg-card p-4"
            >
                <span
                    class="flex size-11 flex-none items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                >
                    <Wallet class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Total saldo dititipkan
                    </p>
                    <p class="text-lg font-extrabold">
                        {{ rupiah(summary.totalBalance) }}
                    </p>
                </div>
            </div>
            <Link
                :href="topups()"
                class="flex items-center gap-3.5 rounded-2xl border bg-card p-4 hover:border-primary"
            >
                <span
                    class="flex size-11 flex-none items-center justify-center rounded-xl bg-warning text-warning-foreground"
                >
                    <Clock class="size-5" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-muted-foreground">
                        Menunggu konfirmasi
                    </p>
                    <p class="text-lg font-extrabold">
                        {{ summary.pendingCount }} top up
                    </p>
                    <p
                        v-if="summary.pendingCount"
                        class="text-xs text-muted-foreground"
                    >
                        {{ rupiah(summary.pendingAmount) }}
                    </p>
                </div>
                <ChevronRight
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
            </Link>
            <div
                class="flex items-center gap-3.5 rounded-2xl border bg-card p-4"
            >
                <span
                    class="flex size-11 flex-none items-center justify-center rounded-xl bg-danger-soft text-destructive"
                >
                    <HandCoins class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Diambil hari ini
                    </p>
                    <p class="text-lg font-extrabold">
                        {{ rupiah(summary.withdrawnToday) }}
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 rounded-[14px] border bg-card p-3.5">
            <label
                class="flex h-11 min-w-0 flex-[2_1_240px] items-center gap-2 rounded-[10px] border border-input px-3.5 text-sm focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/40"
            >
                <Search
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="form.q"
                    type="search"
                    placeholder="Cari nama santri, NIS, atau nama wali"
                    aria-label="Cari santri"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
            <NativeSelect
                v-model="form.gender"
                aria-label="Putra/putri"
                class="flex-[1_1_160px]"
            >
                <option value="">Putra & putri</option>
                <option value="L">Putra</option>
                <option value="P">Putri</option>
            </NativeSelect>
        </div>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-14 px-4 py-3 pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Santri</th>
                            <th scope="col" class="px-4 py-3">Kelas / kamar</th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Saldo
                            </th>
                            <th scope="col" class="px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(s, i) in students.data"
                            :key="s.id"
                            class="border-b last:border-b-0"
                        >
                            <td
                                class="px-4 py-3 pl-5 text-muted-foreground tabular-nums"
                            >
                                {{ (students.from ?? 1) + i }}
                            </td>
                            <th scope="row" class="px-4 py-3 text-left">
                                <span class="block font-bold">{{
                                    s.name
                                }}</span>
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                    >NIS {{ s.nis }}</span
                                >
                                <span
                                    v-if="s.pendingTopups"
                                    class="ml-2 rounded-full bg-warning px-2 py-0.5 text-[11px] font-semibold text-warning-foreground"
                                    >{{ s.pendingTopups }} top up menunggu</span
                                >
                            </th>
                            <td class="px-4 py-3">
                                {{
                                    [s.classroom, s.room]
                                        .filter(Boolean)
                                        .join(' · ') || '–'
                                }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-bold tabular-nums"
                                :class="{ 'text-muted-foreground': !s.balance }"
                            >
                                {{ rupiah(s.balance) }}
                            </td>
                            <td class="px-4 py-3 pr-5 text-right">
                                <Link
                                    :href="show(s.id)"
                                    class="inline-flex h-10 items-center gap-1 rounded-[10px] px-3 text-sm font-semibold text-primary hover:bg-accent"
                                    :aria-label="`Kelola uang saku ${s.name}`"
                                >
                                    Kelola
                                    <ChevronRight
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!students.data.length">
                            <td
                                colspan="5"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                Tidak ada santri yang cocok dengan pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-3.5 text-[13px] text-muted-foreground"
            >
                <span>{{ summaryText }}</span>
                <Pagination :links="students.links" />
            </div>
        </section>
    </div>
</template>
