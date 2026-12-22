<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import StudyCircleController from '@/actions/App/Http/Controllers/StudyCircleController';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import FormField from '@/components/FormField.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useEditDialog } from '@/composables/useEditDialog';
import { useTableFilters } from '@/composables/useTableFilters';
import { inputClass } from '@/lib/fieldClass';
import { index } from '@/routes/study-circles';
import type { Option, Paginated } from '@/types';

type Circle = {
    id: number;
    name: string;
    type: string;
    typeLabel: string;
    method: string | null;
    schedule: string | null;
    staff_id: number | null;
    teacher: string | null;
    classroom_id: number | null;
    gender: string | null;
    audience: string;
    participantsCount: number;
    is_active: boolean;
};

type Named = { id: number; name: string };

const props = defineProps<{
    circles: Paginated<Circle>;
    filters: { q: string; type: string };
    options: {
        types: Option[];
        genders: Option[];
        teachers: Named[];
        classrooms: Named[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pengajian', href: index() }],
    },
});

const { form } = useTableFilters({ ...props.filters }, () => index.url());

const summary = computed(() => {
    const { from, to, total } = props.circles;

    return total
        ? `Menampilkan ${from}–${to} dari ${total} pengajian`
        : 'Tidak ada pengajian yang cocok';
});

const isFiltered = computed(() => form.q !== '' || form.type !== '');

const dialog = useEditDialog<Circle>();
const { editing, deleting, formOpen, deleteOpen } = dialog;

const type = ref('kitab');
const teacher = ref('');
const classroom = ref('');
const gender = ref('');
const active = ref(true);
watch(formOpen, (open) => {
    if (open) {
        const c = editing.value;
        type.value = c?.type ?? 'kitab';
        teacher.value = c?.staff_id ? String(c.staff_id) : '';
        classroom.value = c?.classroom_id ? String(c.classroom_id) : '';
        gender.value = c?.gender ?? '';
        active.value = c?.is_active ?? true;
    }
});
</script>

<template>
    <Head title="Pengajian" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Pendidikan" title="Pengajian kitab & Al-Qur'an">
            <Button
                class="h-11 rounded-[10px] px-[18px] font-bold"
                @click="dialog.openCreate"
            >
                <Plus aria-hidden="true" /> Tambah pengajian
            </Button>
        </PageHeader>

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
                    placeholder="Cari nama kitab atau pengampu"
                    aria-label="Cari pengajian"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
            <NativeSelect
                v-model="form.type"
                aria-label="Jenis"
                class="flex-[1_1_160px]"
            >
                <option value="">Semua jenis</option>
                <option
                    v-for="o in options.types"
                    :key="o.value"
                    :value="o.value"
                >
                    {{ o.label }}
                </option>
            </NativeSelect>
        </div>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-14 px-4 py-3 pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Pengajian</th>
                            <th scope="col" class="px-4 py-3">Jenis</th>
                            <th scope="col" class="px-4 py-3">Pengampu</th>
                            <th scope="col" class="px-4 py-3">Peserta</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(c, i) in circles.data"
                            :key="c.id"
                            class="border-b last:border-b-0"
                        >
                            <td
                                class="px-4 py-3 pl-5 text-muted-foreground tabular-nums"
                            >
                                {{ (circles.from ?? 1) + i }}
                            </td>
                            <th scope="row" class="px-4 py-3 text-left">
                                <span class="block font-bold">{{
                                    c.name
                                }}</span>
                                <span
                                    v-if="c.method || c.schedule"
                                    class="text-xs font-normal text-muted-foreground"
                                    >{{
                                        [c.method, c.schedule]
                                            .filter(Boolean)
                                            .join(' · ')
                                    }}</span
                                >
                            </th>
                            <td class="px-4 py-3">{{ c.typeLabel }}</td>
                            <td class="px-4 py-3">{{ c.teacher ?? '–' }}</td>
                            <td class="px-4 py-3">
                                <span class="block">{{ c.audience }}</span>
                                <span class="text-xs text-muted-foreground"
                                    >{{ c.participantsCount }} santri</span
                                >
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="
                                        c.is_active
                                            ? 'bg-success-soft text-primary'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                    >{{
                                        c.is_active ? 'Aktif' : 'Nonaktif'
                                    }}</span
                                >
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-accent hover:text-foreground"
                                        :aria-label="`Ubah ${c.name}`"
                                        @click="dialog.openEdit(c)"
                                    >
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-danger-soft hover:text-destructive"
                                        :aria-label="`Hapus ${c.name}`"
                                        @click="deleting = c"
                                    >
                                        <Trash2
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!circles.data.length">
                            <td
                                colspan="7"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                {{
                                    isFiltered
                                        ? 'Tidak ada pengajian yang cocok dengan filter.'
                                        : 'Belum ada pengajian. Tambahkan yang pertama.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-3.5 text-[13px] text-muted-foreground"
            >
                <span>{{ summary }}</span>
                <Pagination :links="circles.links" />
            </div>
        </section>
    </div>

    <Dialog v-model:open="formOpen">
        <DialogContent class="sm:max-w-xl">
            <Form
                :key="editing?.id ?? 'new'"
                v-bind="
                    editing
                        ? StudyCircleController.update.form(editing.id)
                        : StudyCircleController.store.form()
                "
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="dialog.close"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah pengajian' : 'Tambah pengajian'
                    }}</DialogTitle>
                </DialogHeader>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nama kitab / kegiatan"
                        :error="errors.name"
                        wide
                    >
                        <Input
                            id="name"
                            name="name"
                            :default-value="editing?.name ?? ''"
                            placeholder="Fathul Qorib"
                            required
                            :class="inputClass"
                            :aria-invalid="!!errors.name"
                        />
                    </FormField>
                    <FormField id="type" label="Jenis" :error="errors.type">
                        <NativeSelect id="type" v-model="type" name="type">
                            <option
                                v-for="o in options.types"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="method"
                        label="Metode"
                        optional
                        :error="errors.method"
                    >
                        <Input
                            id="method"
                            name="method"
                            :default-value="editing?.method ?? ''"
                            :placeholder="
                                type === 'quran' ? 'Sorogan' : 'Bandongan'
                            "
                            :class="inputClass"
                        />
                    </FormField>
                    <FormField
                        id="schedule"
                        label="Jadwal"
                        optional
                        :error="errors.schedule"
                    >
                        <Input
                            id="schedule"
                            name="schedule"
                            :default-value="editing?.schedule ?? ''"
                            placeholder="Ba'da Subuh"
                            :class="inputClass"
                        />
                    </FormField>
                    <FormField
                        id="staff_id"
                        label="Pengampu"
                        optional
                        :error="errors.staff_id"
                    >
                        <NativeSelect
                            id="staff_id"
                            v-model="teacher"
                            name="staff_id"
                        >
                            <option value="">Belum ditentukan</option>
                            <option
                                v-for="t in options.teachers"
                                :key="t.id"
                                :value="String(t.id)"
                            >
                                {{ t.name }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="classroom_id"
                        label="Kelas peserta"
                        optional
                        :error="errors.classroom_id"
                    >
                        <NativeSelect
                            id="classroom_id"
                            v-model="classroom"
                            name="classroom_id"
                        >
                            <option value="">Semua kelas</option>
                            <option
                                v-for="c in options.classrooms"
                                :key="c.id"
                                :value="String(c.id)"
                            >
                                {{ c.name }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="gender"
                        label="Santri"
                        optional
                        :error="errors.gender"
                    >
                        <NativeSelect
                            id="gender"
                            v-model="gender"
                            name="gender"
                        >
                            <option value="">Putra & putri</option>
                            <option
                                v-for="o in options.genders"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <label
                        class="flex min-h-11 items-center gap-3 text-sm font-semibold sm:col-span-2"
                    >
                        <input type="hidden" name="is_active" value="0" />
                        <input
                            v-model="active"
                            type="checkbox"
                            name="is_active"
                            value="1"
                            class="size-5 accent-primary"
                        />
                        Pengajian aktif (tampil di aplikasi ustadz)
                    </label>
                </div>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="h-11"
                        @click="dialog.close"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        class="h-11 font-bold"
                        :disabled="processing"
                        >Simpan</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>

    <ConfirmDelete
        v-if="deleting"
        v-model:open="deleteOpen"
        :title="`Hapus pengajian ${deleting.name}?`"
        description="Riwayat absensi pengajian ini juga akan terhapus."
        :action="StudyCircleController.destroy(deleting.id)"
    />
</template>
