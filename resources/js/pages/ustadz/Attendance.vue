<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { Button } from '@/components/ui/button';
import { formatDate, longDate } from '@/lib/date';
import { home } from '@/routes/ustadz';
import { edit, update } from '@/routes/ustadz/attendance';

type Status = 'H' | 'I' | 'A';

const props = defineProps<{
    circle: {
        id: number;
        name: string;
        method: string | null;
        schedule: string | null;
        audience: string;
    };
    teacherName: string | null;
    date: string;
    recorded: boolean;
    fromPage: number | null;
    toPage: number | null;
    students: { id: number; name: string; status: Status }[];
}>();

const form = useForm({
    date: props.date,
    from_page: props.fromPage ?? '',
    to_page: props.toPage ?? '',
    statuses: Object.fromEntries(
        props.students.map((s) => [s.id, s.status]),
    ) as Record<number, Status>,
});

const choices: { value: Status; label: string; active: string }[] = [
    {
        value: 'H',
        label: 'Hadir',
        active: 'border-primary bg-primary text-primary-foreground',
    },
    {
        value: 'I',
        label: 'Izin',
        active: 'border-warning-foreground bg-warning text-warning-foreground',
    },
    {
        value: 'A',
        label: 'Alpa',
        active: 'border-destructive bg-destructive text-white',
    },
];

const counts = computed(() => {
    const values = Object.values(form.statuses);

    return {
        H: values.filter((v) => v === 'H').length,
        I: values.filter((v) => v === 'I').length,
        A: values.filter((v) => v === 'A').length,
    };
});

const today = new Date().toLocaleDateString('sv-SE');

function changeDate(event: Event) {
    const value = (event.target as HTMLInputElement).value;

    if (value) {
        router.get(edit.url(props.circle.id, { query: { tanggal: value } }));
    }
}

function setAll(status: Status) {
    props.students.forEach((s) => (form.statuses[s.id] = status));
}

function submit() {
    form.submit(update(props.circle.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Absen ${circle.name}`" />

    <PortalHeader
        :back="home()"
        eyebrow="Absen ngaji"
        :title="circle.name"
        :subtitle="formatDate(date, longDate)"
    />

    <form
        class="-mt-9 flex flex-col gap-4 px-4 md:px-0"
        @submit.prevent="submit"
    >
        <section
            class="grid min-w-0 gap-4 rounded-2xl border bg-card p-4 shadow-sm md:mx-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-end md:p-5"
        >
            <div>
                <p class="font-bold">
                    {{
                        [circle.method, circle.audience]
                            .filter(Boolean)
                            .join(' · ')
                    }}
                </p>
                <p class="text-[13px] text-muted-foreground">
                    {{ circle.schedule ?? 'Jadwal belum diatur' }}
                    <template v-if="teacherName"> · {{ teacherName }}</template>
                </p>
                <p
                    v-if="recorded"
                    class="mt-2 inline-flex rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-primary"
                >
                    Sudah tercatat — perubahan akan memperbarui absen
                </p>
            </div>
            <div
                class="grid min-w-0 grid-cols-2 gap-2 sm:grid-cols-3 md:w-[420px]"
            >
                <label
                    class="col-span-2 grid min-w-0 gap-1 text-xs font-semibold sm:col-span-1"
                >
                    Tanggal
                    <input
                        type="date"
                        :value="date"
                        :max="today"
                        class="h-11 w-full min-w-0 rounded-[10px] border border-input bg-card px-3 text-sm font-normal"
                        @change="changeDate"
                    />
                </label>
                <label class="grid min-w-0 gap-1 text-xs font-semibold">
                    Dari hal.
                    <input
                        v-model="form.from_page"
                        type="number"
                        min="1"
                        inputmode="numeric"
                        class="h-11 w-full min-w-0 rounded-[10px] border border-input bg-card px-3 text-sm font-normal"
                    />
                </label>
                <label class="grid min-w-0 gap-1 text-xs font-semibold">
                    Sampai hal.
                    <input
                        v-model="form.to_page"
                        type="number"
                        min="1"
                        inputmode="numeric"
                        class="h-11 w-full min-w-0 rounded-[10px] border border-input bg-card px-3 text-sm font-normal"
                    />
                </label>
            </div>
            <InputError
                :message="
                    form.errors.from_page ||
                    form.errors.to_page ||
                    form.errors.date
                "
                class="md:col-span-2"
            />
        </section>

        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
            <h2 class="text-[15px] font-bold">
                Santri ({{ students.length }})
            </h2>
            <button
                type="button"
                class="min-h-11 rounded-[10px] px-3 text-sm font-semibold text-primary hover:bg-accent"
                @click="setAll('H')"
            >
                Tandai semua hadir
            </button>
        </div>

        <p
            v-if="!students.length"
            class="rounded-2xl border bg-card p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada santri aktif yang menjadi peserta pengajian ini.
        </p>

        <ul class="grid grid-cols-1 gap-2 md:grid-cols-2">
            <li
                v-for="(s, i) in students"
                :key="s.id"
                class="flex items-center gap-3 rounded-2xl border bg-card px-4 py-3"
            >
                <span class="w-6 text-sm text-muted-foreground tabular-nums">{{
                    i + 1
                }}</span>
                <span
                    :id="`santri-${s.id}`"
                    class="min-w-0 flex-1 truncate font-semibold"
                    >{{ s.name }}</span
                >
                <div
                    role="radiogroup"
                    :aria-labelledby="`santri-${s.id}`"
                    class="flex flex-none gap-1.5"
                >
                    <button
                        v-for="c in choices"
                        :key="c.value"
                        type="button"
                        role="radio"
                        :aria-checked="form.statuses[s.id] === c.value"
                        :aria-label="c.label"
                        :title="c.label"
                        class="flex size-11 items-center justify-center rounded-[10px] border text-sm font-bold transition"
                        :class="
                            form.statuses[s.id] === c.value
                                ? c.active
                                : 'bg-card text-muted-foreground hover:bg-accent'
                        "
                        @click="form.statuses[s.id] = c.value"
                    >
                        {{ c.value }}
                    </button>
                </div>
            </li>
        </ul>

        <div
            class="sticky bottom-[84px] z-10 flex items-center justify-between gap-3 rounded-2xl border bg-card p-3 pl-4 shadow-md md:bottom-4"
        >
            <p class="text-sm" aria-live="polite">
                <span class="font-bold text-primary">{{ counts.H }} hadir</span>
                · {{ counts.I }} izin · {{ counts.A }} alpa
            </p>
            <Button
                type="submit"
                class="h-11 rounded-[10px] px-6 font-bold"
                :disabled="form.processing || !students.length"
            >
                Simpan absen
            </Button>
        </div>
    </form>
</template>
