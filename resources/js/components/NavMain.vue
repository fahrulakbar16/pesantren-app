<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavGroup, NavItem } from '@/types';

defineProps<{
    groups: NavGroup[];
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();

function isActive(item: NavItem): boolean {
    const prefixes = item.activePrefix ?? item.href;

    return Array.isArray(prefixes)
        ? prefixes.some((p) => isCurrentOrParentUrl(p))
        : isCurrentOrParentUrl(prefixes);
}
</script>

<template>
    <nav aria-label="Menu utama" class="flex flex-col">
        <SidebarGroup
            v-for="(group, i) in groups"
            :key="group.label ?? i"
            class="px-4 pt-4 pb-0 group-data-[collapsible=icon]:px-2 first:pt-6 last:pb-4"
        >
            <SidebarGroupLabel
                v-if="group.label"
                class="h-7 px-3.5 text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                >{{ group.label }}</SidebarGroupLabel
            >
            <SidebarMenu class="gap-0.5">
                <SidebarMenuItem v-for="item in group.items" :key="item.title">
                    <SidebarMenuButton
                        as-child
                        :is-active="isActive(item)"
                        :tooltip="item.title"
                        class="h-10 gap-3 rounded-[10px] px-3.5 font-medium text-sidebar-foreground hover:bg-accent hover:text-foreground data-[active=true]:font-bold data-[active=true]:hover:bg-sidebar-accent data-[active=true]:hover:text-sidebar-accent-foreground"
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                            <span
                                v-if="item.badge"
                                class="ml-auto rounded-full bg-warning px-2 py-0.5 text-[11px] font-bold text-warning-foreground group-data-[collapsible=icon]:hidden"
                                :aria-label="`${item.badge} menunggu`"
                                >{{ item.badge }}</span
                            >
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>
    </nav>
</template>
