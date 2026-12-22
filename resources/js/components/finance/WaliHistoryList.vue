<script setup lang="ts">
import { ArrowDownLeft, ArrowUpRight } from '@lucide/vue';
import { dateTime, rupiah } from '@/lib/format';
import type { PocketHistory } from '@/types';

defineProps<{ history: PocketHistory[]; multiple?: boolean }>();
</script>

<template>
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
                    :is="h.type === 'masuk' ? ArrowDownLeft : ArrowUpRight"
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
                        h.type === 'masuk' ? 'text-primary' : 'text-destructive'
                    "
                >
                    {{ h.type === 'masuk' ? '+' : '−' }}{{ rupiah(h.amount) }}
                </p>
                <p class="text-[11px] text-muted-foreground tabular-nums">
                    Saldo {{ rupiah(h.balanceAfter) }}
                </p>
            </div>
        </li>
    </ul>
</template>
