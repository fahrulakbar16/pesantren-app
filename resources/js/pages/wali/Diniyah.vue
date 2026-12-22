<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { GraduationCap } from '@lucide/vue';
import ChildCard from '@/components/ChildCard.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { formatDate } from '@/lib/date';
import { diniyah as diniyahRoute } from '@/routes/wali';
import { gradeBadge } from '@/types';
import type { ChildSummary } from '@/types';

defineProps<{
    children: { id: number; name: string }[];
    student: ChildSummary | null;
    diniyah: {
        classroom: string | null;
        level: string | null;
        homeroomTeacher: string | null;
    } | null;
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
    <Head title="Diniyah" />

    <PortalHeader
        eyebrow="Madrasah diniyah"
        :title="student?.name ?? 'Diniyah'"
        subtitle="Kelas, kehadiran ngaji, dan setoran Al-Qur'an."
    />

    <div class="-mt-9 flex flex-col gap-4 px-4 md:px-6">
        <p
            v-if="!student"
            class="rounded-2xl border bg-card p-6 text-center text-sm text-muted-foreground shadow-sm"
        >
            Belum ada data santri yang terhubung dengan akun Anda.
        </p>

        <template v-else>
            <nav
                v-if="children.length > 1"
                aria-label="Pilih anak"
                class="flex gap-2 overflow-x-auto rounded-2xl border bg-card p-2 shadow-sm"
            >
                <Link
                    v-for="c in children"
                    :key="c.id"
                    :href="diniyahRoute({ query: { santri: c.id } })"
                    :aria-current="c.id === student.id ? 'page' : undefined"
                    class="flex min-h-11 flex-none items-center rounded-xl px-4 text-sm font-semibold"
                    :class="
                        c.id === student.id
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-accent'
                    "
                    >{{ c.name }}</Link
                >
            </nav>

            <section
                class="flex items-center gap-3.5 rounded-2xl border bg-card p-4 shadow-sm md:p-5"
            >
                <span
                    class="flex size-12 flex-none items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                >
                    <GraduationCap class="size-6" aria-hidden="true" />
                </span>
                <dl
                    class="grid flex-1 grid-cols-2 gap-3 text-sm sm:grid-cols-3"
                >
                    <div>
                        <dt class="text-xs text-muted-foreground">Kelas</dt>
                        <dd class="font-bold">
                            {{ diniyah?.classroom ?? 'Belum ada kelas' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Tingkatan</dt>
                        <dd class="font-semibold">
                            {{ diniyah?.level ?? '–' }}
                        </dd>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <dt class="text-xs text-muted-foreground">
                            Wali kelas
                        </dt>
                        <dd class="font-semibold">
                            {{ diniyah?.homeroomTeacher ?? '–' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl border bg-card p-4 md:p-5">
                <ChildCard :child="student" />
            </section>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:items-start">
                <section class="rounded-2xl border bg-card p-4 md:p-5">
                    <h2 class="mb-3 text-[15px] font-bold">
                        Kehadiran pengajian
                    </h2>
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
                                <p class="truncate font-semibold">
                                    {{ a.circle }}
                                </p>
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

                <section class="rounded-2xl border bg-card p-4 md:p-5">
                    <h2 class="mb-3 text-[15px] font-bold">
                        Setoran Al-Qur'an
                    </h2>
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
                                        · Perlu perbaikan:
                                        {{ r.notes.join(', ') }}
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
            </div>
        </template>
    </div>
</template>
