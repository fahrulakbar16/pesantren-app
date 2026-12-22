<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NewsList from '@/components/NewsList.vue';
import Pagination from '@/components/Pagination.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { home } from '@/routes/wali';
import type { NewsItem, Paginated } from '@/types';

defineProps<{ notifications: Paginated<NewsItem> }>();
</script>

<template>
    <Head title="Kabar" />

    <PortalHeader :back="home()" eyebrow="Portal wali" title="Kabar" />

    <div class="-mt-9 px-4 md:px-6">
        <section class="rounded-2xl border bg-card p-4 shadow-sm md:p-6">
            <NewsList
                v-if="notifications.data.length"
                :items="notifications.data"
            />
            <p v-else class="py-10 text-center text-sm text-muted-foreground">
                Belum ada kabar.
            </p>
            <div
                v-if="notifications.last_page > 1"
                class="mt-3 flex justify-end border-t pt-3 text-[13px]"
            >
                <Pagination :links="notifications.links" />
            </div>
        </section>
    </div>
</template>
