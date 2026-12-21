<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import StaffController from '@/actions/App/Http/Controllers/StaffController';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { inputClass, textareaClass } from '@/lib/fieldClass';
import { index } from '@/routes/staff';
import type { Option } from '@/types';

type StaffForm = {
    id: number;
    nip: string | null;
    name: string;
    gender: 'L' | 'P';
    role: string;
    position: string | null;
    phone: string | null;
    address: string | null;
    joined_on: string | null;
    is_active: boolean;
};

const props = defineProps<{
    staff: StaffForm | null;
    options: { genders: Option[]; roles: Option[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ustadz & Pegawai', href: index() }],
    },
});

const p = props.staff;
const title = computed(() =>
    p ? 'Ubah data ustadz/pegawai' : 'Tambah ustadz/pegawai',
);
const action = computed(() =>
    p ? StaffController.update.form(p.id) : StaffController.store.form(),
);

const gender = ref<string>(p?.gender ?? 'L');
const role = ref<string>(p?.role ?? 'ustadz');
const isActive = ref<boolean>(p?.is_active ?? true);
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Ustadz & Pegawai" :title="title" />

        <Form
            v-bind="action"
            class="flex flex-col gap-5"
            v-slot="{ errors, processing }"
        >
            <FormSection title="Data diri">
                <FormField
                    id="name"
                    label="Nama lengkap"
                    :error="errors.name"
                    wide
                >
                    <Input
                        id="name"
                        name="name"
                        :default-value="p?.name"
                        required
                        placeholder="Ust. Ahmad Hamdan"
                        :class="inputClass"
                        :aria-invalid="!!errors.name"
                    />
                </FormField>
                <FormField
                    id="nip"
                    label="NIP / nomor pegawai"
                    optional
                    :error="errors.nip"
                >
                    <Input
                        id="nip"
                        name="nip"
                        :default-value="p?.nip ?? ''"
                        :class="inputClass"
                        :aria-invalid="!!errors.nip"
                    />
                </FormField>
                <FormField
                    id="gender"
                    label="Jenis kelamin"
                    :error="errors.gender"
                >
                    <NativeSelect id="gender" v-model="gender" name="gender">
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
                    id="phone"
                    label="Nomor HP"
                    optional
                    :error="errors.phone"
                >
                    <Input
                        id="phone"
                        name="phone"
                        type="tel"
                        :default-value="p?.phone ?? ''"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="joined_on"
                    label="Tanggal bergabung"
                    optional
                    :error="errors.joined_on"
                >
                    <Input
                        id="joined_on"
                        name="joined_on"
                        type="date"
                        :default-value="p?.joined_on ?? ''"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="address"
                    label="Alamat"
                    optional
                    :error="errors.address"
                    wide
                >
                    <textarea
                        id="address"
                        name="address"
                        :value="p?.address ?? ''"
                        rows="3"
                        :class="textareaClass"
                    />
                </FormField>
            </FormSection>

            <FormSection title="Tugas">
                <FormField id="role" label="Jenis" :error="errors.role">
                    <NativeSelect id="role" v-model="role" name="role">
                        <option
                            v-for="o in options.roles"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </NativeSelect>
                </FormField>
                <FormField
                    id="position"
                    label="Jabatan"
                    optional
                    hint="Misalnya: Pengasuh, Kepala Madin, Bendahara"
                    :error="errors.position"
                >
                    <Input
                        id="position"
                        name="position"
                        :default-value="p?.position ?? ''"
                        :class="inputClass"
                    />
                </FormField>
                <div class="flex items-center gap-3 sm:col-span-2">
                    <input
                        type="hidden"
                        name="is_active"
                        :value="isActive ? '1' : '0'"
                    />
                    <input
                        id="is_active"
                        v-model="isActive"
                        type="checkbox"
                        class="size-5 rounded accent-primary"
                    />
                    <label for="is_active" class="text-sm font-medium">
                        Masih aktif bertugas
                    </label>
                </div>
            </FormSection>

            <div class="flex flex-wrap justify-end gap-3">
                <Button
                    as-child
                    variant="outline"
                    class="h-11 rounded-[10px] bg-card px-4 font-semibold"
                >
                    <Link :href="index()">Batal</Link>
                </Button>
                <Button
                    type="submit"
                    :disabled="processing"
                    class="h-11 rounded-[10px] px-[18px] font-bold"
                >
                    {{ p ? 'Simpan perubahan' : 'Simpan' }}
                </Button>
            </div>
        </Form>
    </div>
</template>
