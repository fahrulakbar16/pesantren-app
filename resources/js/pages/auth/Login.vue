<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { inputClass } from '@/lib/fieldClass';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Ahlan wa sahlan',
        description:
            'Masuk dengan email atau username yang diberikan admin pondok.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Masuk" />

    <div
        v-if="status"
        class="mb-4 rounded-xl bg-success-soft px-4 py-3 text-sm font-medium text-primary"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="login">Email atau username</Label>
                <Input
                    id="login"
                    type="text"
                    name="login"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="nama@contoh.com atau username"
                    :class="inputClass"
                    :aria-invalid="!!errors.login"
                />
                <InputError :message="errors.login" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                    >
                        Lupa password?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Password"
                    :class="inputClass"
                    :aria-invalid="!!errors.password"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label
                    for="remember"
                    class="flex min-h-11 items-center space-x-3 font-normal"
                >
                    <Checkbox id="remember" name="remember" :tabindex="3" />
                    <span>Ingat saya</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="h-11 w-full rounded-[10px] text-[15px] font-bold"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Masuk
            </Button>
        </div>

        <p
            class="rounded-xl bg-background px-4 py-3 text-center text-[13px] text-muted-foreground lg:bg-card"
        >
            Belum punya akun? Akun wali santri dan ustadz dibuatkan oleh admin
            pondok.
        </p>
    </Form>
</template>
