<script setup lang="ts">
import { Camera, ImageIcon, Trash2, UserRound } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';

const props = defineProps<{
    /** Foto yang sudah tersimpan (saat mengubah data). */
    currentUrl?: string | null;
    error?: string;
    name?: string;
    /** Nama kolom penanda hapus (bawaan: remove_photo). */
    removeName?: string;
    alt?: string;
    hint?: string;
    /** Logo sebaiknya utuh (contain), pas foto dipotong (cover). */
    fit?: 'cover' | 'contain';
    noun?: string;
}>();

const input = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);
const removed = ref(false);
const tooLarge = ref(false);

const MAX_BYTES = 2 * 1024 * 1024;

const shownUrl = computed(
    () => previewUrl.value ?? (removed.value ? null : props.currentUrl),
);

function revokePreview() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

function onChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    revokePreview();
    tooLarge.value = false;

    if (!file) {
        return;
    }

    if (file.size > MAX_BYTES) {
        tooLarge.value = true;
        (event.target as HTMLInputElement).value = '';

        return;
    }

    previewUrl.value = URL.createObjectURL(file);
    removed.value = false;
}

function remove() {
    revokePreview();

    if (input.value) {
        input.value.value = '';
    }

    removed.value = true;
}

onBeforeUnmount(revokePreview);
</script>

<template>
    <div class="flex flex-wrap items-center gap-5">
        <div
            class="flex size-28 flex-none items-center justify-center overflow-hidden rounded-2xl border bg-muted"
        >
            <img
                v-if="shownUrl"
                :src="shownUrl"
                :alt="alt ?? 'Foto santri'"
                class="size-full"
                :class="
                    fit === 'contain' ? 'object-contain p-2' : 'object-cover'
                "
            />
            <component
                :is="fit === 'contain' ? ImageIcon : UserRound"
                v-else
                class="size-10 text-muted-foreground"
                aria-hidden="true"
            />
        </div>
        <div class="grid gap-2">
            <div class="flex flex-wrap gap-2">
                <label
                    class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-[10px] border bg-card px-4 text-sm font-semibold focus-within:ring-[3px] focus-within:ring-ring/40 hover:bg-accent"
                >
                    <Camera class="size-4" aria-hidden="true" />
                    {{
                        shownUrl
                            ? `Ganti ${noun ?? 'foto'}`
                            : `Pilih ${noun ?? 'foto'}`
                    }}
                    <input
                        ref="input"
                        type="file"
                        :name="name ?? 'photo'"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="onChange"
                    />
                </label>
                <button
                    v-if="shownUrl"
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-[10px] px-3 text-sm font-semibold text-destructive hover:bg-danger-soft"
                    @click="remove"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    Hapus {{ noun ?? 'foto' }}
                </button>
            </div>
            <p class="text-xs text-muted-foreground">
                {{
                    hint ??
                    'JPG, PNG, atau WebP, maksimal 2 MB. Sebaiknya pas foto tegak.'
                }}
            </p>
            <input
                type="hidden"
                :name="removeName ?? 'remove_photo'"
                :value="removed && !previewUrl ? '1' : '0'"
            />
            <InputError
                :message="
                    tooLarge
                        ? `Ukuran ${noun ?? 'foto'} melebihi 2 MB.`
                        : props.error
                "
            />
        </div>
    </div>
</template>
