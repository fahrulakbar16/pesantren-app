<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';

defineProps<{
    id: string;
    label: string;
    error?: string;
    hint?: string;
    optional?: boolean;
    wide?: boolean;
}>();
</script>

<template>
    <div class="grid content-start gap-2" :class="{ 'sm:col-span-2': wide }">
        <Label :for="id">
            {{ label }}
            <span
                v-if="optional"
                class="text-xs font-normal text-muted-foreground"
                >(opsional)</span
            >
        </Label>
        <slot />
        <p v-if="hint && !error" class="text-xs text-muted-foreground">
            {{ hint }}
        </p>
        <InputError :message="error" />
    </div>
</template>
