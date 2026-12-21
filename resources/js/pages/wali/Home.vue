<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Info } from '@lucide/vue';
import ChildCard from '@/components/ChildCard.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { diniyah } from '@/routes/wali';
import type { ChildSummary } from '@/types';

defineProps<{
    guardianName: string;
    linked: boolean;
    children: ChildSummary[];
}>();
</script>

<template>
    <Head title="Portal wali santri" />

    <PortalHeader
        eyebrow="Assalamu'alaikum,"
        :title="guardianName"
        subtitle="Pantau perkembangan putra-putri Anda di pondok."
    />

    <div class="-mt-9 flex flex-col gap-4 px-4 md:px-6">
        <div
            v-if="!linked || !children.length"
            class="flex gap-3 rounded-2xl border bg-card p-4 text-sm shadow-sm"
        >
            <Info
                class="mt-0.5 size-5 flex-none text-primary"
                aria-hidden="true"
            />
            <p>
                {{
                    linked
                        ? 'Belum ada data santri yang terhubung dengan akun Anda.'
                        : 'Akun Anda belum terhubung dengan data wali santri. Hubungi admin pondok.'
                }}
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <article
                v-for="child in children"
                :key="child.id"
                class="flex flex-col gap-4 rounded-2xl border bg-card p-4 shadow-sm md:p-5"
            >
                <ChildCard :child="child" />
                <Link
                    :href="diniyah({ query: { santri: child.id } })"
                    class="flex min-h-11 items-center justify-center gap-1 rounded-xl bg-sidebar-accent text-sm font-bold text-primary hover:bg-accent"
                >
                    Lihat riwayat ngaji
                    <ChevronRight class="size-4" aria-hidden="true" />
                </Link>
            </article>
        </div>
    </div>
</template>
