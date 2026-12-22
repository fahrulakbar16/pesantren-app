<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowUpRight, ChevronLeft, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import PocketMoneyController from '@/actions/App/Http/Controllers/Finance/PocketMoneyController';
import TopupCard from '@/components/finance/TopupCard.vue';
import FormField from '@/components/FormField.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useInitials } from '@/composables/useInitials';
import { inputClass } from '@/lib/fieldClass';
import { dateTime, rupiah } from '@/lib/format';
import { index } from '@/routes/pocket-money';
import type { Paginated, PocketHistory, Topup } from '@/types';

const props = defineProps<{
    student: {
        id: number;
        nis: string;
        name: string;
        photo_url: string | null;
        classroom: string | null;
        room: string | null;
        guardian: string | null;
        guardianPhone: string | null;
        balance: number;
    };
    pendingTopups: Topup[];
    history: Paginated<PocketHistory>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Uang saku', href: index() }],
    },
});

const { getInitials } = useInitials();

type Mode = 'withdraw' | 'deposit' | null;
const mode = ref<Mode>(null);
const amount = ref<number | ''>('');
const open = computed({
    get: () => mode.value !== null,
    set: (v: boolean) => {
        if (!v) {
            mode.value = null;
        }
    },
});

function openDialog(m: Exclude<Mode, null>) {
    amount.value = '';
    purpose.value = '';
    mode.value = m;
}

const quickAmounts = [10_000, 20_000, 50_000, 100_000];
const purposes = ['Jajan', 'Beli kitab', 'Laundry', 'Fotokopi', 'Pulang'];
const purpose = ref('');

const overBalance = computed(
    () =>
        mode.value === 'withdraw' &&
        typeof amount.value === 'number' &&
        amount.value > props.student.balance,
);
</script>

<template>
    <Head :title="`Uang saku ${student.name}`" />

    <div class="flex flex-1 flex-col gap-5 px-4 py-6 md:px-9 md:py-7">
        <Link
            :href="index()"
            class="inline-flex min-h-11 items-center gap-1 self-start rounded-[10px] pr-3 text-sm font-semibold text-muted-foreground hover:text-foreground"
        >
            <ChevronLeft class="size-4" aria-hidden="true" /> Semua santri
        </Link>

        <section
            class="grid gap-5 rounded-2xl border bg-card p-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-center md:p-6"
        >
            <div class="flex items-center gap-4">
                <img
                    v-if="student.photo_url"
                    :src="student.photo_url"
                    alt=""
                    class="size-16 flex-none rounded-2xl object-cover"
                />
                <span
                    v-else
                    class="flex size-16 flex-none items-center justify-center rounded-2xl bg-sidebar-accent text-xl font-bold text-primary"
                    aria-hidden="true"
                    >{{ getInitials(student.name) }}</span
                >
                <div class="min-w-0">
                    <p class="text-xs text-muted-foreground">Uang saku</p>
                    <h1 class="truncate text-2xl font-extrabold">
                        {{ student.name }}
                    </h1>
                    <p class="text-[13px] text-muted-foreground">
                        NIS {{ student.nis }}
                        <template v-if="student.classroom">
                            · {{ student.classroom }}</template
                        >
                        <template v-if="student.room">
                            · {{ student.room }}</template
                        >
                        <template v-if="student.guardian">
                            · Wali: {{ student.guardian }}</template
                        >
                    </p>
                </div>
            </div>
            <div
                class="flex flex-wrap items-center gap-4 rounded-xl bg-background p-4 md:justify-end"
            >
                <div class="mr-auto md:mr-2 md:text-right">
                    <p class="text-xs text-muted-foreground">Saldo saat ini</p>
                    <p
                        class="text-2xl font-extrabold text-primary tabular-nums"
                    >
                        {{ rupiah(student.balance) }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button
                        class="h-11 rounded-[10px] px-4 font-bold"
                        :disabled="!student.balance"
                        @click="openDialog('withdraw')"
                    >
                        <ArrowUpRight aria-hidden="true" /> Catat pengambilan
                    </Button>
                    <Button
                        variant="outline"
                        class="h-11 rounded-[10px] bg-card px-4 font-semibold"
                        @click="openDialog('deposit')"
                    >
                        <Plus aria-hidden="true" /> Setor tunai
                    </Button>
                </div>
            </div>
        </section>

        <section v-if="pendingTopups.length" class="flex flex-col gap-3">
            <h2 class="text-[15px] font-bold">Top up menunggu konfirmasi</h2>
            <TopupCard
                v-for="t in pendingTopups"
                :key="t.id"
                :topup="t"
                reviewable
            />
        </section>

        <section class="overflow-hidden rounded-2xl border bg-card">
            <h2 class="border-b px-5 py-4 text-[15px] font-bold">
                Riwayat uang saku
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-xs font-semibold text-muted-foreground"
                        >
                            <th scope="col" class="px-4 py-3 pl-5">Waktu</th>
                            <th scope="col" class="px-4 py-3">Keterangan</th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Masuk
                            </th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Keluar
                            </th>
                            <th scope="col" class="px-4 py-3 text-right">
                                Saldo
                            </th>
                            <th scope="col" class="px-4 py-3 pr-5">
                                Dicatat oleh
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="h in history.data"
                            :key="h.id"
                            class="border-b last:border-b-0"
                        >
                            <td
                                class="px-4 py-3 pl-5 whitespace-nowrap text-muted-foreground"
                            >
                                {{ dateTime(h.at) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="flex items-center gap-2">
                                    <component
                                        :is="
                                            h.type === 'masuk'
                                                ? ArrowDownLeft
                                                : ArrowUpRight
                                        "
                                        class="size-4 flex-none"
                                        :class="
                                            h.type === 'masuk'
                                                ? 'text-primary'
                                                : 'text-destructive'
                                        "
                                        aria-hidden="true"
                                    />
                                    {{ h.description ?? h.typeLabel }}
                                </span>
                            </td>
                            <td
                                class="px-4 py-3 text-right font-semibold text-primary tabular-nums"
                            >
                                {{ h.type === 'masuk' ? rupiah(h.amount) : '' }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-semibold text-destructive tabular-nums"
                            >
                                {{
                                    h.type === 'keluar' ? rupiah(h.amount) : ''
                                }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-bold tabular-nums"
                            >
                                {{ rupiah(h.balanceAfter) }}
                            </td>
                            <td class="px-4 py-3 pr-5 text-muted-foreground">
                                {{ h.recordedBy ?? '–' }}
                            </td>
                        </tr>
                        <tr v-if="!history.data.length">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-muted-foreground"
                            >
                                Belum ada transaksi uang saku.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="history.last_page > 1"
                class="flex justify-end border-t px-5 py-3.5 text-[13px]"
            >
                <Pagination :links="history.links" />
            </div>
        </section>
    </div>

    <Dialog v-model:open="open">
        <DialogContent>
            <Form
                v-if="mode"
                :key="mode"
                v-bind="
                    mode === 'withdraw'
                        ? PocketMoneyController.withdraw.form(student.id)
                        : PocketMoneyController.deposit.form(student.id)
                "
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        mode === 'withdraw'
                            ? 'Catat pengambilan uang saku'
                            : 'Catat setoran tunai'
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            mode === 'withdraw'
                                ? `${student.name} mengambil uang saku di kantor. Saldo saat ini ${rupiah(student.balance)}.`
                                : `Wali menitipkan uang tunai untuk ${student.name} di kantor pondok.`
                        }}
                    </DialogDescription>
                </DialogHeader>

                <FormField
                    id="amount"
                    label="Nominal (Rp)"
                    :error="errors.amount"
                >
                    <Input
                        id="amount"
                        v-model="amount"
                        name="amount"
                        type="number"
                        inputmode="numeric"
                        min="1000"
                        step="1000"
                        required
                        :class="inputClass"
                        :aria-invalid="!!errors.amount || overBalance"
                    />
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="q in quickAmounts"
                            :key="q"
                            type="button"
                            class="min-h-9 rounded-full border px-3 text-xs font-semibold hover:bg-accent"
                            @click="amount = q"
                        >
                            {{ rupiah(q) }}
                        </button>
                    </div>
                    <p
                        v-if="overBalance"
                        class="text-sm text-destructive"
                        role="alert"
                    >
                        Melebihi saldo ({{ rupiah(student.balance) }}).
                    </p>
                </FormField>

                <FormField
                    id="description"
                    :label="mode === 'withdraw' ? 'Keperluan' : 'Keterangan'"
                    :optional="mode === 'deposit'"
                    :error="errors.description"
                >
                    <Input
                        id="description"
                        v-model="purpose"
                        name="description"
                        :required="mode === 'withdraw'"
                        maxlength="255"
                        :placeholder="
                            mode === 'withdraw'
                                ? 'mis. Jajan, beli kitab'
                                : 'Setoran tunai di kantor pondok'
                        "
                        :class="inputClass"
                    />
                    <div
                        v-if="mode === 'withdraw'"
                        class="flex flex-wrap gap-1.5"
                    >
                        <button
                            v-for="p in purposes"
                            :key="p"
                            type="button"
                            class="min-h-9 rounded-full border px-3 text-xs font-semibold hover:bg-accent"
                            @click="purpose = p"
                        >
                            {{ p }}
                        </button>
                    </div>
                </FormField>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="h-11"
                        @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        class="h-11 font-bold"
                        :disabled="processing || overBalance"
                        >Simpan</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
