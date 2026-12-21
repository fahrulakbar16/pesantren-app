<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { cardClass } from '@/lib/fieldClass';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tampilan',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Tampilan" />

    <div :class="cardClass">
        <Heading
            variant="small"
            title="Tampilan"
            description="Pilih mode terang, gelap, atau ikuti pengaturan perangkat."
        />
        <AppearanceTabs />
    </div>
</template>
