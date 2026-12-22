import { computed, ref } from 'vue';

/**
 * State bersama untuk dialog tambah/ubah dan konfirmasi hapus
 * di halaman data master.
 */
export function useEditDialog<T extends { id: number }>() {
    const editing = ref<T | null>(null);
    const creating = ref(false);
    const deleting = ref<T | null>(null);

    const formOpen = computed({
        get: () => creating.value || editing.value !== null,
        set: (open: boolean) => {
            if (!open) {
                creating.value = false;
                editing.value = null;
            }
        },
    });

    const deleteOpen = computed({
        get: () => deleting.value !== null,
        set: (open: boolean) => {
            if (!open) {
                deleting.value = null;
            }
        },
    });

    return {
        editing,
        creating,
        deleting,
        formOpen,
        deleteOpen,
        openCreate: () => {
            editing.value = null;
            creating.value = true;
        },
        openEdit: (row: T) => {
            creating.value = false;
            editing.value = row;
        },
        close: () => (formOpen.value = false),
    };
}
