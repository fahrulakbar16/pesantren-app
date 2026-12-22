<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    ArrowDownLeft,
    ArrowUpRight,
    Check,
    Copy,
    Landmark,
    Upload,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PortalHeader from '@/components/PortalHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/date';
import { inputClass } from '@/lib/fieldClass';
import { dateTime, rupiah } from '@/lib/format';
import { store } from '@/routes/wali/topups';
import { topupBadge } from '@/types';
import type { PocketHistory, Topup } from '@/types';

const props = defineProps<{
    children: {
        id: number;
        name: string;
        classroom: string | null;
        balance: number;
    }[];
    topups: Topup[];
    history: PocketHistory[];
    bankAccount: { bank: string; number: string; holder: string } | null;
}>();

const studentId = ref(String(props.children[0]?.id ?? ''));
const amount = ref<number | ''>('');
const today = new Date().toLocaleDateString('sv-SE');
const quickAmounts = [50_000, 100_000, 200_000, 500_000];

const proofPreview = ref<string | null>(null);
function onProof(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (proofPreview.value) {
        URL.revokeObjectURL(proofPreview.value);
    }

    proofPreview.value = file ? URL.createObjectURL(file) : null;
}
onBeforeUnmount(
    () => proofPreview.value && URL.revokeObjectURL(proofPreview.value),
);

const copied = ref(false);
async function copyNumber() {
    if (!props.bankAccount) {
        return;
    }

    await navigator.clipboard?.writeText(props.bankAccount.number);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}

const multiple = computed(() => props.children.length > 1);

function resetForm() {
    amount.value = '';

    if (proofPreview.value) {
        URL.revokeObjectURL(proofPreview.value);
        proofPreview.value = null;
    }
}
</script>

<template>
    <Head title="Keuangan" />

    <PortalHeader
        eyebrow="Keuangan"
        title="Uang saku"
        subtitle="Top up uang saku, lalu santri mengambilnya di kantor pondok."
    />

    <div
        class="-mt-9 grid gap-4 px-4 md:px-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start"
    >
        <div class="flex min-w-0 flex-col gap-4">
            <p
                v-if="!children.length"
                class="rounded-2xl border bg-card p-6 text-center text-sm text-muted-foreground shadow-sm"
            >
                Belum ada data santri yang terhubung dengan akun Anda.
            </p>

            <!-- Saldo tiap anak -->
            <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <article
                    v-for="c in children"
                    :key="c.id"
                    class="rounded-2xl border bg-card p-4 shadow-sm md:p-5"
                >
                    <p class="truncate text-sm font-bold">{{ c.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ c.classroom ?? 'Santri' }}
                    </p>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Saldo uang saku
                    </p>
                    <p
                        class="text-2xl font-extrabold text-primary tabular-nums"
                    >
                        {{ rupiah(c.balance) }}
                    </p>
                </article>
            </div>

            <!-- Status pengajuan -->
            <section
                v-if="topups.length"
                class="rounded-2xl border bg-card p-4 md:p-5"
            >
                <h2 class="mb-3 text-[15px] font-bold">Pengajuan top up</h2>
                <ul class="divide-y">
                    <li
                        v-for="t in topups"
                        :key="t.id"
                        class="flex items-start justify-between gap-3 py-3"
                    >
                        <div class="min-w-0">
                            <p class="font-bold tabular-nums">
                                {{ rupiah(t.amount) }}
                                <span
                                    v-if="multiple"
                                    class="font-normal text-muted-foreground"
                                    >· {{ t.student }}</span
                                >
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Transfer {{ formatDate(t.transferDate) }} a.n.
                                {{ t.senderName }}
                            </p>
                            <p
                                v-if="t.rejectionReason"
                                class="mt-1 text-xs text-destructive"
                            >
                                Ditolak: {{ t.rejectionReason }}
                            </p>
                        </div>
                        <span
                            class="flex-none rounded-full px-2.5 py-1 text-xs font-semibold"
                            :class="topupBadge[t.status]"
                            >{{ t.statusLabel }}</span
                        >
                    </li>
                </ul>
            </section>

            <!-- Riwayat -->
            <section class="rounded-2xl border bg-card p-4 md:p-5">
                <h2 class="mb-1 text-[15px] font-bold">Riwayat uang saku</h2>
                <p class="mb-3 text-xs text-muted-foreground">
                    Uang masuk dari top up dan setiap pengambilan oleh santri.
                </p>
                <p
                    v-if="!history.length"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada transaksi.
                </p>
                <ul class="divide-y">
                    <li
                        v-for="h in history"
                        :key="h.id"
                        class="flex items-center gap-3 py-3"
                    >
                        <span
                            class="flex size-10 flex-none items-center justify-center rounded-xl"
                            :class="
                                h.type === 'masuk'
                                    ? 'bg-success-soft text-primary'
                                    : 'bg-danger-soft text-destructive'
                            "
                        >
                            <component
                                :is="
                                    h.type === 'masuk'
                                        ? ArrowDownLeft
                                        : ArrowUpRight
                                "
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">
                                {{ h.description ?? h.typeLabel }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ dateTime(h.at) }}
                                <template v-if="multiple && h.student">
                                    · {{ h.student }}</template
                                >
                            </p>
                        </div>
                        <div class="flex-none text-right">
                            <p
                                class="text-sm font-bold tabular-nums"
                                :class="
                                    h.type === 'masuk'
                                        ? 'text-primary'
                                        : 'text-destructive'
                                "
                            >
                                {{ h.type === 'masuk' ? '+' : '−'
                                }}{{ rupiah(h.amount) }}
                            </p>
                            <p
                                class="text-[11px] text-muted-foreground tabular-nums"
                            >
                                Saldo {{ rupiah(h.balanceAfter) }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <!-- Form top up -->
        <section
            v-if="children.length"
            class="rounded-2xl border bg-card p-4 shadow-sm md:p-5 lg:sticky lg:top-6"
            aria-labelledby="topup-title"
        >
            <h2 id="topup-title" class="text-[15px] font-bold">
                Top up uang saku
            </h2>
            <p class="mb-4 text-xs text-muted-foreground">
                Transfer dulu, lalu kirim buktinya. Saldo bertambah setelah
                dikonfirmasi admin pondok.
            </p>

            <div
                v-if="bankAccount"
                class="mb-4 flex items-center gap-3 rounded-xl bg-background p-3.5"
            >
                <span
                    class="flex size-10 flex-none items-center justify-center rounded-xl bg-sidebar-accent text-primary"
                >
                    <Landmark class="size-5" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-muted-foreground">
                        Transfer ke {{ bankAccount.bank }}
                    </p>
                    <p class="font-extrabold tracking-wide tabular-nums">
                        {{ bankAccount.number }}
                    </p>
                    <p class="truncate text-xs text-muted-foreground">
                        a.n. {{ bankAccount.holder }}
                    </p>
                </div>
                <button
                    type="button"
                    class="flex size-11 flex-none items-center justify-center rounded-xl hover:bg-accent"
                    :aria-label="
                        copied
                            ? 'Nomor rekening tersalin'
                            : 'Salin nomor rekening'
                    "
                    @click="copyNumber"
                >
                    <Check
                        v-if="copied"
                        class="size-4 text-primary"
                        aria-hidden="true"
                    />
                    <Copy v-else class="size-4" aria-hidden="true" />
                </button>
            </div>
            <p
                v-else
                class="mb-4 rounded-xl bg-warning px-3.5 py-3 text-xs text-warning-foreground"
            >
                Rekening pondok belum diatur. Tanyakan nomor rekening ke admin
                pondok sebelum transfer.
            </p>

            <Form
                v-bind="store.form()"
                class="grid gap-4"
                :options="{ preserveScroll: true }"
                reset-on-success
                v-slot="{ errors, processing }"
                @success="resetForm"
            >
                <FormField
                    v-if="multiple"
                    id="student_id"
                    label="Untuk"
                    :error="errors.student_id"
                >
                    <NativeSelect
                        id="student_id"
                        v-model="studentId"
                        name="student_id"
                    >
                        <option
                            v-for="c in children"
                            :key="c.id"
                            :value="String(c.id)"
                        >
                            {{ c.name }}
                        </option>
                    </NativeSelect>
                </FormField>
                <input
                    v-else
                    type="hidden"
                    name="student_id"
                    :value="studentId"
                />

                <FormField
                    id="amount"
                    label="Nominal transfer (Rp)"
                    :error="errors.amount"
                >
                    <Input
                        id="amount"
                        v-model="amount"
                        name="amount"
                        type="number"
                        inputmode="numeric"
                        min="10000"
                        step="1000"
                        required
                        placeholder="100000"
                        :class="inputClass"
                        :aria-invalid="!!errors.amount"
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
                </FormField>

                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"
                >
                    <FormField
                        id="transfer_date"
                        label="Tanggal transfer"
                        :error="errors.transfer_date"
                    >
                        <Input
                            id="transfer_date"
                            name="transfer_date"
                            type="date"
                            :default-value="today"
                            :max="today"
                            required
                            :class="inputClass"
                        />
                    </FormField>
                    <FormField
                        id="sender_name"
                        label="Nama pengirim"
                        :error="errors.sender_name"
                    >
                        <Input
                            id="sender_name"
                            name="sender_name"
                            required
                            maxlength="150"
                            placeholder="Sesuai rekening"
                            :class="inputClass"
                        />
                    </FormField>
                </div>

                <div class="grid gap-2">
                    <span class="text-sm font-medium">Bukti transfer</span>
                    <label
                        class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed p-3 focus-within:ring-[3px] focus-within:ring-ring/40 hover:bg-accent"
                    >
                        <img
                            v-if="proofPreview"
                            :src="proofPreview"
                            alt="Pratinjau bukti transfer"
                            class="size-14 flex-none rounded-lg object-cover"
                        />
                        <span
                            v-else
                            class="flex size-14 flex-none items-center justify-center rounded-lg bg-muted text-muted-foreground"
                        >
                            <Upload class="size-5" aria-hidden="true" />
                        </span>
                        <span class="text-sm">
                            <span class="block font-semibold">{{
                                proofPreview
                                    ? 'Ganti foto'
                                    : 'Unggah foto / screenshot'
                            }}</span>
                            <span class="text-xs text-muted-foreground"
                                >JPG, PNG, atau WebP, maks. 4 MB</span
                            >
                        </span>
                        <input
                            type="file"
                            name="proof"
                            accept="image/jpeg,image/png,image/webp"
                            required
                            class="sr-only"
                            @change="onProof"
                        />
                    </label>
                    <InputError :message="errors.proof" />
                </div>

                <FormField
                    id="note"
                    label="Catatan"
                    optional
                    :error="errors.note"
                >
                    <Input
                        id="note"
                        name="note"
                        maxlength="255"
                        placeholder="mis. Untuk bulan Januari"
                        :class="inputClass"
                    />
                </FormField>

                <Button
                    type="submit"
                    class="h-12 rounded-xl text-[15px] font-bold"
                    :disabled="processing"
                >
                    Kirim top up
                </Button>
            </Form>
        </section>
    </div>
</template>
