<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Wallet } from '@lucide/vue';
import PortalHeader from '@/components/PortalHeader.vue';

defineProps<{
    children: { id: number; name: string }[];
}>();
</script>

<template>
    <Head title="Keuangan" />

    <PortalHeader
        eyebrow="Keuangan"
        title="Tagihan & pembayaran"
        subtitle="Syahriyah, uang makan, dan riwayat pembayaran putra-putri Anda."
    />

    <div class="-mt-9 flex flex-col gap-4 px-4 md:px-6">
        <section
            class="flex flex-col items-center gap-3 rounded-2xl border bg-card px-6 py-10 text-center shadow-sm"
        >
            <span
                class="flex size-14 items-center justify-center rounded-2xl bg-sidebar-accent text-primary"
            >
                <Wallet class="size-7" aria-hidden="true" />
            </span>
            <h2 class="text-lg font-bold">Segera hadir</h2>
            <p class="max-w-sm text-sm text-muted-foreground">
                Tagihan dan riwayat pembayaran
                <template v-if="children.length">
                    untuk {{ children.map((c) => c.name).join(', ') }}
                </template>
                akan tampil di sini setelah modul keuangan pondok aktif.
                Sementara ini, hubungi bagian keuangan pondok untuk informasi
                pembayaran.
            </p>
        </section>
    </div>
</template>
