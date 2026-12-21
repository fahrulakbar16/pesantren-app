<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import SettingsTabs from '@/components/SettingsTabs.vue';

const page = usePage();
</script>

<template>
    <div
        class="flex flex-1 flex-col gap-5 px-4 py-6"
        :class="page.props.auth.isAdmin ? 'md:px-9 md:py-7' : 'md:px-0'"
    >
        <PageHeader
            :eyebrow="page.props.auth.isAdmin ? 'Pengaturan' : 'Akun'"
            title="Akun saya"
        />
        <SettingsTabs />
        <div class="flex max-w-3xl flex-col gap-5">
            <slot />
        </div>
    </div>
</template>
