import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Tandai menu aktif untuk semua URL yang diawali path ini. */
    activePrefix?: string | string[];
    /** Angka kecil di kanan menu, mis. jumlah yang menunggu konfirmasi. */
    badge?: number;
};

export type NavGroup = {
    /** Label kelompok; kosongkan untuk kelompok paling atas (Dashboard). */
    label?: string;
    items: NavItem[];
};
