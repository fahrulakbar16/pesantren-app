<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BarChart3,
    Bell,
    BookOpen,
    ClipboardPen,
    CreditCard,
    Info,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import PortalHeader from '@/components/PortalHeader.vue';
import { useInitials } from '@/composables/useInitials';
import { formatDate } from '@/lib/date';
import { diniyah, finance } from '@/routes/wali';
import { gradeBadge } from '@/types';
import type { ChildSummary } from '@/types';

type Child = ChildSummary & {
    finance: {
        pocketMoney: number;
        tuitionMonth: string;
        tuitionPaid: boolean;
    };
};

const props = defineProps<{
    guardianName: string;
    linked: boolean;
    children: Child[];
    news: {
        id: number;
        title: string;
        time: string;
        tone: 'success' | 'warning';
    }[];
    isSampleData: boolean;
}>();

const { getInitials } = useInitials();

const rupiah = (value: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

const firstChild = props.children[0];

const soon = (feature: string) =>
    toast.info(`${feature} segera hadir`, {
        description: 'Fitur ini sedang disiapkan oleh pondok.',
    });

const isToday = (date: string) =>
    date === new Date().toLocaleDateString('sv-SE');

const shortcuts = [
    {
        title: 'Ngaji',
        icon: BookOpen,
        href: firstChild
            ? diniyah({ query: { santri: firstChild.id } })
            : diniyah(),
    },
    { title: 'Nilai', icon: BarChart3, action: () => soon('Nilai diniyah') },
    { title: 'Tagihan', icon: CreditCard, href: finance() },
    {
        title: 'Ajukan izin',
        icon: ClipboardPen,
        action: () => soon('Pengajuan izin'),
    },
];
</script>

<template>
    <Head title="Portal wali santri" />

    <PortalHeader eyebrow="Assalamu'alaikum," :title="guardianName">
        <template #action>
            <a
                href="#kabar"
                aria-label="Kabar terbaru"
                class="relative flex size-11 flex-none items-center justify-center rounded-xl bg-white/15 hover:bg-white/25"
            >
                <Bell class="size-5" aria-hidden="true" />
                <span
                    v-if="news.length"
                    class="absolute top-2.5 right-2.5 size-2 rounded-full bg-amber-400 ring-2 ring-primary"
                />
            </a>
        </template>
    </PortalHeader>

    <div
        class="-mt-9 grid gap-4 px-4 md:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start"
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

            <!-- Kartu anak: identitas, saldo uang saku, syahriyah -->
            <article
                v-for="child in children"
                :key="child.id"
                class="rounded-2xl border bg-card p-4 shadow-sm md:p-5"
            >
                <div class="@container">
                    <div class="grid gap-4 @xl:grid-cols-2 @xl:items-center">
                        <div class="flex items-center gap-3.5">
                            <img
                                v-if="child.photo_url"
                                :src="child.photo_url"
                                alt=""
                                class="size-12 flex-none rounded-full object-cover"
                            />
                            <span
                                v-else
                                class="flex size-12 flex-none items-center justify-center rounded-full bg-sidebar-accent text-base font-bold text-primary"
                                aria-hidden="true"
                                >{{ getInitials(child.name) }}</span
                            >
                            <div class="min-w-0 text-[13px] leading-snug">
                                <h2 class="truncate text-base font-bold">
                                    {{ child.name }}
                                </h2>
                                <p class="text-muted-foreground">
                                    Kelas Diniyah
                                    <strong class="text-primary">{{
                                        child.classroom ?? '–'
                                    }}</strong>
                                </p>
                                <p class="text-muted-foreground">
                                    Kamar {{ child.room ?? '–' }}
                                </p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="rounded-xl bg-background p-3">
                                <p class="text-xs text-muted-foreground">
                                    Saldo uang saku
                                </p>
                                <p class="text-lg font-extrabold">
                                    {{ rupiah(child.finance.pocketMoney) }}
                                </p>
                            </div>
                            <div
                                class="rounded-xl p-3"
                                :class="
                                    child.finance.tuitionPaid
                                        ? 'bg-sidebar-accent'
                                        : 'bg-warning'
                                "
                            >
                                <p class="text-xs text-muted-foreground">
                                    Syahriyah {{ child.finance.tuitionMonth }}
                                </p>
                                <p
                                    class="text-lg font-extrabold"
                                    :class="
                                        child.finance.tuitionPaid
                                            ? 'text-primary'
                                            : 'text-warning-foreground'
                                    "
                                >
                                    {{
                                        child.finance.tuitionPaid
                                            ? 'Lunas'
                                            : 'Belum lunas'
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <p
                    v-if="isSampleData"
                    class="mt-3 text-[11px] text-muted-foreground"
                >
                    Saldo &amp; syahriyah masih data contoh — modul keuangan
                    belum aktif.
                </p>
            </article>

            <!-- Akses cepat -->
            <nav
                v-if="children.length"
                aria-label="Akses cepat"
                class="grid grid-cols-4 gap-2 rounded-2xl border bg-card p-4 shadow-sm"
            >
                <template v-for="item in shortcuts" :key="item.title">
                    <component
                        :is="item.href ? Link : 'button'"
                        v-bind="
                            item.href ? { href: item.href } : { type: 'button' }
                        "
                        class="flex flex-col items-center gap-2 rounded-xl py-1 text-[13px] font-semibold hover:text-primary"
                        @click="item.action?.()"
                    >
                        <span
                            class="flex size-12 items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                        >
                            <component
                                :is="item.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        {{ item.title }}
                    </component>
                </template>
            </nav>

            <!-- Ngaji per anak -->
            <section
                v-for="child in children"
                :key="`ngaji-${child.id}`"
                class="rounded-2xl border bg-card p-4 shadow-sm md:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold">
                        Ngaji<template v-if="children.length > 1">
                            · {{ child.name }}</template
                        >
                    </h2>
                    <Link
                        :href="diniyah({ query: { santri: child.id } })"
                        class="flex min-h-11 items-center rounded-[10px] px-2 text-[13px] font-semibold text-primary hover:bg-accent"
                        >Riwayat</Link
                    >
                </div>
                <p class="text-[13px] text-muted-foreground">
                    <template v-if="child.attendance.percent !== null">
                        Kehadiran ngaji bulan ini
                        {{ child.attendance.percent }}% ·
                        {{ child.attendance.excused }} kali izin
                        <template v-if="child.attendance.absent">
                            · {{ child.attendance.absent }} kali alpa</template
                        >
                    </template>
                    <template v-else>Belum ada absen ngaji bulan ini.</template>
                </p>
                <div
                    class="mt-3 flex items-center justify-between gap-3 border-t pt-3"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-bold">Setoran Al-Qur'an</p>
                        <p class="truncate text-[13px] text-muted-foreground">
                            <template v-if="child.lastRecitation">
                                {{ child.lastRecitation.summary }} ·
                                {{
                                    isToday(child.lastRecitation.date)
                                        ? 'hari ini'
                                        : formatDate(child.lastRecitation.date)
                                }}
                            </template>
                            <template v-else>Belum ada setoran</template>
                        </p>
                    </div>
                    <span
                        v-if="child.lastRecitation"
                        class="flex-none rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="gradeBadge[child.lastRecitation.grade]"
                        >{{ child.lastRecitation.gradeLabel }}</span
                    >
                </div>
            </section>
        </div>

        <!-- Kabar terbaru -->
        <section
            id="kabar"
            class="scroll-mt-6 rounded-2xl border bg-card p-4 shadow-sm md:p-5"
        >
            <h2 class="mb-3 text-base font-bold">Kabar terbaru</h2>
            <ul class="flex flex-col gap-3.5">
                <li v-for="n in news" :key="n.id" class="flex gap-3">
                    <span
                        class="mt-1.5 size-2 flex-none rounded-full"
                        :class="
                            n.tone === 'success' ? 'bg-primary' : 'bg-amber-600'
                        "
                        aria-hidden="true"
                    />
                    <div>
                        <p class="text-sm">{{ n.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ n.time }}
                        </p>
                    </div>
                </li>
            </ul>
            <p
                v-if="isSampleData"
                class="mt-3 text-[11px] text-muted-foreground"
            >
                Kabar masih data contoh.
            </p>
        </section>
    </div>
</template>
