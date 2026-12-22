<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowUpRight, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import TopupForm from '@/components/finance/TopupForm.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatDate } from '@/lib/date';
import { dateTime, rupiah } from '@/lib/format';
import { topup as topupPage } from '@/routes/wali';
import { topupBadge } from '@/types';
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
                    <h2 class="mb-3 text-[15px] font-bold">Pengajuan top up</h2>
                    <ul class="divide-y">
                        <li
                            v-for="t in topups"
                            :key="t.id"
                            class="flex items-start justify-between gap-3 py-3"
                        >
                            <div class="min-w-0">
                                <p class="font-bold tabular-nums">
                                    {{ rupiah(t.amount) }}
                                    <span
                                        v-if="multiple"
                                        class="font-normal text-muted-foreground"
                                        >· {{ t.student }}</span
                                    >
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Transfer
                                    {{ formatDate(t.transferDate) }} a.n.
                                    {{ t.senderName }}
                                </p>
                                <p
                                    v-if="t.rejectionReason"
                                    class="mt-1 text-xs text-destructive"
                                >
                                    Ditolak: {{ t.rejectionReason }}
                                </p>
                            </div>
                            <span
                                class="flex-none rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="topupBadge[t.status]"
                                >{{ t.statusLabel }}</span
                            >
                        </li>
                    </ul>
                </section>

                <!-- Riwayat -->
                <section class="rounded-2xl border bg-card p-4 md:p-5">
                    <h2 class="mb-1 text-[15px] font-bold">
                        Riwayat uang saku
                    </h2>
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
                    <ul class="divide-y">
                        <li
                            v-for="h in history"
                            :key="h.id"
                            class="flex items-center gap-3 py-3"
                        >
                            <span
                                class="flex size-10 flex-none items-center justify-center rounded-xl"
                                :class="
                                    h.type === 'masuk'
                                        ? 'bg-success-soft text-primary'
                                        : 'bg-danger-soft text-destructive'
                                "
                            >
                                <component
                                    :is="
                                        h.type === 'masuk'
                                            ? ArrowDownLeft
                                            : ArrowUpRight
                                    "
                                    class="size-5"
                                    aria-hidden="true"
                                />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">
                                    {{ h.description ?? h.typeLabel }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ dateTime(h.at) }}
                                    <template v-if="multiple && h.student">
                                        · {{ h.student }}</template
                                    >
                                </p>
                            </div>
                            <div class="flex-none text-right">
                                <p
                                    class="text-sm font-bold tabular-nums"
                                    :class="
                                        h.type === 'masuk'
                                            ? 'text-primary'
                                            : 'text-destructive'
                                    "
                                >
                                    {{ h.type === 'masuk' ? '+' : '−'
                                    }}{{ rupiah(h.amount) }}
                                </p>
                                <p
                                    class="text-[11px] text-muted-foreground tabular-nums"
                                >
                                    Saldo {{ rupiah(h.balanceAfter) }}
                                </p>
                            </div>
                        </li>
                    </ul>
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
