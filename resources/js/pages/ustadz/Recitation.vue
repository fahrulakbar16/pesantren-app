<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Check, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { home } from '@/routes/ustadz';
import { create, store } from '@/routes/ustadz/recitations';
import type { Option } from '@/types';

type Grade = 'lancar' | 'kurang_lancar' | 'ulang';

const props = defineProps<{
    circle: {
        id: number;
        name: string;
        method: string | null;
        schedule: string | null;
        audience: string;
    };
    teacherName: string | null;
    queue: { id: number; name: string; doneToday: boolean }[];
    current: {
        id: number;
        name: string;
        position: number;
        last: { summary: string; grade: string; date: string } | null;
        defaults: { surah: number; from_page: number };
    } | null;
    doneCount: number;
    options: {
        surahs: Option[];
        grades: Option[];
        tajwid: string[];
    };
}>();

const form = useForm({
    student_id: props.current?.id ?? 0,
    surah: String(props.current?.defaults.surah ?? 1),
    from_page: props.current?.defaults.from_page ?? 1,
    to_page: props.current?.defaults.from_page ?? 1,
    grade: 'lancar' as Grade,
    notes: [] as string[],
});

const gradeStyle: Record<string, string> = {
    lancar: 'border-primary bg-primary text-primary-foreground',
    kurang_lancar:
        'border-warning-foreground bg-warning text-warning-foreground',
    ulang: 'border-destructive bg-destructive text-white',
};

const next = computed(() => {
    if (!props.current || props.queue.length < 2) {
        return null;
    }

    const start = props.current.position % props.queue.length;
    const rotated = [
        ...props.queue.slice(start),
        ...props.queue.slice(0, start),
    ].filter((s) => s.id !== props.current?.id);

    return rotated.find((s) => !s.doneToday) ?? rotated[0] ?? null;
});

function toggleNote(note: string) {
    form.notes = form.notes.includes(note)
        ? form.notes.filter((n) => n !== note)
        : [...form.notes, note];
}

function submit() {
    form.transform((data) => ({ ...data, surah: Number(data.surah) })).submit(
        store(props.circle.id),
    );
}
</script>

<template>
    <Head :title="`Setoran ${circle.name}`" />

    <PortalHeader
        :back="home()"
        eyebrow="Setoran Al-Qur'an"
        :title="circle.name"
        :subtitle="`${doneCount} dari ${queue.length} santri sudah setor hari ini`"
    />

    <div
        class="-mt-9 grid gap-4 px-4 md:grid-cols-[minmax(0,1fr)_300px] md:items-start md:px-6"
    >
        <p
            v-if="!current"
            class="rounded-2xl border bg-card p-6 text-center text-sm text-muted-foreground shadow-sm md:col-span-2"
        >
            Belum ada santri aktif yang menjadi peserta halaqah ini.
        </p>

        <form
            v-else
            :key="current.id"
            class="flex flex-col gap-4"
            @submit.prevent="submit"
        >
            <section class="rounded-2xl border bg-card p-4 shadow-sm md:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-muted-foreground">
                            Santri ke-{{ current.position }} dari
                            {{ queue.length }}
                        </p>
                        <h2 class="truncate text-lg font-bold">
                            {{ current.name }}
                        </h2>
                    </div>
                    <Link
                        v-if="next"
                        :href="
                            create.url(circle.id, {
                                query: { santri: next.id },
                            })
                        "
                        class="flex min-h-11 flex-none items-center gap-1 rounded-[10px] px-3 text-sm font-semibold text-primary hover:bg-accent"
                    >
                        Berikutnya
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Link>
                </div>
                <p
                    class="mt-3 rounded-xl bg-background px-3.5 py-2.5 text-[13px]"
                >
                    <template v-if="current.last">
                        Setoran terakhir:
                        <strong>{{ current.last.summary }}</strong>
                        · {{ current.last.grade }} ·
                        {{ formatDate(current.last.date) }}
                    </template>
                    <template v-else>Belum pernah setor.</template>
                </p>
            </section>

            <section
                class="grid gap-4 rounded-2xl border bg-card p-4 md:p-5"
                aria-label="Catatan setoran"
            >
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-[2fr_1fr_1fr]">
                    <label
                        class="col-span-2 grid min-w-0 gap-1 text-xs font-semibold sm:col-span-1"
                    >
                        Surah
                        <NativeSelect v-model="form.surah">
                            <option
                                v-for="s in options.surahs"
                                :key="s.value"
                                :value="String(s.value)"
                            >
                                {{ s.value }}. {{ s.label }}
                            </option>
                        </NativeSelect>
                    </label>
                    <label class="grid min-w-0 gap-1 text-xs font-semibold">
                        Dari hal.
                        <input
                            v-model="form.from_page"
                            type="number"
                            min="1"
                            max="604"
                            inputmode="numeric"
                            required
                            class="h-11 w-full min-w-0 rounded-[10px] border border-input bg-card px-3 text-sm font-normal"
                        />
                    </label>
                    <label class="grid min-w-0 gap-1 text-xs font-semibold">
                        Sampai hal.
                        <input
                            v-model="form.to_page"
                            type="number"
                            min="1"
                            max="604"
                            inputmode="numeric"
                            required
                            class="h-11 w-full min-w-0 rounded-[10px] border border-input bg-card px-3 text-sm font-normal"
                        />
                    </label>
                </div>
                <InputError
                    :message="
                        form.errors.surah ||
                        form.errors.from_page ||
                        form.errors.to_page ||
                        form.errors.student_id
                    "
                />

                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-xs font-semibold">Bacaan</legend>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="g in options.grades"
                            :key="g.value"
                            type="button"
                            :aria-pressed="form.grade === g.value"
                            class="min-h-12 rounded-xl border text-sm font-bold transition"
                            :class="
                                form.grade === g.value
                                    ? gradeStyle[g.value]
                                    : 'bg-card hover:bg-accent'
                            "
                            @click="form.grade = g.value as Grade"
                        >
                            {{ g.label }}
                        </button>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-xs font-semibold">
                        Catatan tajwid
                        <span class="font-normal text-muted-foreground"
                            >(opsional)</span
                        >
                    </legend>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="note in options.tajwid"
                            :key="note"
                            type="button"
                            :aria-pressed="form.notes.includes(note)"
                            class="flex min-h-11 items-center gap-1.5 rounded-full border px-4 text-sm font-semibold transition"
                            :class="
                                form.notes.includes(note)
                                    ? 'border-primary bg-sidebar-accent text-primary'
                                    : 'bg-card hover:bg-accent'
                            "
                            @click="toggleNote(note)"
                        >
                            <Check
                                v-if="form.notes.includes(note)"
                                class="size-4"
                                aria-hidden="true"
                            />
                            {{ note }}
                        </button>
                    </div>
                </fieldset>

                <Button
                    type="submit"
                    class="h-12 rounded-xl text-[15px] font-bold"
                    :disabled="form.processing"
                >
                    Simpan setoran
                </Button>
            </section>
        </form>

        <aside
            v-if="queue.length"
            class="rounded-2xl border bg-card p-4 md:sticky md:top-6"
            aria-label="Antrean santri"
        >
            <h2 class="mb-2 text-[15px] font-bold">Antrean hari ini</h2>
            <ul class="grid gap-1">
                <li v-for="(s, i) in queue" :key="s.id">
                    <Link
                        :href="
                            create.url(circle.id, { query: { santri: s.id } })
                        "
                        :aria-current="
                            s.id === current?.id ? 'true' : undefined
                        "
                        class="flex min-h-11 items-center gap-3 rounded-[10px] px-2.5 text-sm"
                        :class="
                            s.id === current?.id
                                ? 'bg-sidebar-accent font-bold text-primary'
                                : 'hover:bg-accent'
                        "
                    >
                        <span
                            class="w-5 text-xs text-muted-foreground tabular-nums"
                            >{{ i + 1 }}</span
                        >
                        <span class="min-w-0 flex-1 truncate">{{
                            s.name
                        }}</span>
                        <span
                            v-if="s.doneToday"
                            class="flex items-center gap-1 text-xs font-semibold text-primary"
                        >
                            <Check class="size-3.5" aria-hidden="true" />
                            Sudah
                        </span>
                    </Link>
                </li>
            </ul>
        </aside>
    </div>
</template>
