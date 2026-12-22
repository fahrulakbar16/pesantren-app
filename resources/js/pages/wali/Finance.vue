<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import TopupForm from '@/components/finance/TopupForm.vue';
import WaliHistoryList from '@/components/finance/WaliHistoryList.vue';
import WaliTopupList from '@/components/finance/WaliTopupList.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { rupiah } from '@/lib/format';
import { financeHistory, topup as topupPage } from '@/routes/wali';
import type { PocketHistory, Topup } from '@/types';

const props = defineProps<{
    children: {
        id: number;
        name: string;
        classroom: string | null;
        balance: number;
    }[];
    topups: Topup[];
    history: PocketHistory[];
    bankAccount: { bank: string; number: string; holder: string } | null;
    totals: { topups: number; history: number };
}>();

const multiple = computed(() => props.children.length > 1);

// HP: tombol membuka halaman form. PC (>=768px): form tampil di modal.
const modalFor = ref<number | null>(null);
const modalOpen = computed({
    get: () => modalFor.value !== null,
    set: (v: boolean) => {
        if (!v) {
            modalFor.value = null;
        }
    },
});

function openTopup(event: MouseEvent, studentId: number) {
    if (window.matchMedia('(min-width: 768px)').matches) {
        event.preventDefault();
        modalFor.value = studentId;
    }
}
</script>

<template>
    <Head title="Keuangan" />

    <PortalHeader
        eyebrow="Keuangan"
        title="Uang saku"
        subtitle="Top up uang saku, lalu santri mengambilnya di kantor pondok."
    />

    <div class="-mt-9 flex flex-col gap-4 px-4 md:px-6">
        <div class="flex min-w-0 flex-col gap-4">
            <p
                v-if="!children.length"
                class="rounded-2xl border bg-card p-6 text-center text-sm text-muted-foreground shadow-sm"
            >
                Belum ada data santri yang terhubung dengan akun Anda.
            </p>

            <!-- Saldo tiap anak -->
            <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <article
                    v-for="c in children"
                    :key="c.id"
                    class="rounded-2xl border bg-card p-4 shadow-sm md:p-5"
                >
                    <p class="truncate text-sm font-bold">{{ c.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ c.classroom ?? 'Santri' }}
                    </p>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Saldo uang saku
                    </p>
                    <div class="flex items-end justify-between gap-3">
                        <p
                            class="text-2xl font-extrabold text-primary tabular-nums"
                        >
                            {{ rupiah(c.balance) }}
                        </p>
                        <Link
                            :href="topupPage({ query: { santri: c.id } })"
                            class="flex h-11 flex-none items-center gap-1.5 rounded-[10px] bg-primary px-4 text-sm font-bold text-primary-foreground hover:bg-primary/90"
                            @click="openTopup($event, c.id)"
                        >
                            <Plus class="size-4" aria-hidden="true" />
                            Top up
                        </Link>
                    </div>
                </article>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-start">
                <!-- Status pengajuan -->
                <section
                    v-if="topups.length"
                    class="rounded-2xl border bg-card p-4 md:p-5"
                >
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <h2 class="text-[15px] font-bold">Pengajuan top up</h2>
                        <Link
                            v-if="totals.topups > 3"
                            :href="financeHistory({ query: { tab: 'topup' } })"
                            class="flex min-h-11 items-center rounded-[10px] px-2 text-[13px] font-semibold text-primary hover:bg-accent"
                            >Lihat semua ({{ totals.topups }})</Link
                        >
                    </div>
                    <WaliTopupList :topups="topups" :multiple="multiple" />
                </section>

                <!-- Riwayat -->
                <section class="rounded-2xl border bg-card p-4 md:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-[15px] font-bold">Riwayat uang saku</h2>
                        <Link
                            v-if="totals.history > 5"
                            :href="
                                financeHistory({ query: { tab: 'transaksi' } })
                            "
                            class="flex min-h-11 items-center rounded-[10px] px-2 text-[13px] font-semibold text-primary hover:bg-accent"
                            >Lihat semua ({{ totals.history }})</Link
                        >
                    </div>
                    <p class="mb-3 text-xs text-muted-foreground">
                        Uang masuk dari top up dan setiap pengambilan oleh
                        santri.
                    </p>
                    <p
                        v-if="!history.length"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        Belum ada transaksi.
                    </p>
                    <WaliHistoryList :history="history" :multiple="multiple" />
                </section>
            </div>
        </div>
    </div>

    <Dialog v-model:open="modalOpen">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Top up uang saku</DialogTitle>
                <DialogDescription class="sr-only"
                    >Form top up uang saku</DialogDescription
                >
            </DialogHeader>
            <TopupForm
                v-if="modalFor !== null"
                :children="children"
                :bank-account="bankAccount"
                :student-id="modalFor"
                @success="modalOpen = false"
            />
        </DialogContent>
    </Dialog>
</template>
