<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import SettingsTabs from '@/components/SettingsTabs.vue';
</script>

<template>
    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <PageHeader eyebrow="Pengaturan" title="Akun saya" />
        <SettingsTabs />
        <div class="flex max-w-3xl flex-col gap-5">
            <slot />
        </div>
    </div>
</template>
