<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PhotoInput from '@/components/PhotoInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { inputClass, textareaClass } from '@/lib/fieldClass';
import { index } from '@/routes/students';
import type { Option } from '@/types';

type StudentForm = {
    id: number;
    nis: string;
    nisn: string | null;
    name: string;
    gender: 'L' | 'P';
    birth_place: string | null;
    birth_date: string | null;
    address: string | null;
    photo_url: string | null;
    classroom_id: number | null;
    room_id: number | null;
    entry_date: string | null;
    status: string;
    guardian_name: string | null;
    guardian_relationship: string | null;
    guardian_phone: string | null;
    guardian_occupation: string | null;
    guardian_address: string | null;
    guardian_username: string | null;
    has_guardian_account: boolean;
};

const props = defineProps<{
    student: StudentForm | null;
    options: {
        genders: Option[];
        statuses: Option[];
        relationships: Option[];
        classrooms: { id: number; name: string }[];
        rooms: { id: number; name: string; gender: 'L' | 'P' }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Data Santri', href: index() }],
    },
});

const isEdit = computed(() => props.student !== null);
const title = computed(() =>
    isEdit.value ? 'Ubah data santri' : 'Tambah santri',
);
const action = computed(() =>
    props.student
        ? StudentController.update.form(props.student.id)
        : StudentController.store.form(),
);

const s = props.student;
const gender = ref<string>(s?.gender ?? 'L');
const status = ref<string>(s?.status ?? 'aktif');
const classroomId = ref<string>(s?.classroom_id ? String(s.classroom_id) : '');
const roomId = ref<string>(s?.room_id ? String(s.room_id) : '');
const relationship = ref<string>(s?.guardian_relationship ?? 'ayah');

const rooms = computed(() =>
    props.options.rooms.filter((r) => r.gender === gender.value),
);

watch(gender, () => {
    if (!rooms.value.some((r) => String(r.id) === roomId.value)) {
        roomId.value = '';
    }
});
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Data Santri" :title="title" />

        <Form
            v-bind="action"
            class="flex flex-col gap-5"
            v-slot="{ errors, processing }"
        >
            <FormSection
                title="Biodata santri"
                description="Identitas santri sesuai dokumen resmi."
            >
                <div class="grid gap-2 sm:col-span-2">
                    <span class="text-sm leading-none font-medium">Foto</span>
                    <PhotoInput
                        :current-url="s?.photo_url"
                        :error="errors.photo"
                    />
                </div>
                <FormField id="nis" label="NIS" :error="errors.nis">
                    <Input
                        id="nis"
                        name="nis"
                        :default-value="s?.nis"
                        required
                        placeholder="2026.0001"
                        :class="inputClass"
                        :aria-invalid="!!errors.nis"
                    />
                </FormField>
                <FormField id="nisn" label="NISN" optional :error="errors.nisn">
                    <Input
                        id="nisn"
                        name="nisn"
                        :default-value="s?.nisn ?? ''"
                        inputmode="numeric"
                        :class="inputClass"
                        :aria-invalid="!!errors.nisn"
                    />
                </FormField>
                <FormField
                    id="name"
                    label="Nama lengkap"
                    :error="errors.name"
                    wide
                >
                    <Input
                        id="name"
                        name="name"
                        :default-value="s?.name"
                        required
                        autocomplete="off"
                        :class="inputClass"
                        :aria-invalid="!!errors.name"
                    />
                </FormField>
                <FormField id="gender" label="Santri" :error="errors.gender">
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
                <div class="hidden sm:block" />
                <FormField
                    id="birth_place"
                    label="Tempat lahir"
                    optional
                    :error="errors.birth_place"
                >
                    <Input
                        id="birth_place"
                        name="birth_place"
                        :default-value="s?.birth_place ?? ''"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="birth_date"
                    label="Tanggal lahir"
                    optional
                    :error="errors.birth_date"
                >
                    <Input
                        id="birth_date"
                        name="birth_date"
                        type="date"
                        :default-value="s?.birth_date ?? ''"
                        :class="inputClass"
                        :aria-invalid="!!errors.birth_date"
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
                        :value="s?.address ?? ''"
                        rows="3"
                        :class="textareaClass"
                    />
                </FormField>
            </FormSection>

            <FormSection
                title="Penempatan"
                description="Kelas diniyah, kamar asrama, dan status santri."
            >
                <FormField
                    id="classroom_id"
                    label="Kelas diniyah"
                    :error="errors.classroom_id"
                >
                    <NativeSelect
                        id="classroom_id"
                        v-model="classroomId"
                        name="classroom_id"
                    >
                        <option value="">Belum ditentukan</option>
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
                    id="room_id"
                    label="Kamar"
                    :error="errors.room_id"
                    :hint="`Hanya kamar ${gender === 'L' ? 'putra' : 'putri'} yang ditampilkan.`"
                >
                    <NativeSelect
                        id="room_id"
                        v-model="roomId"
                        name="room_id"
                        :aria-invalid="!!errors.room_id"
                    >
                        <option value="">Belum ditentukan</option>
                        <option
                            v-for="r in rooms"
                            :key="r.id"
                            :value="String(r.id)"
                        >
                            {{ r.name }}
                        </option>
                    </NativeSelect>
                </FormField>
                <FormField
                    id="entry_date"
                    label="Tanggal masuk"
                    optional
                    :error="errors.entry_date"
                >
                    <Input
                        id="entry_date"
                        name="entry_date"
                        type="date"
                        :default-value="s?.entry_date ?? ''"
                        :class="inputClass"
                    />
                </FormField>
                <FormField id="status" label="Status" :error="errors.status">
                    <NativeSelect id="status" v-model="status" name="status">
                        <option
                            v-for="o in options.statuses"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </NativeSelect>
                </FormField>
            </FormSection>

            <FormSection
                title="Wali santri"
                description="Jika nomor HP sama dengan wali yang sudah terdaftar (misalnya kakak/adik santri), data wali tersebut yang dipakai."
            >
                <FormField
                    id="guardian_name"
                    label="Nama wali"
                    :error="errors.guardian_name"
                >
                    <Input
                        id="guardian_name"
                        name="guardian_name"
                        :default-value="s?.guardian_name ?? ''"
                        autocomplete="off"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="guardian_relationship"
                    label="Hubungan"
                    :error="errors.guardian_relationship"
                >
                    <NativeSelect
                        id="guardian_relationship"
                        v-model="relationship"
                        name="guardian_relationship"
                    >
                        <option
                            v-for="o in options.relationships"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </NativeSelect>
                </FormField>
                <FormField
                    id="guardian_phone"
                    label="Nomor HP / WhatsApp"
                    :error="errors.guardian_phone"
                >
                    <Input
                        id="guardian_phone"
                        name="guardian_phone"
                        type="tel"
                        :default-value="s?.guardian_phone ?? ''"
                        placeholder="0812-3456-7890"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="guardian_occupation"
                    label="Pekerjaan"
                    optional
                    :error="errors.guardian_occupation"
                >
                    <Input
                        id="guardian_occupation"
                        name="guardian_occupation"
                        :default-value="s?.guardian_occupation ?? ''"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="guardian_address"
                    label="Alamat wali"
                    optional
                    :error="errors.guardian_address"
                    wide
                >
                    <textarea
                        id="guardian_address"
                        name="guardian_address"
                        :value="s?.guardian_address ?? ''"
                        rows="3"
                        :class="textareaClass"
                    />
                </FormField>
            </FormSection>

            <FormSection
                title="Akun login wali"
                description="Wali bisa masuk ke portal untuk memantau kehadiran ngaji dan setoran anaknya. Kosongkan username jika wali tidak perlu akun."
            >
                <FormField
                    id="guardian_username"
                    label="Username"
                    optional
                    :error="errors.guardian_username"
                    :hint="
                        s?.has_guardian_account
                            ? 'Kosongkan untuk menghapus akun login wali.'
                            : 'Huruf, angka, titik, strip, atau garis bawah.'
                    "
                >
                    <Input
                        id="guardian_username"
                        name="guardian_username"
                        :default-value="s?.guardian_username ?? ''"
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        :class="inputClass"
                        :aria-invalid="!!errors.guardian_username"
                    />
                </FormField>
                <FormField
                    id="guardian_password"
                    label="Password"
                    :optional="s?.has_guardian_account"
                    :error="errors.guardian_password"
                    :hint="
                        s?.has_guardian_account
                            ? 'Kosongkan jika tidak ingin mengganti password.'
                            : 'Wajib diisi bila username diisi.'
                    "
                >
                    <PasswordInput
                        id="guardian_password"
                        name="guardian_password"
                        autocomplete="new-password"
                        :class="inputClass"
                        :aria-invalid="!!errors.guardian_password"
                    />
                </FormField>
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
                    {{ isEdit ? 'Simpan perubahan' : 'Simpan santri' }}
                </Button>
            </div>
        </Form>
    </div>
</template>
