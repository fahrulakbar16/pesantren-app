<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Bell, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { dashboard } from '@/routes';
import { index as pengajian } from '@/routes/study-circles';

type Tone = 'warning' | 'danger' | 'success' | 'neutral';

type Props = {
    isSampleData: boolean;
    academicYears: string[];
    stats: {
        activeStudents: { total: number; male: number; female: number };
        billing: { month: string; amount: string; paidPercent: number };
        attendance: { percent: number; absent: number };
        permissions: { total: number; home: number; out: number };
    };
    payments: { month: string; percent: number }[];
    actions: { label: string; count: number; tone: Tone; href: string }[];
    sessions: {
        name: string;
        method: string;
        class: string;
        teacher: string;
        present: number;
        total: number;
    }[];
};

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const userName = computed(() => page.props.auth.user?.name ?? 'Admin');
const academicYear = ref(props.academicYears[0] ?? '');
const fmt = new Intl.NumberFormat('id-ID');

const toneClasses: Record<Tone, { box: string; count: string }> = {
    warning: { box: 'bg-warning', count: 'text-warning-foreground' },
    danger: { box: 'bg-danger-soft', count: 'text-destructive' },
    success: { box: 'bg-success-soft', count: 'text-primary' },
    neutral: { box: 'bg-muted', count: 'text-foreground' },
};

const methodClass = (method: string) =>
    method === 'Bin nadzor'
        ? 'bg-success-soft text-primary'
        : 'bg-muted text-sidebar-foreground';
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 px-4 py-6 md:px-9 md:py-7">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm text-muted-foreground">
                    Assalamu'alaikum, {{ userName }}
                </p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight">
                    Dashboard
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label
                    class="flex h-11 items-center gap-2 rounded-lg border bg-card px-3.5 text-sm text-muted-foreground focus-within:ring-2 focus-within:ring-ring/40"
                >
                    <Search class="size-4" aria-hidden="true" />
                    <input
                        type="search"
                        placeholder="Cari santri, NIS, wali…"
                        aria-label="Cari"
                        class="w-56 bg-transparent text-foreground outline-none placeholder:text-muted-foreground"
                    />
                </label>
                <select
                    v-model="academicYear"
                    aria-label="Tahun ajaran"
                    class="h-11 rounded-lg border bg-card px-3 text-sm"
                >
                    <option
                        v-for="year in academicYears"
                        :key="year"
                        :value="year"
                    >
                        {{ year }}
                    </option>
                </select>
                <button
                    type="button"
                    aria-label="Notifikasi"
                    class="flex size-11 items-center justify-center rounded-lg border bg-card hover:bg-accent"
                >
                    <Bell class="size-[18px]" aria-hidden="true" />
                </button>
            </div>
        </header>

        <p
            v-if="isSampleData"
            class="self-start rounded-md bg-warning px-3 py-2 text-xs text-warning-foreground"
        >
            Semua angka di layar ini adalah data contoh
        </p>

        <section
            aria-label="Ringkasan"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <div
                class="flex flex-col gap-2 rounded-2xl bg-primary p-5 text-primary-foreground"
            >
                <div class="text-sm opacity-85">Santri aktif</div>
                <div class="text-3xl font-extrabold">
                    {{ fmt.format(stats.activeStudents.total) }}
                </div>
                <div class="text-sm opacity-85">
                    Putra {{ fmt.format(stats.activeStudents.male) }} · Putri
                    {{ fmt.format(stats.activeStudents.female) }}
                </div>
            </div>
            <div class="flex flex-col gap-2 rounded-2xl border bg-card p-5">
                <div class="text-sm text-muted-foreground">
                    Tagihan {{ stats.billing.month }}
                </div>
                <div class="text-3xl font-extrabold">
                    {{ stats.billing.amount }}
                </div>
                <div
                    class="h-1.5 rounded-full bg-accent"
                    role="progressbar"
                    :aria-valuenow="stats.billing.paidPercent"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Persentase tagihan terbayar"
                >
                    <div
                        class="h-1.5 rounded-full bg-primary"
                        :style="{ width: `${stats.billing.paidPercent}%` }"
                    />
                </div>
                <div class="text-sm text-muted-foreground">
                    {{ stats.billing.paidPercent }}% sudah terbayar
                </div>
            </div>
            <div class="flex flex-col gap-2 rounded-2xl border bg-card p-5">
                <div class="text-sm text-muted-foreground">
                    Kehadiran ngaji hari ini
                </div>
                <div class="text-3xl font-extrabold">
                    {{ stats.attendance.percent }}%
                </div>
                <div class="text-sm text-muted-foreground">
                    {{ fmt.format(stats.attendance.absent) }} santri izin/alpa
                </div>
            </div>
            <div class="flex flex-col gap-2 rounded-2xl border bg-card p-5">
                <div class="text-sm text-muted-foreground">
                    Santri izin hari ini
                </div>
                <div class="text-3xl font-extrabold">
                    {{ fmt.format(stats.permissions.total) }}
                </div>
                <div class="text-sm text-muted-foreground">
                    {{ stats.permissions.home }} pulang ·
                    {{ stats.permissions.out }} keluar
                </div>
            </div>
        </section>

        <section class="flex flex-wrap gap-4">
            <div
                class="flex min-w-0 flex-[2_1_480px] flex-col gap-5 rounded-2xl border bg-card p-6"
            >
                <div class="flex items-baseline justify-between gap-4">
                    <h2 class="text-[17px] font-bold">
                        Pembayaran syahriyah, 6 bulan terakhir
                    </h2>
                    <span class="text-sm text-muted-foreground"
                        >% santri lunas</span
                    >
                </div>
                <div
                    class="flex h-[200px] items-end gap-3 border-b px-2 sm:gap-5"
                    role="img"
                    :aria-label="
                        'Persentase santri lunas: ' +
                        payments
                            .map((p) => `${p.month} ${p.percent}%`)
                            .join(', ')
                    "
                >
                    <div
                        v-for="(p, i) in payments"
                        :key="p.month"
                        class="flex h-full flex-1 flex-col items-center justify-end gap-2"
                        aria-hidden="true"
                    >
                        <span
                            class="text-xs font-semibold text-sidebar-foreground"
                            >{{ p.percent }}%</span
                        >
                        <div
                            class="w-full max-w-14 rounded-t-lg"
                            :class="
                                i === payments.length - 1
                                    ? 'bg-chart-1'
                                    : 'bg-chart-2'
                            "
                            :style="{ height: `${p.percent * 1.7}px` }"
                        />
                    </div>
                </div>
                <div class="flex gap-3 px-2 sm:gap-5" aria-hidden="true">
                    <span
                        v-for="p in payments"
                        :key="p.month"
                        class="flex-1 text-center text-xs text-muted-foreground"
                        >{{ p.month }}</span
                    >
                </div>
            </div>

            <div
                class="flex min-w-0 flex-[1_1_300px] flex-col gap-3 rounded-2xl border bg-card p-6"
            >
                <h2 class="mb-1 text-[17px] font-bold">Perlu tindakan</h2>
                <Link
                    v-for="action in actions"
                    :key="action.label"
                    :href="action.href"
                    class="flex items-center justify-between gap-3 rounded-xl p-3.5 transition hover:brightness-95"
                    :class="toneClasses[action.tone].box"
                >
                    <span class="text-sm font-semibold">{{
                        action.label
                    }}</span>
                    <span
                        class="text-lg font-extrabold"
                        :class="toneClasses[action.tone].count"
                        >{{ action.count }}</span
                    >
                </Link>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <div class="flex items-center justify-between px-6 pt-5 pb-2">
                <h2 class="text-[17px] font-bold">
                    Pengajian &amp; setoran hari ini
                </h2>
                <Link
                    :href="pengajian()"
                    class="text-sm font-semibold text-primary hover:underline"
                    >Lihat absen</Link
                >
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="w-[28%] px-4 py-3 pl-6">
                                Kitab / kegiatan
                            </th>
                            <th scope="col" class="w-[16%] px-4 py-3">
                                Metode
                            </th>
                            <th scope="col" class="w-[18%] px-4 py-3">Kelas</th>
                            <th scope="col" class="w-[20%] px-4 py-3">
                                Pengampu
                            </th>
                            <th
                                scope="col"
                                class="w-[18%] px-4 py-3 pr-6 text-right"
                            >
                                Hadir
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in sessions"
                            :key="row.name + row.class"
                            class="border-b last:border-b-0"
                        >
                            <th
                                scope="row"
                                class="px-4 py-3 pl-6 text-left font-semibold"
                            >
                                {{ row.name }}
                            </th>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-bold whitespace-nowrap"
                                    :class="methodClass(row.method)"
                                    >{{ row.method }}</span
                                >
                            </td>
                            <td class="px-4 py-3">{{ row.class }}</td>
                            <td class="px-4 py-3">{{ row.teacher }}</td>
                            <td class="px-4 py-3 pr-6 text-right font-semibold">
                                {{ fmt.format(row.present) }} /
                                {{ fmt.format(row.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
