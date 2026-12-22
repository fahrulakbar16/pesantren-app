<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { GraduationCap, House, LogOut, UserRound, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import PondokLogo from '@/components/PondokLogo.vue';
import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { logout } from '@/routes';
import { edit as profile } from '@/routes/profile';
import { home as ustadzHome } from '@/routes/ustadz';
import {
    diniyah,
    finance,
    home as waliHome,
    profile as waliProfile,
} from '@/routes/wali';

/**
 * Tata letak aplikasi ustadz & wali santri: ramah HP (navigasi bawah),
 * dan di PC menjadi kolom tengah dengan bilah atas.
 */
const page = usePage();
const { currentUrl } = useCurrentUrl();

const isUstadz = computed(() => page.props.auth.role === 'ustadz');
const home = computed(() => (isUstadz.value ? ustadzHome() : waliHome()));

const startsWith = (prefix: string) => currentUrl.value.startsWith(prefix);

// Wali: Beranda, Keuangan, Diniyah, Profil. Ustadz: Beranda, Profil.
const nav = computed(() => [
    {
        title: 'Beranda',
        href: home.value,
        icon: House,
        active: isUstadz.value
            ? startsWith(home.value.url)
            : currentUrl.value === home.value.url,
    },
    ...(isUstadz.value
        ? []
        : [
              {
                  title: 'Keuangan',
                  href: finance(),
                  icon: Wallet,
                  active: startsWith(finance.url()),
              },
              {
                  title: 'Diniyah',
                  href: diniyah(),
                  icon: GraduationCap,
                  active: startsWith(diniyah.url()),
              },
          ]),
    {
        title: 'Profil',
        // Wali: profil santri; ustadz: pengaturan akun.
        href: isUstadz.value ? profile() : waliProfile(),
        icon: UserRound,
        active: startsWith('/settings') || startsWith(waliProfile.url()),
    },
]);

function signOut() {
    router.flushAll();
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <!-- Bilah atas: hanya di layar lebar -->
        <header class="hidden border-b bg-card md:block">
            <div
                class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-6"
            >
                <Link :href="home" class="flex items-center gap-3">
                    <PondokLogo
                        class="size-9 rounded-lg bg-primary text-primary-foreground"
                        icon-class="size-5"
                    />
                    <span class="leading-tight">
                        <span class="block text-[15px] font-extrabold">{{
                            page.props.pondok.shortName
                        }}</span>
                        <span class="text-xs text-muted-foreground">{{
                            isUstadz ? 'Aplikasi Ustadz' : 'Portal Wali Santri'
                        }}</span>
                    </span>
                </Link>
                <nav class="flex items-center gap-1" aria-label="Menu utama">
                    <Link
                        v-for="item in nav"
                        :key="item.title"
                        :href="item.href"
                        :aria-current="item.active ? 'page' : undefined"
                        class="flex h-10 items-center gap-2 rounded-[10px] px-3.5 text-sm font-semibold transition"
                        :class="
                            item.active
                                ? 'bg-sidebar-accent text-primary'
                                : 'text-sidebar-foreground hover:bg-accent'
                        "
                    >
                        <component
                            :is="item.icon"
                            class="size-4"
                            aria-hidden="true"
                        />
                        {{ item.title }}
                    </Link>
                    <Link
                        :href="logout()"
                        as="button"
                        class="flex h-10 items-center gap-2 rounded-[10px] px-3.5 text-sm font-semibold text-sidebar-foreground hover:bg-accent"
                        data-test="logout-button"
                        @click="signOut"
                    >
                        <LogOut class="size-4" aria-hidden="true" />
                        Keluar
                    </Link>
                </nav>
            </div>
        </header>

        <main
            class="mx-auto w-full max-w-md min-w-0 flex-1 overflow-x-clip pb-24 md:max-w-5xl md:px-6 md:pt-6 md:pb-10"
        >
            <slot />
        </main>

        <!-- Navigasi bawah: hanya di HP -->
        <nav
            class="fixed inset-x-0 bottom-0 z-20 flex border-t bg-card px-2 pt-2 pb-[max(env(safe-area-inset-bottom),12px)] md:hidden"
            aria-label="Navigasi bawah"
        >
            <Link
                v-for="item in nav"
                :key="item.title"
                :href="item.href"
                :aria-current="item.active ? 'page' : undefined"
                class="flex min-h-11 flex-1 flex-col items-center justify-center gap-1 text-[11px] font-semibold"
                :class="item.active ? 'text-primary' : 'text-muted-foreground'"
            >
                <component
                    :is="item.icon"
                    class="size-[22px]"
                    aria-hidden="true"
                />
                {{ item.title }}
            </Link>
        </nav>

        <Toaster />
    </div>
</template>
