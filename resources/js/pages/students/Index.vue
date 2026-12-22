<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive, ref, watch } from 'vue';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/students';
import type { Option, Paginated } from '@/types';

type StudentRow = {
    id: number;
    nis: string;
    name: string;
    photo_url: string | null;
    gender: 'L' | 'P';
    classroom: string | null;
    room: string | null;
    guardian: { name: string; phone: string | null } | null;
    status: string;
    statusLabel: string;
};

type Filters = {
    q: string;
    gender: '' | 'L' | 'P';
    level: string;
    classroom: string;
    room: string;
    status: string;
};

const props = defineProps<{
    students: Paginated<StudentRow>;
    filters: Filters;
    counts: { all: number; L: number; P: number };
    options: {
        levels: Option[];
        statuses: Option[];
        classrooms: { id: number; name: string; level: string }[];
        rooms: { id: number; name: string; gender: 'L' | 'P' }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Data Santri', href: index() }],
    },
});

const form = reactive<Filters>({ ...props.filters });

const fmt = new Intl.NumberFormat('id-ID');

const tabs = computed(() => [
    { value: '', label: `Semua · ${fmt.format(props.counts.all)}` },
    { value: 'L', label: `Putra · ${fmt.format(props.counts.L)}` },
    { value: 'P', label: `Putri · ${fmt.format(props.counts.P)}` },
]);

const classroomOptions = computed(() =>
    props.options.classrooms.filter(
        (c) => !form.level || c.level === form.level,
    ),
);

const roomOptions = computed(() =>
    props.options.rooms.filter((r) => !form.gender || r.gender === form.gender),
);

function apply() {
    const query = Object.fromEntries(
        Object.entries(form).filter(([, v]) => v !== ''),
    );

    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const applyDebounced = useDebounceFn(apply, 350);

watch(
    () => form.q,
    () => applyDebounced(),
);

watch(
    () => [form.gender, form.level, form.classroom, form.room, form.status],
    () => {
        if (
            form.classroom &&
            !classroomOptions.value.some((c) => String(c.id) === form.classroom)
        ) {
            form.classroom = '';
        }

        if (
            form.room &&
            !roomOptions.value.some((r) => String(r.id) === form.room)
        ) {
            form.room = '';
        }

        apply();
    },
);

const deleting = ref<StudentRow | null>(null);
const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (v) => {
        if (!v) {
            deleting.value = null;
        }
    },
});

const initials = (name: string) =>
    name
        .split(/\s+/)
        .filter((w) => /^[A-Za-z]/.test(w))
        .slice(0, 2)
        .map((w) => w[0]!.toUpperCase())
        .join('');

const statusClass: Record<string, string> = {
    aktif: 'bg-success-soft text-primary',
    cuti: 'bg-warning text-warning-foreground',
    boyong: 'bg-muted text-sidebar-foreground',
    alumni: 'bg-muted text-sidebar-foreground',
};

const statusLabel = computed(
    () =>
        props.options.statuses.find((s) => s.value === form.status)?.label ??
        '',
);

const summary = computed(() => {
    const { from, to, total } = props.students;
    const group =
        form.gender === 'L' ? ' putra' : form.gender === 'P' ? ' putri' : '';

    if (!total) {
        return 'Tidak ada santri yang cocok';
    }

    return `Menampilkan ${from}–${to} dari ${fmt.format(total)} santri${group}`;
});
</script>

<template>
    <Head title="Data Santri" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Master data" title="Data Santri">
            <Button as-child class="h-11 rounded-[10px] px-[18px] font-bold">
                <Link :href="StudentController.create()">
                    <Plus aria-hidden="true" /> Tambah santri
                </Link>
            </Button>
        </PageHeader>

        <div
            class="flex flex-wrap gap-2"
            role="group"
            aria-label="Kelompok santri"
        >
            <button
                v-for="tab in tabs"
                :key="tab.value"
                type="button"
                :aria-pressed="form.gender === tab.value"
                class="h-10 rounded-full border px-[18px] text-sm font-semibold transition"
                :class="
                    form.gender === tab.value
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-card text-sidebar-foreground hover:bg-accent'
                "
                @click="form.gender = tab.value as Filters['gender']"
            >
                {{ tab.label }}
            </button>
        </div>

        <div class="flex flex-wrap gap-3 rounded-[14px] border bg-card p-3.5">
            <label
                class="flex h-11 min-w-0 flex-[2_1_240px] items-center gap-2 rounded-[10px] border border-input px-3.5 text-sm focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/40"
            >
                <Search
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="form.q"
                    type="search"
                    placeholder="Cari nama, NIS, atau nama wali"
                    aria-label="Cari santri"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
            <NativeSelect
                v-model="form.level"
                aria-label="Tingkatan"
                class="flex-[1_1_140px]"
            >
                <option value="">Semua tingkatan</option>
                <option
                    v-for="o in options.levels"
                    :key="o.value"
                    :value="o.value"
                >
                    {{ o.label }}
                </option>
            </NativeSelect>
            <NativeSelect
                v-model="form.classroom"
                aria-label="Kelas"
                class="flex-[1_1_120px]"
            >
                <option value="">Semua kelas</option>
                <option
                    v-for="c in classroomOptions"
                    :key="c.id"
                    :value="String(c.id)"
                >
                    {{ c.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                v-model="form.room"
                aria-label="Kamar"
                class="flex-[1_1_120px]"
            >
                <option value="">Semua kamar</option>
                <option
                    v-for="r in roomOptions"
                    :key="r.id"
                    :value="String(r.id)"
                >
                    {{ r.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                v-model="form.status"
                aria-label="Status"
                class="flex-[1_1_120px]"
            >
                <option
                    v-for="o in options.statuses"
                    :key="o.value"
                    :value="o.value"
                >
                    Status: {{ o.label }}
                </option>
                <option value="semua">Semua status</option>
            </NativeSelect>
        </div>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-[28%] px-4 py-3 pl-5">
                                Santri
                            </th>
                            <th scope="col" class="w-[13%] px-4 py-3">
                                Kelas Diniyah
                            </th>
                            <th scope="col" class="w-[13%] px-4 py-3">Kamar</th>
                            <th scope="col" class="w-[22%] px-4 py-3">Wali</th>
                            <th scope="col" class="w-[12%] px-4 py-3">
                                Status
                            </th>
                            <th scope="col" class="w-[12%] px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="s in students.data"
                            :key="s.id"
                            class="border-b last:border-b-0"
                        >
                            <th
                                scope="row"
                                class="px-4 py-3 pl-5 text-left font-normal"
                            >
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="s.photo_url"
                                        :src="s.photo_url"
                                        alt=""
                                        class="size-9 flex-none rounded-full object-cover"
                                    />
                                    <span
                                        v-else
                                        class="flex size-9 flex-none items-center justify-center rounded-full text-[13px] font-bold"
                                        :class="
                                            s.status === 'aktif'
                                                ? 'bg-success-soft text-primary'
                                                : 'bg-muted text-sidebar-foreground'
                                        "
                                        aria-hidden="true"
                                        >{{ initials(s.name) }}</span
                                    >
                                    <span>
                                        <span class="block font-bold">{{
                                            s.name
                                        }}</span>
                                        <span
                                            class="text-xs text-muted-foreground"
                                            >NIS {{ s.nis }}</span
                                        >
                                    </span>
                                </div>
                            </th>
                            <td class="px-4 py-3">{{ s.classroom ?? '–' }}</td>
                            <td class="px-4 py-3">{{ s.room ?? '–' }}</td>
                            <td class="px-4 py-3">
                                <template v-if="s.guardian">
                                    {{ s.guardian.name }}
                                    <span
                                        v-if="s.guardian.phone"
                                        class="block text-xs text-muted-foreground"
                                        >{{ s.guardian.phone }}</span
                                    >
                                </template>
                                <span v-else class="text-muted-foreground"
                                    >–</span
                                >
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-bold"
                                    :class="statusClass[s.status]"
                                    >{{ s.statusLabel }}</span
                                >
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="StudentController.edit(s.id)"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-accent hover:text-foreground"
                                        :aria-label="`Ubah ${s.name}`"
                                    >
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </Link>
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-danger-soft hover:text-destructive"
                                        :aria-label="`Hapus ${s.name}`"
                                        @click="deleting = s"
                                    >
                                        <Trash2
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!students.data.length">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                Belum ada santri dengan status
                                {{ statusLabel.toLowerCase() || 'ini' }} yang
                                cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-3.5 text-[13px] text-muted-foreground"
            >
                <span>{{ summary }}</span>
                <Pagination :links="students.links" />
            </div>
        </section>
    </div>

    <ConfirmDelete
        v-if="deleting"
        v-model:open="deleteOpen"
        :title="`Hapus ${deleting.name}?`"
        description="Data santri ini akan dihapus permanen. Jika santri sudah keluar atau lulus, sebaiknya ubah statusnya menjadi Boyong atau Alumni saja."
        :action="StudentController.destroy(deleting.id)"
    />
</template>
