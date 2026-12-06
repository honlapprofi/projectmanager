<script setup lang="ts">
import { t } from '@/composables/useI18n';

defineProps<{ id: string }>();
const model = defineModel<string>({ required: true });

const presets = [
    '#6366f1',
    '#0ea5e9',
    '#14b8a6',
    '#22c55e',
    '#eab308',
    '#f97316',
    '#ef4444',
    '#ec4899',
    '#a855f7',
    '#64748b',
];
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <button
            v-for="color in presets"
            :key="color"
            type="button"
            class="size-7 rounded-full border-2 transition-transform hover:scale-110 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="
                model === color ? 'border-foreground' : 'border-transparent'
            "
            :style="{ backgroundColor: color }"
            :aria-label="t('common.pick_color', { color })"
            :aria-pressed="model === color"
            @click="model = color"
        />
        <input
            :id="id"
            v-model="model"
            type="color"
            class="size-8 cursor-pointer rounded-md border bg-transparent p-0.5"
            :aria-label="t('common.custom_color')"
        />
    </div>
</template>
