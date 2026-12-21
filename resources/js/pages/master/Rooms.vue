<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import RoomController from '@/actions/App/Http/Controllers/Master/RoomController';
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
import { index } from '@/routes/rooms';
import type { Option, Paginated } from '@/types';

type Room = {
    id: number;
    name: string;
    building: string | null;
    gender: 'L' | 'P';
    genderLabel: string;
    capacity: number | null;
    supervisor_staff_id: number | null;
    supervisor: string | null;
    studentsCount: number;
};

const props = defineProps<{
    rooms: Paginated<Room>;
    filters: { q: string; gender: string };
    options: { genders: Option[]; staff: { id: number; name: string }[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kamar', href: index() }],
    },
});

const { form } = useTableFilters({ ...props.filters }, () => index.url());

const summary = computed(() => {
    const { from, to, total } = props.rooms;

    return total
        ? `Menampilkan ${from}–${to} dari ${total} kamar`
        : 'Tidak ada kamar yang cocok';
});

const isFiltered = computed(() => form.q !== '' || form.gender !== '');

const dialog = useEditDialog<Room>();
const { editing, deleting, formOpen, deleteOpen } = dialog;

const gender = ref('L');
const supervisor = ref('');
watch(formOpen, (open) => {
    if (open) {
        gender.value = editing.value?.gender ?? 'L';
        supervisor.value = editing.value?.supervisor_staff_id
            ? String(editing.value.supervisor_staff_id)
            : '';
    }
});

const occupancyClass = (room: Room) =>
    room.capacity && room.studentsCount > room.capacity
        ? 'text-destructive'
        : '';
</script>

<template>
    <Head title="Kamar asrama" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Master data" title="Kamar asrama">
            <Button
                class="h-11 rounded-[10px] px-[18px] font-bold"
                @click="dialog.openCreate"
            >
                <Plus aria-hidden="true" /> Tambah kamar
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
                    placeholder="Cari nama kamar, gedung, atau musyrif"
                    aria-label="Cari kamar"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
            <NativeSelect
                v-model="form.gender"
                aria-label="Asrama"
                class="flex-[1_1_160px]"
            >
                <option value="">Semua asrama</option>
                <option
                    v-for="o in options.genders"
                    :key="o.value"
                    :value="o.value"
                >
                    {{ o.label }}
                </option>
            </NativeSelect>
        </div>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-14 px-4 py-3 pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Kamar</th>
                            <th scope="col" class="px-4 py-3">Asrama</th>
                            <th scope="col" class="px-4 py-3">Gedung</th>
                            <th scope="col" class="px-4 py-3">Musyrif</th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Penghuni
                            </th>
                            <th scope="col" class="px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(r, i) in rooms.data"
                            :key="r.id"
                            class="border-b last:border-b-0"
                        >
                            <td
                                class="px-4 py-3 pl-5 text-muted-foreground tabular-nums"
                            >
                                {{ (rooms.from ?? 1) + i }}
                            </td>
                            <th
                                scope="row"
                                class="px-4 py-3 text-left font-bold"
                            >
                                {{ r.name }}
                            </th>
                            <td class="px-4 py-3">{{ r.genderLabel }}</td>
                            <td class="px-4 py-3">{{ r.building ?? '–' }}</td>
                            <td class="px-4 py-3">{{ r.supervisor ?? '–' }}</td>
                            <td
                                class="px-4 py-3 text-right font-semibold"
                                :class="occupancyClass(r)"
                            >
                                {{ r.studentsCount
                                }}<template v-if="r.capacity">
                                    / {{ r.capacity }}</template
                                >
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-accent hover:text-foreground"
                                        :aria-label="`Ubah ${r.name}`"
                                        @click="dialog.openEdit(r)"
                                    >
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-danger-soft hover:text-destructive"
                                        :aria-label="`Hapus ${r.name}`"
                                        @click="deleting = r"
                                    >
                                        <Trash2
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!rooms.data.length">
                            <td
                                colspan="7"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                {{
                                    isFiltered
                                        ? 'Tidak ada kamar yang cocok dengan filter.'
                                        : 'Belum ada kamar. Tambahkan yang pertama.'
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
                <Pagination :links="rooms.links" />
            </div>
        </section>
    </div>

    <Dialog v-model:open="formOpen">
        <DialogContent>
            <Form
                :key="editing?.id ?? 'new'"
                v-bind="
                    editing
                        ? RoomController.update.form(editing.id)
                        : RoomController.store.form()
                "
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="dialog.close"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah kamar' : 'Tambah kamar'
                    }}</DialogTitle>
                </DialogHeader>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nama kamar"
                        :error="errors.name"
                    >
                        <Input
                            id="name"
                            name="name"
                            :default-value="editing?.name ?? ''"
                            placeholder="Al-Fatih 1"
                            required
                            :class="inputClass"
                            :aria-invalid="!!errors.name"
                        />
                    </FormField>
                    <FormField
                        id="gender"
                        label="Asrama"
                        :error="errors.gender"
                    >
                        <NativeSelect
                            id="gender"
                            v-model="gender"
                            name="gender"
                        >
                            <option
                                v-for="o in options.genders"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="building"
                        label="Gedung"
                        optional
                        :error="errors.building"
                    >
                        <Input
                            id="building"
                            name="building"
                            :default-value="editing?.building ?? ''"
                            placeholder="Asrama Putra"
                            :class="inputClass"
                        />
                    </FormField>
                    <FormField
                        id="capacity"
                        label="Kapasitas"
                        optional
                        :error="errors.capacity"
                    >
                        <Input
                            id="capacity"
                            name="capacity"
                            type="number"
                            min="1"
                            :default-value="editing?.capacity ?? ''"
                            :class="inputClass"
                            :aria-invalid="!!errors.capacity"
                        />
                    </FormField>
                    <FormField
                        id="supervisor_staff_id"
                        label="Musyrif / musyrifah"
                        optional
                        :error="errors.supervisor_staff_id"
                        wide
                    >
                        <NativeSelect
                            id="supervisor_staff_id"
                            v-model="supervisor"
                            name="supervisor_staff_id"
                        >
                            <option value="">Belum ditentukan</option>
                            <option
                                v-for="p in options.staff"
                                :key="p.id"
                                :value="String(p.id)"
                            >
                                {{ p.name }}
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
        :title="`Hapus kamar ${deleting.name}?`"
        description="Kamar hanya bisa dihapus jika sudah tidak ada santri yang menempatinya."
        :action="RoomController.destroy(deleting.id)"
    />
</template>
