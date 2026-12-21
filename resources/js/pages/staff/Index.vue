<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive, ref, watch } from 'vue';
import StaffController from '@/actions/App/Http/Controllers/StaffController';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/staff';
import type { Option, Paginated } from '@/types';

type StaffRow = {
    id: number;
    nip: string | null;
    name: string;
    gender: 'L' | 'P';
    role: string;
    roleLabel: string;
    position: string | null;
    phone: string | null;
    is_active: boolean;
    username: string | null;
    accessLabel: string | null;
};

type Filters = { q: string; role: string; active: string };

const props = defineProps<{
    staff: Paginated<StaffRow>;
    filters: Filters;
    options: { roles: Option[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ustadz & Pegawai', href: index() }],
    },
});

const form = reactive<Filters>({ ...props.filters });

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
watch(() => [form.role, form.active], apply);

const deleting = ref<StaffRow | null>(null);
const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (v) => {
        if (!v) {
            deleting.value = null;
        }
    },
});

const summary = computed(() => {
    const { from, to, total } = props.staff;

    return total
        ? `Menampilkan ${from}–${to} dari ${total} orang`
        : 'Tidak ada data yang cocok';
});
</script>

<template>
    <Head title="Ustadz & Pegawai" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Master data" title="Ustadz & Pegawai">
            <Button as-child class="h-11 rounded-[10px] px-[18px] font-bold">
                <Link :href="StaffController.create()">
                    <Plus aria-hidden="true" /> Tambah data
                </Link>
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
                    placeholder="Cari nama, NIP, atau jabatan"
                    aria-label="Cari ustadz atau pegawai"
                    class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                />
            </label>
            <NativeSelect
                v-model="form.role"
                aria-label="Jenis"
                class="flex-[1_1_160px]"
            >
                <option value="">Semua jenis</option>
                <option
                    v-for="o in options.roles"
                    :key="o.value"
                    :value="o.value"
                >
                    {{ o.label }}
                </option>
            </NativeSelect>
            <NativeSelect
                v-model="form.active"
                aria-label="Status"
                class="flex-[1_1_140px]"
            >
                <option value="1">Status: Aktif</option>
                <option value="0">Nonaktif</option>
                <option value="semua">Semua status</option>
            </NativeSelect>
        </div>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-[30%] px-4 py-3 pl-5">
                                Nama
                            </th>
                            <th scope="col" class="w-[18%] px-4 py-3">Jenis</th>
                            <th scope="col" class="w-[18%] px-4 py-3">
                                Jabatan
                            </th>
                            <th scope="col" class="w-[16%] px-4 py-3">
                                Nomor HP
                            </th>
                            <th scope="col" class="w-[8%] px-4 py-3">Status</th>
                            <th scope="col" class="w-[10%] px-4 py-3 pr-5">
                                <span class="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="p in staff.data"
                            :key="p.id"
                            class="border-b last:border-b-0"
                        >
                            <th
                                scope="row"
                                class="px-4 py-3 pl-5 text-left font-normal"
                            >
                                <span class="block font-bold">{{
                                    p.name
                                }}</span>
                                <span
                                    class="block text-xs text-muted-foreground"
                                    >{{
                                        [
                                            p.nip ? `NIP ${p.nip}` : null,
                                            p.username
                                                ? `Akun: ${p.username} (${p.accessLabel})`
                                                : 'Belum punya akun',
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')
                                    }}</span
                                >
                            </th>
                            <td class="px-4 py-3">{{ p.roleLabel }}</td>
                            <td class="px-4 py-3">{{ p.position ?? '–' }}</td>
                            <td class="px-4 py-3">{{ p.phone ?? '–' }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-bold"
                                    :class="
                                        p.is_active
                                            ? 'bg-success-soft text-primary'
                                            : 'bg-muted text-sidebar-foreground'
                                    "
                                    >{{
                                        p.is_active ? 'Aktif' : 'Nonaktif'
                                    }}</span
                                >
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="StaffController.edit(p.id)"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-accent hover:text-foreground"
                                        :aria-label="`Ubah ${p.name}`"
                                    >
                                        <Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </Link>
                                    <button
                                        type="button"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-danger-soft hover:text-destructive"
                                        :aria-label="`Hapus ${p.name}`"
                                        @click="deleting = p"
                                    >
                                        <Trash2
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!staff.data.length">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                Tidak ada data yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-3.5 text-[13px] text-muted-foreground"
            >
                <span>{{ summary }}</span>
                <Pagination :links="staff.links" />
            </div>
        </section>
    </div>

    <ConfirmDelete
        v-if="deleting"
        v-model:open="deleteOpen"
        :title="`Hapus ${deleting.name}?`"
        description="Data akan dihapus permanen. Jika orang ini sudah tidak bertugas, sebaiknya ubah statusnya menjadi nonaktif."
        :action="StaffController.destroy(deleting.id)"
    />
</template>
