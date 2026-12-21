<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import type { RouteDefinition } from '@/wayfinder';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = defineProps<{
    title: string;
    description: string;
    action: RouteDefinition<'delete'>;
}>();

const open = defineModel<boolean>('open', { default: false });
const processing = ref(false);

function confirm() {
    router.visit(props.action, {
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => {
            processing.value = false;
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ description }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="h-11">Batal</Button>
                </DialogClose>
                <Button
                    variant="destructive"
                    class="h-11"
                    :disabled="processing"
                    @click="confirm"
                    >Hapus</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
