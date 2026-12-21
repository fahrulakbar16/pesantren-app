<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ChevronRight,
    GraduationCap,
    Info,
    UserRound,
    Wallet,
} from '@lucide/vue';
import ChildCard from '@/components/ChildCard.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { edit as profile } from '@/routes/profile';
import { diniyah, finance } from '@/routes/wali';
import type { ChildSummary } from '@/types';

defineProps<{
    guardianName: string;
    linked: boolean;
    children: ChildSummary[];
}>();

const shortcuts = [
    {
        title: 'Diniyah',
        description: 'Kelas, kehadiran ngaji, dan setoran',
        href: diniyah(),
        icon: GraduationCap,
    },
    {
        title: 'Keuangan',
        description: 'Tagihan dan riwayat pembayaran',
        href: finance(),
        icon: Wallet,
    },
    {
        title: 'Profil',
        description: 'Data akun dan ganti password',
        href: profile(),
        icon: UserRound,
    },
];
</script>

<template>
    <Head title="Portal wali santri" />

    <PortalHeader
        eyebrow="Assalamu'alaikum,"
        :title="guardianName"
        subtitle="Pantau perkembangan putra-putri Anda di pondok."
    />

    <div
        class="-mt-9 grid gap-4 px-4 md:px-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-start"
    >
        <div class="flex flex-col gap-4">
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

            <article
                v-for="child in children"
                :key="child.id"
                class="flex flex-col gap-4 rounded-2xl border bg-card p-4 shadow-sm md:p-6"
            >
                <ChildCard :child="child" />
                <Link
                    :href="diniyah({ query: { santri: child.id } })"
                    class="flex min-h-11 items-center justify-center gap-1 rounded-xl bg-sidebar-accent text-sm font-bold text-primary hover:bg-accent md:self-end md:px-6"
                >
                    Lihat riwayat ngaji
                    <ChevronRight class="size-4" aria-hidden="true" />
                </Link>
            </article>
        </div>

        <!-- Akses cepat: di HP sudah tersedia lewat navigasi bawah. -->
        <aside
            class="hidden flex-col gap-1 rounded-2xl border bg-card p-3 shadow-sm lg:flex"
            aria-label="Akses cepat"
        >
            <h2 class="px-2 pt-1 pb-2 text-[15px] font-bold">Akses cepat</h2>
            <Link
                v-for="item in shortcuts"
                :key="item.title"
                :href="item.href"
                class="flex items-center gap-3 rounded-xl p-2.5 hover:bg-accent"
            >
                <span
                    class="flex size-10 flex-none items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                >
                    <component
                        :is="item.icon"
                        class="size-5"
                        aria-hidden="true"
                    />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-bold">{{
                        item.title
                    }}</span>
                    <span class="block text-xs text-muted-foreground">{{
                        item.description
                    }}</span>
                </span>
                <ChevronRight
                    class="size-4 flex-none text-muted-foreground"
                    aria-hidden="true"
                />
            </Link>
        </aside>
    </div>
</template>
