<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpenCheck, LayoutDashboard, UsersRound } from '@lucide/vue';
import PondokLogo from '@/components/PondokLogo.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const year = new Date().getFullYear();

const features = [
    {
        icon: LayoutDashboard,
        title: 'Pengurus & admin',
        text: 'Data santri, kamar, kelas diniyah, dan ustadz dalam satu tempat.',
    },
    {
        icon: BookOpenCheck,
        title: 'Ustadz',
        text: "Absen ngaji kitab dan catat setoran Al-Qur'an langsung dari HP.",
    },
    {
        icon: UsersRound,
        title: 'Wali santri',
        text: 'Pantau kehadiran ngaji dan setoran putra-putri dari rumah.',
    },
];
</script>

<template>
    <div
        class="grid min-h-svh bg-background lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
    >
        <!-- Panel identitas: header di HP, kolom kiri di PC -->
        <aside
            class="relative overflow-hidden bg-primary px-6 pt-8 pb-24 text-primary-foreground lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16"
        >
            <!-- Ornamen lingkaran -->
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0"
            >
                <span
                    class="absolute -top-24 -right-24 size-72 rounded-full border border-white/10"
                />
                <span
                    class="absolute -top-10 -right-10 size-44 rounded-full border border-white/10"
                />
                <span
                    class="absolute -bottom-32 -left-20 hidden size-96 rounded-full border border-white/10 lg:block"
                />
            </div>

            <Link
                :href="home()"
                class="relative flex items-center gap-3 lg:self-start"
            >
                <PondokLogo
                    class="size-11 rounded-xl bg-white/15"
                    icon-class="size-6"
                />
                <span class="leading-tight">
                    <span class="block text-lg font-extrabold">{{
                        page.props.pondok.name
                    }}</span>
                    <span class="text-xs opacity-80">{{
                        page.props.pondok.tagline ??
                        'Sistem Informasi Pesantren'
                    }}</span>
                </span>
            </Link>

            <div class="relative hidden max-w-lg lg:block">
                <h2 class="text-[34px] leading-tight font-extrabold">
                    Satu aplikasi untuk seluruh urusan pondok.
                </h2>
                <ul class="mt-10 flex flex-col gap-6">
                    <li v-for="f in features" :key="f.title" class="flex gap-4">
                        <span
                            class="flex size-11 flex-none items-center justify-center rounded-xl bg-white/15"
                        >
                            <component
                                :is="f.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <span>
                            <span class="block font-bold">{{ f.title }}</span>
                            <span class="text-sm opacity-80">{{ f.text }}</span>
                        </span>
                    </li>
                </ul>
            </div>

            <p class="relative hidden text-xs opacity-70 lg:block">
                © {{ year }} {{ page.props.pondok.name }}
            </p>
        </aside>

        <!-- Form -->
        <main
            class="-mt-16 flex justify-center px-4 pb-10 lg:mt-0 lg:items-center lg:p-12"
        >
            <div
                class="relative h-fit w-full max-w-md rounded-2xl border bg-card p-6 shadow-sm sm:p-8 lg:border-0 lg:bg-transparent lg:shadow-none"
            >
                <div class="mb-7">
                    <h1 class="text-2xl font-extrabold">{{ title }}</h1>
                    <p
                        v-if="description"
                        class="mt-1.5 text-sm text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </main>
    </div>
</template>
