<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Globe, Mail, MapPin, Phone } from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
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
    bank_name: string | null;
    bank_account_number: string | null;
    bank_account_name: string | null;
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

// Pratinjau langsung: ikut berubah saat form diketik.
const live = reactive<Record<string, string>>(
    Object.fromEntries(
        Object.entries(p).map(([k, v]) => [k, v === null ? '' : String(v)]),
    ),
);
const logoPreview = ref<string | null>(p.logo_url);
let objectUrl: string | null = null;

function sync(event: Event) {
    const el = event.target as HTMLInputElement | HTMLTextAreaElement;

    if (!el.name) {
        return;
    }

    if (el instanceof HTMLInputElement && el.type === 'file') {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }

        const file = el.files?.[0];
        objectUrl = file ? URL.createObjectURL(file) : null;
        logoPreview.value = objectUrl ?? p.logo_url;

        return;
    }

    live[el.name] = el.value;
}

onBeforeUnmount(() => objectUrl && URL.revokeObjectURL(objectUrl));

const shortName = computed(
    () => live.short_name.trim() || live.name.trim() || 'Nama pondok',
);
const fullAddress = computed(() =>
    [
        live.address,
        live.village,
        live.district ? `Kec. ${live.district}` : '',
        live.city,
        live.province,
        live.postal_code,
    ]
        .map((v) => v.trim())
        .filter(Boolean)
        .join(', '),
);
</script>

<template>
    <Head title="Profil pondok" />

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
        <Form
            v-bind="PondokProfileController.update.form()"
            :options="{ preserveScroll: true }"
            class="flex min-w-0 flex-col gap-5"
            v-slot="{ errors, processing }"
            @input="sync"
            @change="sync"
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
                <FormField
                    id="name"
                    label="Nama pondok"
                    :error="errors.name"
                    wide
                >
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
                <FormField
                    id="email"
                    label="Email"
                    optional
                    :error="errors.email"
                >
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

            <FormSection
                title="Rekening uang saku"
                description="Ditampilkan ke wali santri saat top up uang saku."
            >
                <FormField
                    id="bank_name"
                    label="Nama bank"
                    optional
                    :error="errors.bank_name"
                >
                    <Input
                        id="bank_name"
                        name="bank_name"
                        :default-value="p.bank_name ?? ''"
                        placeholder="BSI"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="bank_account_number"
                    label="Nomor rekening"
                    optional
                    :error="errors.bank_account_number"
                >
                    <Input
                        id="bank_account_number"
                        name="bank_account_number"
                        :default-value="p.bank_account_number ?? ''"
                        inputmode="numeric"
                        :class="inputClass"
                    />
                </FormField>
                <FormField
                    id="bank_account_name"
                    label="Atas nama"
                    optional
                    hint="Kosongkan bila sama dengan nama pondok."
                    :error="errors.bank_account_name"
                    wide
                >
                    <Input
                        id="bank_account_name"
                        name="bank_account_name"
                        :default-value="p.bank_account_name ?? ''"
                        :class="inputClass"
                    />
                </FormField>
            </FormSection>

            <div class="flex justify-end">
                <Button
                    type="submit"
                    :class="buttonClass"
                    :disabled="processing"
                >
                    Simpan profil pondok
                </Button>
            </div>
        </Form>

        <!-- Pratinjau -->
        <aside
            class="flex flex-col gap-4 xl:sticky xl:top-6"
            aria-label="Pratinjau"
        >
            <section class="rounded-2xl border bg-card p-5">
                <h2 class="text-[15px] font-bold">Pratinjau</h2>
                <p class="mb-4 text-xs text-muted-foreground">
                    Berubah langsung saat Anda mengetik.
                </p>

                <p class="mb-2 text-xs font-semibold text-muted-foreground">
                    Sidebar
                </p>
                <div
                    class="flex items-center gap-3 rounded-xl border bg-sidebar p-3"
                >
                    <span
                        class="flex size-10 flex-none items-center justify-center overflow-hidden rounded-xl"
                        :class="
                            logoPreview
                                ? 'bg-white'
                                : 'bg-primary text-primary-foreground'
                        "
                    >
                        <img
                            v-if="logoPreview"
                            :src="logoPreview"
                            alt=""
                            class="size-full object-contain p-0.5"
                        />
                        <AppLogoIcon v-else class="size-[22px]" />
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span
                            class="block truncate text-[15px] font-extrabold"
                            >{{ shortName }}</span
                        >
                        <span
                            class="block truncate text-xs text-muted-foreground"
                            >{{
                                live.city
                                    ? `Sistem Informasi Pesantren · ${live.city}`
                                    : 'Sistem Informasi Pesantren'
                            }}</span
                        >
                    </span>
                </div>

                <p
                    class="mt-4 mb-2 text-xs font-semibold text-muted-foreground"
                >
                    Halaman login
                </p>
                <div
                    class="relative overflow-hidden rounded-xl bg-primary p-4 text-primary-foreground"
                >
                    <span
                        aria-hidden="true"
                        class="absolute -top-10 -right-10 size-28 rounded-full border border-white/10"
                    />
                    <div class="relative flex items-center gap-3">
                        <span
                            class="flex size-10 flex-none items-center justify-center overflow-hidden rounded-xl"
                            :class="logoPreview ? 'bg-white' : 'bg-white/15'"
                        >
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
                                alt=""
                                class="size-full object-contain p-0.5"
                            />
                            <AppLogoIcon v-else class="size-5" />
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-sm font-extrabold">{{
                                live.name.trim() || 'Nama pondok'
                            }}</span>
                            <span class="block text-xs opacity-80">{{
                                live.tagline.trim() ||
                                'Sistem Informasi Pesantren'
                            }}</span>
                        </span>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border bg-card p-5 text-sm">
                <h2 class="mb-3 text-[15px] font-bold">Kartu identitas</h2>
                <p class="font-bold">{{ live.name.trim() || 'Nama pondok' }}</p>
                <p
                    v-if="live.leader_name || live.founded_year || live.nspp"
                    class="text-xs text-muted-foreground"
                >
                    {{
                        [
                            live.leader_name
                                ? `Pengasuh: ${live.leader_name}`
                                : '',
                            live.founded_year
                                ? `Berdiri ${live.founded_year}`
                                : '',
                            live.nspp ? `NSPP ${live.nspp}` : '',
                        ]
                            .filter(Boolean)
                            .join(' · ')
                    }}
                </p>
                <ul class="mt-3 flex flex-col gap-2 text-[13px]">
                    <li class="flex gap-2">
                        <MapPin
                            class="mt-0.5 size-4 flex-none text-primary"
                            aria-hidden="true"
                        />
                        <span
                            :class="{ 'text-muted-foreground': !fullAddress }"
                            >{{ fullAddress || 'Alamat belum diisi' }}</span
                        >
                    </li>
                    <li v-if="live.phone" class="flex gap-2">
                        <Phone
                            class="mt-0.5 size-4 flex-none text-primary"
                            aria-hidden="true"
                        />
                        {{ live.phone }}
                    </li>
                    <li v-if="live.email" class="flex gap-2">
                        <Mail
                            class="mt-0.5 size-4 flex-none text-primary"
                            aria-hidden="true"
                        />
                        <span class="break-all">{{ live.email }}</span>
                    </li>
                    <li v-if="live.website" class="flex gap-2">
                        <Globe
                            class="mt-0.5 size-4 flex-none text-primary"
                            aria-hidden="true"
                        />
                        <span class="break-all">{{ live.website }}</span>
                    </li>
                </ul>
            </section>
        </aside>
    </div>
</template>
