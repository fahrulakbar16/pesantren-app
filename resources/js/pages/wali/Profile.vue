<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronRight, KeyRound, LogOut, Phone } from '@lucide/vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { useInitials } from '@/composables/useInitials';
import { logout } from '@/routes';
import { edit as security } from '@/routes/security';

type Child = {
    id: number;
    name: string;
    photo_url: string | null;
    nis: string;
    nisn: string | null;
    gender: string;
    birth: string | null;
    address: string | null;
    classroom: string | null;
    room: string | null;
    entry_date: string | null;
    status: string;
};

defineProps<{
    children: Child[];
    guardian: {
        name: string;
        relationship: string;
        phone: string | null;
        address: string | null;
    } | null;
    username: string | null;
}>();

const { getInitials } = useInitials();

const rows = (c: Child) =>
    [
        ['NIS', c.nis],
        ['NISN', c.nisn],
        ['Kelas diniyah', c.classroom],
        ['Kamar', c.room],
        ['Tempat, tgl lahir', c.birth],
        ['Masuk pondok', c.entry_date],
        ['Alamat', c.address],
    ].filter((r): r is [string, string] => !!r[1]);
</script>

<template>
    <Head title="Profil" />

    <PortalHeader eyebrow="Profil" title="Profil santri" />

    <div
        class="-mt-9 grid gap-4 px-4 md:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start"
    >
        <div class="flex min-w-0 flex-col gap-4">
            <p
                v-if="!children.length"
                class="rounded-2xl border bg-card p-6 text-center text-sm text-muted-foreground shadow-sm"
            >
                Belum ada data santri yang terhubung dengan akun Anda.
            </p>

            <article
                v-for="c in children"
                :key="c.id"
                class="rounded-2xl border bg-card p-4 shadow-sm md:p-6"
            >
                <div class="flex items-center gap-4">
                    <img
                        v-if="c.photo_url"
                        :src="c.photo_url"
                        alt=""
                        class="size-20 flex-none rounded-2xl object-cover"
                    />
                    <span
                        v-else
                        class="flex size-20 flex-none items-center justify-center rounded-2xl bg-sidebar-accent text-2xl font-bold text-primary"
                        aria-hidden="true"
                        >{{ getInitials(c.name) }}</span
                    >
                    <div class="min-w-0">
                        <h2 class="text-lg leading-tight font-extrabold">
                            {{ c.name }}
                        </h2>
                        <p class="mt-1 flex flex-wrap gap-1.5">
                            <span
                                class="rounded-full bg-success-soft px-2.5 py-0.5 text-xs font-semibold text-primary"
                                >{{ c.status }}</span
                            >
                            <span
                                class="rounded-full bg-background px-2.5 py-0.5 text-xs font-semibold"
                                >Santri {{ c.gender.toLowerCase() }}</span
                            >
                        </p>
                    </div>
                </div>

                <dl
                    class="mt-4 grid grid-cols-1 gap-x-6 divide-y sm:grid-cols-2 sm:divide-y-0"
                >
                    <div
                        v-for="[label, value] in rows(c)"
                        :key="label"
                        class="flex justify-between gap-4 py-2.5 sm:block sm:border-b"
                        :class="{ 'sm:col-span-2': label === 'Alamat' }"
                    >
                        <dt class="text-[13px] text-muted-foreground">
                            {{ label }}
                        </dt>
                        <dd
                            class="text-right text-sm font-semibold sm:text-left"
                        >
                            {{ value }}
                        </dd>
                    </div>
                </dl>
            </article>
        </div>

        <div class="flex flex-col gap-4">
            <section
                v-if="guardian"
                class="rounded-2xl border bg-card p-4 md:p-5"
            >
                <h2 class="text-[15px] font-bold">Data wali</h2>
                <p class="mt-2 font-semibold">{{ guardian.name }}</p>
                <p class="text-[13px] text-muted-foreground">
                    {{ guardian.relationship }}
                    <template v-if="username"> · @{{ username }}</template>
                </p>
                <p
                    v-if="guardian.phone"
                    class="mt-2 flex items-center gap-2 text-sm"
                >
                    <Phone
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ guardian.phone }}
                </p>
                <p
                    v-if="guardian.address"
                    class="mt-1 text-[13px] text-muted-foreground"
                >
                    {{ guardian.address }}
                </p>
                <p class="mt-3 text-xs text-muted-foreground">
                    Ada data yang salah? Hubungi admin pondok untuk
                    memperbaikinya.
                </p>
            </section>

            <Link
                :href="security()"
                class="flex min-h-12 items-center gap-3 rounded-2xl border bg-card px-4 text-sm font-semibold hover:bg-accent"
            >
                <KeyRound
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                <span class="flex-1">Ganti password</span>
                <ChevronRight
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
            </Link>

            <Link
                :href="logout()"
                as="button"
                class="flex h-12 items-center justify-center gap-2 rounded-2xl border bg-card text-sm font-bold text-destructive hover:bg-danger-soft"
                data-test="logout-button"
                @click="router.flushAll()"
            >
                <LogOut class="size-4" aria-hidden="true" />
                Keluar
            </Link>
        </div>
    </div>
</template>
