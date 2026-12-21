<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ChildCard from '@/components/ChildCard.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { formatDate } from '@/lib/date';
import { home } from '@/routes/wali';
import { gradeBadge } from '@/types';
import type { ChildSummary } from '@/types';

defineProps<{
    student: ChildSummary;
    attendance: {
        id: number;
        date: string;
        circle: string;
        status: 'H' | 'I' | 'A';
        statusLabel: string;
    }[];
    recitations: {
        id: number;
        date: string;
        summary: string;
        grade: string;
        gradeLabel: string;
        notes: string[];
    }[];
}>();

const statusBadge: Record<string, string> = {
    H: 'bg-success-soft text-primary',
    I: 'bg-warning text-warning-foreground',
    A: 'bg-danger-soft text-destructive',
};
</script>

<template>
    <Head :title="student.name" />

    <PortalHeader
        :back="home()"
        eyebrow="Riwayat ngaji"
        :title="student.name"
    />

    <div class="-mt-9 flex flex-col gap-4 px-4 md:px-6">
        <section class="rounded-2xl border bg-card p-4 shadow-sm md:p-5">
            <ChildCard :child="student" />
        </section>

        <div class="grid gap-4 md:grid-cols-2 md:items-start">
            <section class="rounded-2xl border bg-card p-4 md:p-5">
                <h2 class="mb-3 text-[15px] font-bold">Setoran Al-Qur'an</h2>
                <p
                    v-if="!recitations.length"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada catatan setoran.
                </p>
                <ul class="divide-y">
                    <li
                        v-for="r in recitations"
                        :key="r.id"
                        class="flex items-start justify-between gap-3 py-2.5"
                    >
                        <div class="min-w-0">
                            <p class="font-semibold">{{ r.summary }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatDate(r.date) }}
                                <template v-if="r.notes.length">
                                    · Perlu perbaikan: {{ r.notes.join(', ') }}
                                </template>
                            </p>
                        </div>
                        <span
                            class="flex-none rounded-full px-2 py-0.5 text-xs font-semibold"
                            :class="gradeBadge[r.grade]"
                            >{{ r.gradeLabel }}</span
                        >
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl border bg-card p-4 md:p-5">
                <h2 class="mb-3 text-[15px] font-bold">Kehadiran pengajian</h2>
                <p
                    v-if="!attendance.length"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada catatan kehadiran.
                </p>
                <ul class="divide-y">
                    <li
                        v-for="a in attendance"
                        :key="a.id"
                        class="flex items-center justify-between gap-3 py-2.5"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ a.circle }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatDate(a.date) }}
                            </p>
                        </div>
                        <span
                            class="flex-none rounded-full px-2 py-0.5 text-xs font-semibold"
                            :class="statusBadge[a.status]"
                            >{{ a.statusLabel }}</span
                        >
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
