<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { CheckCircle2, Pencil, Plus, Trash2 } from '@lucide/vue';
import AcademicYearController from '@/actions/App/Http/Controllers/Master/AcademicYearController';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import FormField from '@/components/FormField.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import { inputClass } from '@/lib/fieldClass';
import { index } from '@/routes/academic-years';
import { edit as profile } from '@/routes/profile';
import type { Option } from '@/types';

type Year = {
    id: number;
    name: string;
    semester: string;
    semesterLabel: string;
    starts_on: string | null;
    ends_on: string | null;
    is_active: boolean;
};

defineProps<{
    years: Year[];
    options: { semesters: Option[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pengaturan', href: index() }],
    },
});

const dialog = useEditDialog<Year>();
const { editing, deleting, formOpen, deleteOpen } = dialog;

const semester = ref('ganjil');
watch(formOpen, (open) => {
    if (open) {
        semester.value = editing.value?.semester ?? 'ganjil';
    }
});

const dateFmt = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' });
const formatDate = (d: string | null) =>
    d ? dateFmt.format(new Date(`${d}T00:00:00`)) : '–';

function activate(year: Year) {
    router.visit(AcademicYearController.activate(year.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Tahun ajaran" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Pengaturan" title="Tahun ajaran">
            <Button
                as-child
                variant="outline"
                class="h-11 rounded-[10px] bg-card px-4 font-semibold"
            >
                <Link :href="profile()">Pengaturan akun</Link>
            </Button>
            <Button
                class="h-11 rounded-[10px] px-[18px] font-bold"
                @click="dialog.openCreate"
            >
                <Plus aria-hidden="true" /> Tambah tahun ajaran
            </Button>
        </PageHeader>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="px-4 py-3 pl-5">
                                Tahun ajaran
                            </th>
                            <th scope="col" class="px-4 py-3">Mulai</th>
                            <th scope="col" class="px-4 py-3">Selesai</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="y in years"
                            :key="y.id"
                            class="border-b last:border-b-0"
                        >
                            <th
                                scope="row"
                                class="px-4 py-3 pl-5 text-left font-bold"
                            >
                                {{ y.name }} · {{ y.semesterLabel }}
                            </th>
                            <td class="px-4 py-3">
                                {{ formatDate(y.starts_on) }}
                            </td>
                            <td class="px-4 py-3">
                                {{ formatDate(y.ends_on) }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="y.is_active"
                                    class="rounded-full bg-success-soft px-2.5 py-1 text-xs font-bold text-primary"
                                    >Aktif</span
                                >
                                <button
                                    v-else
                                    type="button"
                                    class="inline-flex h-11 items-center gap-1.5 rounded-[10px] px-2 text-sm font-semibold text-primary hover:bg-accent"
                                    @click="activate(y)"
                                >
                                    <CheckCircle2
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                    Jadikan aktif
                                </button>
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-accent hover:text-foreground"
                                        :aria-label="`Ubah ${y.name} ${y.semesterLabel}`"
                                        @click="dialog.openEdit(y)"
                                    >
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                    <button
                                        v-if="!y.is_active"
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-danger-soft hover:text-destructive"
                                        :aria-label="`Hapus ${y.name} ${y.semesterLabel}`"
                                        @click="deleting = y"
                                    >
                                        <Trash2
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!years.length">
                            <td
                                colspan="5"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                Belum ada tahun ajaran. Tambahkan yang pertama.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <Dialog v-model:open="formOpen">
        <DialogContent>
            <Form
                :key="editing?.id ?? 'new'"
                v-bind="
                    editing
                        ? AcademicYearController.update.form(editing.id)
                        : AcademicYearController.store.form()
                "
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="dialog.close"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah tahun ajaran' : 'Tambah tahun ajaran'
                    }}</DialogTitle>
                </DialogHeader>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Tahun ajaran"
                        :error="errors.name"
                    >
                        <Input
                            id="name"
                            name="name"
                            :default-value="editing?.name ?? ''"
                            placeholder="2026/2027"
                            required
                            :class="inputClass"
                            :aria-invalid="!!errors.name"
                        />
                    </FormField>
                    <FormField
                        id="semester"
                        label="Semester"
                        :error="errors.semester"
                    >
                        <NativeSelect
                            id="semester"
                            name="semester"
                            v-model="semester"
                        >
                            <option
                                v-for="o in options.semesters"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="starts_on"
                        label="Tanggal mulai"
                        optional
                        :error="errors.starts_on"
                    >
                        <Input
                            id="starts_on"
                            name="starts_on"
                            type="date"
                            :default-value="editing?.starts_on ?? ''"
                            :class="inputClass"
                        />
                    </FormField>
                    <FormField
                        id="ends_on"
                        label="Tanggal selesai"
                        optional
                        :error="errors.ends_on"
                    >
                        <Input
                            id="ends_on"
                            name="ends_on"
                            type="date"
                            :default-value="editing?.ends_on ?? ''"
                            :class="inputClass"
                            :aria-invalid="!!errors.ends_on"
                        />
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
        :title="`Hapus ${deleting.name} · ${deleting.semesterLabel}?`"
        description="Tahun ajaran ini akan dihapus permanen."
        :action="AcademicYearController.destroy(deleting.id)"
    />
</template>
