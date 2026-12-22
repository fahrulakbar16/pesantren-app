<script setup lang="ts">
import { useInitials } from '@/composables/useInitials';
import { formatDate } from '@/lib/date';
import { gradeBadge } from '@/types';
import type { ChildSummary } from '@/types';

defineProps<{ child: ChildSummary }>();

const { getInitials } = useInitials();
</script>

<template>
    <!-- Container query: di kartu lebar (PC), identitas & ngaji berdampingan. -->
    <div class="@container">
        <div class="grid gap-4 @xl:grid-cols-2 @xl:gap-6">
            <div class="flex flex-col gap-4">
                <div class="flex items-center gap-3.5">
                    <img
                        v-if="child.photo_url"
                        :src="child.photo_url"
                        alt=""
                        class="size-14 flex-none rounded-2xl object-cover"
                    />
                    <span
                        v-else
                        class="flex size-14 flex-none items-center justify-center rounded-2xl bg-sidebar-accent text-lg font-bold text-primary"
                        aria-hidden="true"
                        >{{ getInitials(child.name) }}</span
                    >
                    <div class="min-w-0">
                        <h2 class="truncate text-[17px] font-bold">
                            {{ child.name }}
                        </h2>
                        <p class="text-[13px] text-muted-foreground">
                            <template v-if="child.nis"
                                >NIS {{ child.nis }} · </template
                            >{{ child.status }}
                        </p>
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-xl bg-background px-3.5 py-2.5">
                        <dt class="text-xs text-muted-foreground">
                            Kelas diniyah
                        </dt>
                        <dd class="font-semibold">
                            {{ child.classroom ?? '–' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-background px-3.5 py-2.5">
                        <dt class="text-xs text-muted-foreground">Kamar</dt>
                        <dd class="font-semibold">{{ child.room ?? '–' }}</dd>
                    </div>
                </dl>
            </div>

            <section aria-label="Ngaji">
                <h3 class="mb-2 text-[15px] font-bold">Ngaji</h3>
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-xl border p-3.5">
                        <p class="text-xs text-muted-foreground">
                            Kehadiran bulan ini
                        </p>
                        <p class="text-2xl font-extrabold text-primary">
                            {{
                                child.attendance.percent === null
                                    ? '–'
                                    : `${child.attendance.percent}%`
                            }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ child.attendance.excused }} izin ·
                            {{ child.attendance.absent }} alpa
                        </p>
                    </div>
                    <div class="rounded-xl border p-3.5">
                        <p class="text-xs text-muted-foreground">
                            Setoran terakhir
                        </p>
                        <template v-if="child.lastRecitation">
                            <p class="font-bold">
                                {{ child.lastRecitation.summary }}
                            </p>
                            <p class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                    :class="
                                        gradeBadge[child.lastRecitation.grade]
                                    "
                                    >{{ child.lastRecitation.gradeLabel }}</span
                                >
                                <span class="text-xs text-muted-foreground">{{
                                    formatDate(child.lastRecitation.date)
                                }}</span>
                            </p>
                        </template>
                        <p v-else class="font-semibold text-muted-foreground">
                            Belum ada
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
