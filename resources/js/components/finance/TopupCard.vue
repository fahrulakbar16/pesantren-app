<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ImageIcon } from '@lucide/vue';
import TopupActions from '@/components/finance/TopupActions.vue';
import { formatDate } from '@/lib/date';
import { dateTime, rupiah } from '@/lib/format';
import { show } from '@/routes/pocket-money';
import { topupBadge } from '@/types';
import type { Topup } from '@/types';

/**
 * Satu pengajuan top up. Bila `reviewable`, admin bisa menerima/menolak.
 */
defineProps<{
    topup: Topup;
    reviewable?: boolean;
    showStudent?: boolean;
}>();
</script>

<template>
    <article
        class="flex flex-col gap-4 rounded-2xl border bg-card p-4 sm:flex-row sm:items-start md:p-5"
    >
        <a
            v-if="topup.proofUrl"
            :href="topup.proofUrl"
            target="_blank"
            rel="noopener"
            class="block size-24 flex-none overflow-hidden rounded-xl border bg-muted hover:opacity-90"
            :aria-label="`Lihat bukti transfer ${topup.senderName}`"
        >
            <img
                :src="topup.proofUrl"
                alt=""
                class="size-full object-cover"
                loading="lazy"
            />
        </a>
        <span
            v-else
            class="flex size-24 flex-none items-center justify-center rounded-xl border bg-muted text-muted-foreground"
        >
            <ImageIcon class="size-6" aria-hidden="true" />
        </span>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xl font-extrabold">
                        {{ rupiah(topup.amount) }}
                    </p>
                    <p v-if="showStudent" class="text-sm">
                        untuk
                        <Link
                            :href="show(topup.studentId)"
                            class="font-bold text-primary hover:underline"
                            >{{ topup.student }}</Link
                        >
                        <span class="text-muted-foreground">
                            · NIS {{ topup.nis }}</span
                        >
                    </p>
                </div>
                <span
                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                    :class="topupBadge[topup.status]"
                    >{{ topup.statusLabel }}</span
                >
            </div>
            <dl class="mt-2 grid gap-x-6 gap-y-1 text-[13px] sm:grid-cols-2">
                <div class="flex gap-1.5">
                    <dt class="text-muted-foreground">Pengirim:</dt>
                    <dd class="font-semibold">{{ topup.senderName }}</dd>
                </div>
                <div class="flex gap-1.5">
                    <dt class="text-muted-foreground">Tgl transfer:</dt>
                    <dd class="font-semibold">
                        {{ formatDate(topup.transferDate) }}
                    </dd>
                </div>
                <div class="flex gap-1.5">
                    <dt class="text-muted-foreground">Diajukan:</dt>
                    <dd>
                        {{ dateTime(topup.submittedAt) }}
                        <template v-if="topup.submittedBy">
                            oleh {{ topup.submittedBy }}</template
                        >
                    </dd>
                </div>
                <div v-if="topup.reviewedAt" class="flex gap-1.5">
                    <dt class="text-muted-foreground">Diperiksa:</dt>
                    <dd>
                        {{ dateTime(topup.reviewedAt) }}
                        <template v-if="topup.reviewedBy">
                            oleh {{ topup.reviewedBy }}</template
                        >
                    </dd>
                </div>
            </dl>
            <p
                v-if="topup.note"
                class="mt-2 rounded-lg bg-background px-3 py-2 text-[13px]"
            >
                “{{ topup.note }}”
            </p>
            <p
                v-if="topup.rejectionReason"
                class="mt-2 rounded-lg bg-danger-soft px-3 py-2 text-[13px] text-destructive"
            >
                Alasan ditolak: {{ topup.rejectionReason }}
            </p>

            <TopupActions
                v-if="reviewable && topup.status === 'menunggu'"
                :topup="topup"
                class="mt-3"
            />
        </div>
    </article>
</template>
