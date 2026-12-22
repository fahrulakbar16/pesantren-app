<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PondokProfileController from '@/actions/App/Http/Controllers/PondokProfileController';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';
import PhotoInput from '@/components/PhotoInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { buttonClass, inputClass, textareaClass } from '@/lib/fieldClass';
import { edit } from '@/routes/pondok-profile';

type Profile = {
    name: string;
    short_name: string | null;
    tagline: string | null;
    nspp: string | null;
    leader_name: string | null;
    founded_year: number | null;
    address: string | null;
    village: string | null;
    district: string | null;
    city: string | null;
    province: string | null;
    postal_code: string | null;
    phone: string | null;
    email: string | null;
    website: string | null;
    logo_url: string | null;
};

const props = defineProps<{ profile: Profile }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Profil pondok', href: edit() }],
    },
});

const p = props.profile;
const thisYear = new Date().getFullYear();
</script>

<template>
    <Head title="Profil pondok" />

    <Form
        v-bind="PondokProfileController.update.form()"
        :options="{ preserveScroll: true }"
        class="flex flex-col gap-5"
        v-slot="{ errors, processing }"
    >
        <FormSection
            title="Identitas"
            description="Nama dan logo tampil di sidebar, aplikasi ustadz, portal wali, dan halaman login."
        >
            <FormField
                id="logo"
                label="Logo"
                optional
                :error="errors.logo"
                wide
            >
                <PhotoInput
                    :current-url="p.logo_url"
                    name="logo"
                    remove-name="remove_logo"
                    alt="Logo pondok"
                    fit="contain"
                    noun="logo"
                    hint="PNG berlatar transparan paling bagus. JPG, PNG, atau WebP, maksimal 2 MB."
                />
            </FormField>
            <FormField id="name" label="Nama pondok" :error="errors.name" wide>
                <Input
                    id="name"
                    name="name"
                    :default-value="p.name"
                    required
                    placeholder="Pondok Pesantren Al-Hikmah"
                    :class="inputClass"
                    :aria-invalid="!!errors.name"
                />
            </FormField>
            <FormField
                id="short_name"
                label="Nama singkat"
                optional
                hint="Dipakai di sidebar & judul tab, mis. PP Al-Hikmah."
                :error="errors.short_name"
            >
                <Input
                    id="short_name"
                    name="short_name"
                    :default-value="p.short_name ?? ''"
                    maxlength="50"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="tagline"
                label="Slogan"
                optional
                :error="errors.tagline"
            >
                <Input
                    id="tagline"
                    name="tagline"
                    :default-value="p.tagline ?? ''"
                    placeholder="Berilmu, beramal, berakhlak"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="nspp"
                label="NSPP"
                optional
                hint="Nomor Statistik Pondok Pesantren dari Kemenag."
                :error="errors.nspp"
            >
                <Input
                    id="nspp"
                    name="nspp"
                    :default-value="p.nspp ?? ''"
                    inputmode="numeric"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="founded_year"
                label="Tahun berdiri"
                optional
                :error="errors.founded_year"
            >
                <Input
                    id="founded_year"
                    name="founded_year"
                    type="number"
                    min="1500"
                    :max="thisYear"
                    :default-value="p.founded_year ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="leader_name"
                label="Pengasuh / pimpinan"
                optional
                :error="errors.leader_name"
                wide
            >
                <Input
                    id="leader_name"
                    name="leader_name"
                    :default-value="p.leader_name ?? ''"
                    placeholder="KH. Ahmad Mustofa"
                    :class="inputClass"
                />
            </FormField>
        </FormSection>

        <FormSection title="Alamat">
            <FormField
                id="address"
                label="Jalan / dusun"
                optional
                :error="errors.address"
                wide
            >
                <textarea
                    id="address"
                    name="address"
                    :value="p.address ?? ''"
                    rows="2"
                    :class="textareaClass"
                />
            </FormField>
            <FormField
                id="village"
                label="Desa / kelurahan"
                optional
                :error="errors.village"
            >
                <Input
                    id="village"
                    name="village"
                    :default-value="p.village ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="district"
                label="Kecamatan"
                optional
                :error="errors.district"
            >
                <Input
                    id="district"
                    name="district"
                    :default-value="p.district ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="city"
                label="Kabupaten / kota"
                optional
                :error="errors.city"
            >
                <Input
                    id="city"
                    name="city"
                    :default-value="p.city ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="province"
                label="Provinsi"
                optional
                :error="errors.province"
            >
                <Input
                    id="province"
                    name="province"
                    :default-value="p.province ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="postal_code"
                label="Kode pos"
                optional
                :error="errors.postal_code"
            >
                <Input
                    id="postal_code"
                    name="postal_code"
                    :default-value="p.postal_code ?? ''"
                    inputmode="numeric"
                    maxlength="10"
                    :class="inputClass"
                />
            </FormField>
        </FormSection>

        <FormSection title="Kontak">
            <FormField
                id="phone"
                label="Telepon / WhatsApp"
                optional
                :error="errors.phone"
            >
                <Input
                    id="phone"
                    name="phone"
                    type="tel"
                    :default-value="p.phone ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField id="email" label="Email" optional :error="errors.email">
                <Input
                    id="email"
                    name="email"
                    type="email"
                    :default-value="p.email ?? ''"
                    :class="inputClass"
                />
            </FormField>
            <FormField
                id="website"
                label="Situs web"
                optional
                hint="Boleh tanpa https, akan dilengkapi otomatis."
                :error="errors.website"
                wide
            >
                <Input
                    id="website"
                    name="website"
                    type="text"
                    inputmode="url"
                    autocapitalize="none"
                    :default-value="p.website ?? ''"
                    placeholder="www.nama-pondok.id"
                    :class="inputClass"
                />
            </FormField>
        </FormSection>

        <div class="flex justify-end">
            <Button type="submit" :class="buttonClass" :disabled="processing">
                Simpan profil pondok
            </Button>
        </div>
    </Form>
</template>
