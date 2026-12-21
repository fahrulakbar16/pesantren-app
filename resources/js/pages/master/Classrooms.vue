<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ClassroomController from '@/actions/App/Http/Controllers/Master/ClassroomController';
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
import { index } from '@/routes/classrooms';
import type { Option, Paginated } from '@/types';

type Classroom = {
    id: number;
    name: string;
    level: string;
    levelLabel: string;
    homeroom_staff_id: number | null;
    homeroomTeacher: string | null;
    studentsCount: number;
};

const props = defineProps<{
    classrooms: Paginated<Classroom>;
    filters: { q: string; level: string };
    options: { levels: Option[]; teachers: { id: number; name: string }[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kelas Diniyah', href: index() }],
    },
});

const { form } = useTableFilters({ ...props.filters }, () => index.url());

const summary = computed(() => {
    const { from, to, total } = props.classrooms;

    return total
        ? `Menampilkan ${from}–${to} dari ${total} kelas`
        : 'Tidak ada kelas yang cocok';
});

const isFiltered = computed(() => form.q !== '' || form.level !== '');

const dialog = useEditDialog<Classroom>();
const { editing, deleting, formOpen, deleteOpen } = dialog;

const level = ref('ula');
const teacher = ref('');
watch(formOpen, (open) => {
    if (open) {
        level.value = editing.value?.level ?? 'ula';
        teacher.value = editing.value?.homeroom_staff_id
            ? String(editing.value.homeroom_staff_id)
            : '';
    }
});
</script>

<template>
    <Head title="Kelas diniyah" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Master data" title="Kelas diniyah">
            <Button
                class="h-11 rounded-[10px] px-[18px] font-bold"
                @click="dialog.openCreate"
            >
                <Plus aria-hidden="true" /> Tambah kelas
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
                    placeholder="Cari nama kelas atau wali kelas"
                    aria-label="Cari kelas"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
            <NativeSelect
                v-model="form.level"
                aria-label="Tingkatan"
                class="flex-[1_1_160px]"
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
        </div>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-14 px-4 py-3 pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Kelas</th>
                            <th scope="col" class="px-4 py-3">Tingkatan</th>
                            <th scope="col" class="px-4 py-3">Wali kelas</th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Santri aktif
                            </th>
                            <th scope="col" class="px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(c, i) in classrooms.data"
                            :key="c.id"
                            class="border-b last:border-b-0"
                        >
                            <td
                                class="px-4 py-3 pl-5 text-muted-foreground tabular-nums"
                            >
                                {{ (classrooms.from ?? 1) + i }}
                            </td>
                            <th
                                scope="row"
                                class="px-4 py-3 text-left font-bold"
                            >
                                {{ c.name }}
                            </th>
                            <td class="px-4 py-3">{{ c.levelLabel }}</td>
                            <td class="px-4 py-3">
                                {{ c.homeroomTeacher ?? '–' }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ c.studentsCount }}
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
                        <tr v-if="!classrooms.data.length">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                {{
                                    isFiltered
                                        ? 'Tidak ada kelas yang cocok dengan filter.'
                                        : 'Belum ada kelas. Tambahkan yang pertama.'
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
                <Pagination :links="classrooms.links" />
            </div>
        </section>
    </div>

    <Dialog v-model:open="formOpen">
        <DialogContent>
            <Form
                :key="editing?.id ?? 'new'"
                v-bind="
                    editing
                        ? ClassroomController.update.form(editing.id)
                        : ClassroomController.store.form()
                "
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="dialog.close"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah kelas' : 'Tambah kelas'
                    }}</DialogTitle>
                </DialogHeader>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nama kelas"
                        :error="errors.name"
                    >
                        <Input
                            id="name"
                            name="name"
                            :default-value="editing?.name ?? ''"
                            placeholder="Wustho 1"
                            required
                            :class="inputClass"
                            :aria-invalid="!!errors.name"
                        />
                    </FormField>
                    <FormField
                        id="level"
                        label="Tingkatan"
                        :error="errors.level"
                    >
                        <NativeSelect id="level" v-model="level" name="level">
                            <option
                                v-for="o in options.levels"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="homeroom_staff_id"
                        label="Wali kelas"
                        optional
                        :error="errors.homeroom_staff_id"
                        wide
                    >
                        <NativeSelect
                            id="homeroom_staff_id"
                            v-model="teacher"
                            name="homeroom_staff_id"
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
        :title="`Hapus kelas ${deleting.name}?`"
        description="Kelas hanya bisa dihapus jika sudah tidak ada santri di dalamnya."
        :action="ClassroomController.destroy(deleting.id)"
    />
</template>
