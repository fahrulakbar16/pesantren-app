<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { buttonClass, cardClass, inputClass } from '@/lib/fieldClass';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Profil" />

    <div :class="cardClass">
        <Heading
            variant="small"
            title="Profil"
            description="Ubah nama dan alamat email akun Anda."
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nama</Label>
                <Input
                    id="name"
                    class="block w-full"
                    :class="inputClass"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Nama lengkap"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">
                    Alamat email
                    <span
                        v-if="!page.props.auth.isAdmin"
                        class="text-xs font-normal text-muted-foreground"
                        >(opsional)</span
                    >
                </Label>
                <Input
                    id="email"
                    type="email"
                    class="block w-full"
                    :class="inputClass"
                    name="email"
                    :default-value="user.email ?? ''"
                    :required="page.props.auth.isAdmin"
                    autocomplete="email"
                    placeholder="nama@contoh.com"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div
                v-if="
                    page.props.mustVerifyEmail &&
                    user.email &&
                    !user.email_verified_at
                "
            >
                <p class="-mt-4 text-sm text-muted-foreground">
                    Alamat email Anda belum diverifikasi.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Kirim ulang email verifikasi.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-primary"
                >
                    Link verifikasi baru sudah dikirim ke email Anda.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-profile-button"
                    :class="buttonClass"
                    >Simpan</Button
                >
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
