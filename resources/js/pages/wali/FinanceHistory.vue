<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import WaliHistoryList from '@/components/finance/WaliHistoryList.vue';
import WaliTopupList from '@/components/finance/WaliTopupList.vue';
import Pagination from '@/components/Pagination.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { finance, financeHistory } from '@/routes/wali';
import type { Paginated, PocketHistory, Topup } from '@/types';

const props = defineProps<{
    tab: 'transaksi' | 'topup';
    items: Paginated<PocketHistory | Topup>;
    children: { id: number; name: string }[];
    santri: number | null;
}>();

const multiple = computed(() => props.children.length > 1);

const tabs = [
    { value: 'transaksi', label: 'Transaksi' },
    { value: 'topup', label: 'Pengajuan top up' },
] as const;

const link = (tab: string, santri: number | null) =>
    financeHistory({
        query: { tab, ...(santri ? { santri } : {}) },
    });

const summary = computed(() => {
    const { from, to, total } = props.items;
    const noun = props.tab === 'topup' ? 'pengajuan' : 'transaksi';

    return total ? `${from}–${to} dari ${total} ${noun}` : '';
});
</script>

<template>
    <Head title="Riwayat uang saku" />

    <PortalHeader
        :back="finance()"
        eyebrow="Keuangan"
        title="Riwayat uang saku"
    />

    <div class="-mt-9 flex flex-col gap-3 px-4 md:px-6">
        <nav
            aria-label="Jenis riwayat"
            class="grid grid-cols-2 gap-1 rounded-2xl border bg-card p-1.5 shadow-sm"
        >
            <Link
                v-for="t in tabs"
                :key="t.value"
                :href="link(t.value, santri)"
                :aria-current="tab === t.value ? 'page' : undefined"
                preserve-scroll
                class="flex min-h-11 items-center justify-center rounded-xl text-sm font-semibold"
                :class="
                    tab === t.value
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-accent'
                "
                >{{ t.label }}</Link
            >
        </nav>

        <nav
            v-if="multiple"
            aria-label="Pilih anak"
            class="flex gap-2 overflow-x-auto"
        >
            <Link
                :href="link(tab, null)"
                :aria-current="!santri ? 'page' : undefined"
                class="flex min-h-10 flex-none items-center rounded-full border px-4 text-sm font-semibold"
                :class="
                    !santri
                        ? 'border-primary bg-sidebar-accent text-primary'
                        : 'bg-card hover:bg-accent'
                "
                >Semua anak</Link
            >
            <Link
                v-for="c in children"
                :key="c.id"
                :href="link(tab, c.id)"
                :aria-current="santri === c.id ? 'page' : undefined"
                class="flex min-h-10 flex-none items-center rounded-full border px-4 text-sm font-semibold"
                :class="
                    santri === c.id
                        ? 'border-primary bg-sidebar-accent text-primary'
                        : 'bg-card hover:bg-accent'
                "
                >{{ c.name }}</Link
            >
        </nav>

        <section class="rounded-2xl border bg-card p-4 md:p-5">
            <p
                v-if="!items.data.length"
                class="py-10 text-center text-sm text-muted-foreground"
            >
                {{
                    tab === 'topup'
                        ? 'Belum ada pengajuan top up.'
                        : 'Belum ada transaksi.'
                }}
            </p>
            <WaliTopupList
                v-else-if="tab === 'topup'"
                :topups="items.data as Topup[]"
                :multiple="multiple && !santri"
            />
            <WaliHistoryList
                v-else
                :history="items.data as PocketHistory[]"
                :multiple="multiple && !santri"
            />

            <div
                v-if="items.total"
                class="mt-2 flex flex-col items-center gap-2 border-t pt-3 text-[13px] text-muted-foreground sm:flex-row sm:justify-between"
            >
                <span>{{ summary }}</span>
                <Pagination v-if="items.last_page > 1" :links="items.links" />
            </div>
        </section>
    </div>
</template>
