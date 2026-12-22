<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { rupiah } from '@/lib/format';
import { approve, reject } from '@/routes/pocket-money/topups';
import type { Topup } from '@/types';

/**
 * Tombol Terima/Tolak beserta dialog konfirmasinya.
 */
const props = defineProps<{
    topup: Topup;
    compact?: boolean;
}>();

const approveOpen = ref(false);
const rejectOpen = ref(false);
const reason = ref('');
const error = ref<string | undefined>();
const processing = ref(false);

function doApprove() {
    router.visit(approve(props.topup.id), {
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => {
            processing.value = false;
            approveOpen.value = false;
        },
    });
}

function doReject() {
    router.visit(reject(props.topup.id), {
        data: { reason: reason.value },
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onError: (errors) => (error.value = errors.reason),
        onSuccess: () => {
            rejectOpen.value = false;
            reason.value = '';
            error.value = undefined;
        },
        onFinish: () => (processing.value = false),
    });
}

const reasons = [
    'Nominal tidak sesuai bukti transfer',
    'Dana belum masuk ke rekening pondok',
    'Bukti transfer tidak jelas',
];
</script>

<template>
    <!-- Satu elemen akar agar class dari induk (mis. mt-3) diterapkan. -->
    <div>
        <div class="flex flex-wrap gap-2" :class="{ 'justify-end': compact }">
            <Button
                class="rounded-[10px] font-bold"
                :class="compact ? 'h-10 px-3' : 'h-11 px-4'"
                @click="approveOpen = true"
            >
                <Check aria-hidden="true" /> Terima
            </Button>
            <Button
                variant="outline"
                class="rounded-[10px] font-semibold text-destructive hover:bg-danger-soft hover:text-destructive"
                :class="compact ? 'h-10 px-3' : 'h-11 px-4'"
                @click="rejectOpen = true"
            >
                <X aria-hidden="true" /> Tolak
            </Button>
        </div>

        <Dialog v-model:open="approveOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle
                        >Terima top up {{ rupiah(topup.amount) }}?</DialogTitle
                    >
                    <DialogDescription>
                        Pastikan dana dari {{ topup.senderName }} sudah masuk ke
                        rekening pondok. Saldo {{ topup.student }} akan langsung
                        bertambah.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="outline" class="h-11">Batal</Button>
                    </DialogClose>
                    <Button
                        class="h-11 font-bold"
                        :disabled="processing"
                        @click="doApprove"
                        >Ya, terima</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="rejectOpen">
            <DialogContent>
                <form class="grid gap-4" @submit.prevent="doReject">
                    <DialogHeader>
                        <DialogTitle>Tolak top up?</DialogTitle>
                        <DialogDescription>
                            Alasan akan terlihat oleh wali santri.
                        </DialogDescription>
                    </DialogHeader>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="r in reasons"
                            :key="r"
                            type="button"
                            class="min-h-9 rounded-full border px-3 text-xs font-semibold hover:bg-accent"
                            @click="reason = r"
                        >
                            {{ r }}
                        </button>
                    </div>
                    <label class="grid gap-2 text-sm font-semibold">
                        Alasan
                        <textarea
                            v-model="reason"
                            rows="3"
                            required
                            maxlength="255"
                            class="rounded-[10px] border border-input bg-card px-3 py-2 text-sm font-normal"
                            :aria-invalid="!!error"
                        />
                    </label>
                    <InputError :message="error" />
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="outline" class="h-11"
                                >Batal</Button
                            >
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            class="h-11 font-bold"
                            :disabled="processing || !reason.trim()"
                            >Tolak top up</Button
                        >
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
