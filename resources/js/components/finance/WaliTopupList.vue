<script setup lang="ts">
import { formatDate } from '@/lib/date';
import { rupiah } from '@/lib/format';
import { topupBadge } from '@/types';
import type { Topup } from '@/types';

defineProps<{ topups: Topup[]; multiple?: boolean }>();
</script>

<template>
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
</template>
