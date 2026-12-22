<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import FinanceTabs from '@/components/finance/FinanceTabs.vue';
import { Link } from '@inertiajs/vue3';
import { ImageIcon } from '@lucide/vue';
import { computed } from 'vue';
import TopupActions from '@/components/finance/TopupActions.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { useTableFilters } from '@/composables/useTableFilters';
import { index as balances, show } from '@/routes/pocket-money';
import { formatDate } from '@/lib/date';
import { dateTime, rupiah } from '@/lib/format';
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

const summary = computed(() => {
    const { from, to, total } = props.topups;

    return total ? `Menampilkan ${from}–${to} dari ${total} top up` : '';
});

const pending = computed(() => props.filters.status === 'menunggu');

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

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-14 px-4 py-3 pl-5">No</th>
                            <th scope="col" class="w-16 px-2 py-3">Bukti</th>
                            <th scope="col" class="px-4 py-3">Santri</th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Nominal
                            </th>
                            <th scope="col" class="px-4 py-3">Transfer</th>
                            <th scope="col" class="px-4 py-3">
                                {{ pending ? 'Diajukan' : 'Diperiksa' }}
                            </th>
                            <th scope="col" class="px-4 py-3 pr-5 text-right">
                                <span :class="{ 'sr-only': !pending }">{{
                                    pending ? 'Tindakan' : 'Status'
                                }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(t, i) in topups.data"
                            :key="t.id"
                            class="border-b align-top last:border-b-0"
                        >
                            <td
                                class="px-4 py-3 pl-5 text-muted-foreground tabular-nums"
                            >
                                {{ (topups.from ?? 1) + i }}
                            </td>
                            <td class="px-2 py-3">
                                <a
                                    v-if="t.proofUrl"
                                    :href="t.proofUrl"
                                    target="_blank"
                                    rel="noopener"
                                    class="block size-11 overflow-hidden rounded-lg border bg-muted hover:opacity-90"
                                    :aria-label="`Lihat bukti transfer ${t.senderName}`"
                                >
                                    <img
                                        :src="t.proofUrl"
                                        alt=""
                                        loading="lazy"
                                        class="size-full object-cover"
                                    />
                                </a>
                                <span
                                    v-else
                                    class="flex size-11 items-center justify-center rounded-lg border bg-muted text-muted-foreground"
                                    title="Tanpa bukti"
                                >
                                    <ImageIcon
                                        class="size-4"
                                        aria-label="Tanpa bukti"
                                    />
                                </span>
                            </td>
                            <th scope="row" class="px-4 py-3 text-left">
                                <Link
                                    :href="show(t.studentId)"
                                    class="font-bold hover:text-primary hover:underline"
                                    >{{ t.student }}</Link
                                >
                                <span
                                    class="block text-xs font-normal text-muted-foreground"
                                    >NIS {{ t.nis }}</span
                                >
                                <span
                                    v-if="t.note"
                                    class="mt-1 block max-w-[260px] truncate text-xs font-normal text-muted-foreground"
                                    :title="t.note"
                                    >“{{ t.note }}”</span
                                >
                            </th>
                            <td
                                class="px-4 py-3 text-right font-bold whitespace-nowrap tabular-nums"
                            >
                                {{ rupiah(t.amount) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="block font-semibold">{{
                                    t.senderName
                                }}</span>
                                <span class="text-xs text-muted-foreground">{{
                                    formatDate(t.transferDate)
                                }}</span>
                            </td>
                            <td class="px-4 py-3 text-[13px]">
                                <template v-if="pending">
                                    {{ dateTime(t.submittedAt) }}
                                </template>
                                <template v-else-if="t.reviewedAt">
                                    {{ dateTime(t.reviewedAt) }}
                                    <span
                                        v-if="t.reviewedBy"
                                        class="block text-xs text-muted-foreground"
                                        >oleh {{ t.reviewedBy }}</span
                                    >
                                </template>
                                <span
                                    v-if="t.rejectionReason"
                                    class="mt-1 block max-w-[220px] text-xs text-destructive"
                                    >{{ t.rejectionReason }}</span
                                >
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <TopupActions
                                    v-if="pending"
                                    :topup="t"
                                    compact
                                />
                                <span
                                    v-else
                                    class="float-right rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="
                                        t.status === 'diterima'
                                            ? 'bg-success-soft text-primary'
                                            : 'bg-danger-soft text-destructive'
                                    "
                                    >{{ t.statusLabel }}</span
                                >
                            </td>
                        </tr>
                        <tr v-if="!topups.data.length">
                            <td
                                colspan="7"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                {{ emptyText[filters.status] }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="topups.total"
                class="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-3.5 text-[13px] text-muted-foreground"
            >
                <span>{{ summary }}</span>
                <Pagination :links="topups.links" />
            </div>
        </section>
    </div>
</template>
