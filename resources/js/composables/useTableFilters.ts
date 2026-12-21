import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { reactive, watch } from 'vue';

/**
 * Filter tabel yang disinkronkan ke query string.
 * Kolom `q` (pencarian) dikirim dengan jeda, kolom lain langsung.
 */
export function useTableFilters<T extends Record<string, string>>(
    initial: T,
    url: () => string,
) {
    const form = reactive({ ...initial }) as T;

    function apply() {
        const query = Object.fromEntries(
            Object.entries(form).filter(([, v]) => v !== ''),
        );

        router.get(url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    const applyDebounced = useDebounceFn(apply, 350);

    watch(
        () => form.q,
        () => applyDebounced(),
    );

    watch(() => Object.entries(form).filter(([k]) => k !== 'q'), apply, {
        deep: true,
    });

    return { form, apply };
}
