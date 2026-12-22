<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TopupForm from '@/components/finance/TopupForm.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { finance } from '@/routes/wali';

defineProps<{
    children: { id: number; name: string }[];
    bankAccount: { bank: string; number: string; holder: string } | null;
    studentId: number | null;
}>();
</script>

<template>
    <Head title="Top up uang saku" />

    <PortalHeader
        :back="finance()"
        eyebrow="Keuangan"
        title="Top up uang saku"
    />

    <div class="-mt-9 px-4 md:px-6">
        <section
            class="mx-auto max-w-lg rounded-2xl border bg-card p-4 shadow-sm md:p-6"
        >
            <TopupForm
                :children="children"
                :bank-account="bankAccount"
                :student-id="studentId"
            />
        </section>
    </div>
</template>
