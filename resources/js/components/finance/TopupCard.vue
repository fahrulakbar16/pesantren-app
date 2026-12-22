<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Check, ImageIcon, X } from '@lucide/vue';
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
import { formatDate } from '@/lib/date';
import { dateTime, rupiah } from '@/lib/format';
import { approve, reject } from '@/routes/pocket-money/topups';
import { show } from '@/routes/pocket-money';
import { topupBadge } from '@/types';
import type { Topup } from '@/types';

/**
 * Satu pengajuan top up. Bila `reviewable`, admin bisa menerima/menolak.
 */
const props = defineProps<{
    topup: Topup;
    reviewable?: boolean;
    showStudent?: boolean;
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
    <article
        class="flex flex-col gap-4 rounded-2xl border bg-card p-4 sm:flex-row sm:items-start md:p-5"
    >
        <a
            v-if="topup.proofUrl"
            :href="topup.proofUrl"
            target="_blank"
            rel="noopener"
            class="block size-24 flex-none overflow-hidden rounded-xl border bg-muted hover:opacity-90"
            :aria-label="`Lihat bukti transfer ${topup.senderName}`"
        >
            <img
                :src="topup.proofUrl"
                alt=""
                class="size-full object-cover"
                loading="lazy"
            />
        </a>
        <span
            v-else
            class="flex size-24 flex-none items-center justify-center rounded-xl border bg-muted text-muted-foreground"
        >
            <ImageIcon class="size-6" aria-hidden="true" />
        </span>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xl font-extrabold">
                        {{ rupiah(topup.amount) }}
                    </p>
                    <p v-if="showStudent" class="text-sm">
                        untuk
                        <Link
                            :href="show(topup.studentId)"
                            class="font-bold text-primary hover:underline"
                            >{{ topup.student }}</Link
                        >
                        <span class="text-muted-foreground">
                            · NIS {{ topup.nis }}</span
                        >
                    </p>
                </div>
                <span
                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                    :class="topupBadge[topup.status]"
                    >{{ topup.statusLabel }}</span
                >
            </div>
            <dl class="mt-2 grid gap-x-6 gap-y-1 text-[13px] sm:grid-cols-2">
                <div class="flex gap-1.5">
                    <dt class="text-muted-foreground">Pengirim:</dt>
                    <dd class="font-semibold">{{ topup.senderName }}</dd>
                </div>
                <div class="flex gap-1.5">
                    <dt class="text-muted-foreground">Tgl transfer:</dt>
                    <dd class="font-semibold">
                        {{ formatDate(topup.transferDate) }}
                    </dd>
                </div>
                <div class="flex gap-1.5">
                    <dt class="text-muted-foreground">Diajukan:</dt>
                    <dd>
                        {{ dateTime(topup.submittedAt) }}
                        <template v-if="topup.submittedBy">
                            oleh {{ topup.submittedBy }}</template
                        >
                    </dd>
                </div>
                <div v-if="topup.reviewedAt" class="flex gap-1.5">
                    <dt class="text-muted-foreground">Diperiksa:</dt>
                    <dd>
                        {{ dateTime(topup.reviewedAt) }}
                        <template v-if="topup.reviewedBy">
                            oleh {{ topup.reviewedBy }}</template
                        >
                    </dd>
                </div>
            </dl>
            <p
                v-if="topup.note"
                class="mt-2 rounded-lg bg-background px-3 py-2 text-[13px]"
            >
                “{{ topup.note }}”
            </p>
            <p
                v-if="topup.rejectionReason"
                class="mt-2 rounded-lg bg-danger-soft px-3 py-2 text-[13px] text-destructive"
            >
                Alasan ditolak: {{ topup.rejectionReason }}
            </p>

            <div
                v-if="reviewable && topup.status === 'menunggu'"
                class="mt-3 flex flex-wrap gap-2"
            >
                <Button
                    class="h-11 rounded-[10px] px-4 font-bold"
                    @click="approveOpen = true"
                >
                    <Check aria-hidden="true" /> Terima
                </Button>
                <Button
                    variant="outline"
                    class="h-11 rounded-[10px] px-4 font-semibold text-destructive hover:bg-danger-soft hover:text-destructive"
                    @click="rejectOpen = true"
                >
                    <X aria-hidden="true" /> Tolak
                </Button>
            </div>
        </div>
    </article>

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
</template>
