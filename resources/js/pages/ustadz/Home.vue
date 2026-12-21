<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, BookOpenCheck, ChevronRight, Info } from '@lucide/vue';
import { computed } from 'vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { formatDate, longDate } from '@/lib/date';
import { edit as attendance } from '@/routes/ustadz/attendance';
import { create as recitation } from '@/routes/ustadz/recitations';

type Circle = {
    id: number;
    name: string;
    type: 'kitab' | 'quran';
    method: string | null;
    schedule: string | null;
    audience: string;
    participants: number;
    done: boolean | number;
};

const props = defineProps<{
    teacherName: string;
    linked: boolean;
    today: string;
    circles: Circle[];
}>();

const kitab = computed(() => props.circles.filter((c) => c.type === 'kitab'));
const quran = computed(() => props.circles.filter((c) => c.type === 'quran'));

const pending = computed(
    () =>
        kitab.value.filter((c) => !c.done).length +
        quran.value.filter((c) => Number(c.done) < c.participants).length,
);

const greeting = computed(() => {
    const h = new Date().getHours();

    if (h < 11) {
        return 'Selamat pagi';
    }

    if (h < 15) {
        return 'Selamat siang';
    }

    return h < 18 ? 'Selamat sore' : 'Selamat malam';
});
</script>

<template>
    <Head title="Beranda ustadz" />

    <PortalHeader
        :eyebrow="`${greeting},`"
        :title="teacherName"
        :subtitle="formatDate(today, longDate)"
    />

    <div class="-mt-9 flex flex-col gap-4 px-4 md:px-0">
        <section
            class="rounded-2xl border bg-card p-4 shadow-sm md:mx-6 md:p-5"
            aria-live="polite"
        >
            <p class="text-sm text-muted-foreground">Hari ini</p>
            <p class="text-lg font-bold">
                {{
                    !linked
                        ? 'Akun belum terhubung'
                        : circles.length === 0
                          ? 'Belum ada pengajian'
                          : pending === 0
                            ? 'Semua pengajian sudah dicatat'
                            : `${pending} pengajian belum dicatat`
                }}
            </p>
        </section>

        <div
            v-if="!linked || circles.length === 0"
            class="flex gap-3 rounded-2xl border bg-card p-4 text-sm"
        >
            <Info
                class="mt-0.5 size-5 flex-none text-primary"
                aria-hidden="true"
            />
            <p>
                {{
                    !linked
                        ? 'Akun Anda belum terhubung dengan data ustadz. Hubungi admin pondok.'
                        : 'Anda belum ditugaskan sebagai pengampu pengajian. Admin dapat mengaturnya di menu Pengajian.'
                }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <section v-if="kitab.length" class="flex flex-col gap-2.5">
                <h2 class="px-1 text-[15px] font-bold">Absen ngaji kitab</h2>
                <Link
                    v-for="c in kitab"
                    :key="c.id"
                    :href="attendance(c.id)"
                    class="flex min-h-[72px] items-center gap-3.5 rounded-2xl border bg-card p-4 transition hover:border-primary"
                >
                    <span
                        class="flex size-11 flex-none items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                    >
                        <BookOpen class="size-5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold">{{
                            c.name
                        }}</span>
                        <span
                            class="block truncate text-[13px] text-muted-foreground"
                            >{{
                                [c.audience, c.schedule]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                            · {{ c.participants }} santri</span
                        >
                    </span>
                    <span
                        class="flex-none rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="
                            c.done
                                ? 'bg-success-soft text-primary'
                                : 'bg-warning text-warning-foreground'
                        "
                        >{{ c.done ? 'Sudah' : 'Belum' }}</span
                    >
                    <ChevronRight
                        class="size-4 flex-none text-muted-foreground"
                        aria-hidden="true"
                    />
                </Link>
            </section>

            <section v-if="quran.length" class="flex flex-col gap-2.5">
                <h2 class="px-1 text-[15px] font-bold">Setoran Al-Qur'an</h2>
                <Link
                    v-for="c in quran"
                    :key="c.id"
                    :href="recitation(c.id)"
                    class="flex min-h-[72px] items-center gap-3.5 rounded-2xl border bg-card p-4 transition hover:border-primary"
                >
                    <span
                        class="flex size-11 flex-none items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                    >
                        <BookOpenCheck class="size-5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold">{{
                            c.name
                        }}</span>
                        <span
                            class="block truncate text-[13px] text-muted-foreground"
                            >{{
                                [c.audience, c.schedule]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}</span
                        >
                    </span>
                    <span
                        class="flex-none text-sm font-bold tabular-nums"
                        :class="
                            Number(c.done) >= c.participants
                                ? 'text-primary'
                                : 'text-foreground'
                        "
                        >{{ Number(c.done) }}/{{ c.participants }}</span
                    >
                    <ChevronRight
                        class="size-4 flex-none text-muted-foreground"
                        aria-hidden="true"
                    />
                </Link>
            </section>
        </div>
    </div>
</template>
