<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import StaffController from '@/actions/App/Http/Controllers/StaffController';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import PasswordInput from '@/components/PasswordInput.vue';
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
    username: string | null;
    access_role: string | null;
    has_account: boolean;
    is_superadmin: boolean;
};

const props = defineProps<{
    staff: StaffForm | null;
    options: {
        genders: Option[];
        roles: Option[];
        accessRoles: Option[];
        canAssignAdmin: boolean;
    };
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
const accessRole = ref<string>(p?.access_role ?? 'ustadz');
const page = usePage();
// Akun superadmin hanya bisa diubah oleh superadmin.
const lockedAccount = computed(
    () => !!p?.is_superadmin && page.props.auth.role !== 'superadmin',
);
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

            <FormSection
                title="Akun login"
                description="Ustadz memakai akun ini untuk absen ngaji dan mencatat setoran. Kosongkan username jika tidak perlu akun."
            >
                <p
                    v-if="lockedAccount"
                    class="rounded-xl bg-background p-4 text-sm sm:col-span-2"
                >
                    Akun ini milik superadmin (<strong>{{ p?.username }}</strong
                    >) dan hanya bisa diubah oleh superadmin.
                </p>
                <template v-else>
                    <FormField
                        id="username"
                        label="Username"
                        optional
                        :error="errors.username"
                        :hint="
                            p?.has_account
                                ? 'Kosongkan untuk menghapus akun login.'
                                : 'Huruf, angka, titik, strip, atau garis bawah.'
                        "
                    >
                        <Input
                            id="username"
                            name="username"
                            :default-value="p?.username ?? ''"
                            autocomplete="off"
                            autocapitalize="none"
                            spellcheck="false"
                            :class="inputClass"
                            :aria-invalid="!!errors.username"
                        />
                    </FormField>
                    <FormField
                        id="password"
                        label="Password"
                        :optional="p?.has_account"
                        :error="errors.password"
                        :hint="
                            p?.has_account
                                ? 'Kosongkan jika tidak ingin mengganti password.'
                                : 'Wajib diisi bila username diisi.'
                        "
                    >
                        <PasswordInput
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            :class="inputClass"
                            :aria-invalid="!!errors.password"
                        />
                    </FormField>
                    <FormField
                        id="access_role"
                        label="Hak akses"
                        :error="errors.access_role"
                        :hint="
                            p?.is_superadmin
                                ? 'Superadmin tidak bisa diturunkan.'
                                : options.canAssignAdmin
                                  ? 'Admin bisa mengelola seluruh data pondok.'
                                  : 'Hanya superadmin yang bisa memberi hak akses admin.'
                        "
                    >
                        <input
                            v-if="p?.is_superadmin"
                            type="hidden"
                            name="access_role"
                            value="superadmin"
                        />
                        <NativeSelect
                            v-if="p?.is_superadmin"
                            id="access_role"
                            disabled
                            model-value="superadmin"
                        >
                            <option value="superadmin">Superadmin</option>
                        </NativeSelect>
                        <NativeSelect
                            v-else
                            id="access_role"
                            v-model="accessRole"
                            name="access_role"
                        >
                            <option
                                v-for="o in options.accessRoles"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </NativeSelect>
                    </FormField>
                </template>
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
