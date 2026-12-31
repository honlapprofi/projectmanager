<script setup lang="ts">
import type { TaskLabel } from '@/types';

/**
 * Cimkek ki- es bekapcsolasa a feladat urlapjan.
 */
defineProps<{ labels: TaskLabel[] }>();
const model = defineModel<number[]>({ required: true });

function toggle(id: number): void {
    model.value = model.value.includes(id)
        ? model.value.filter((value) => value !== id)
        : [...model.value, id];
}
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <button
            v-for="label in labels"
            :key="label.id"
            type="button"
            class="inline-flex min-h-8 max-w-full items-center gap-1.5 rounded-md border px-2.5 py-1 text-sm transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :class="
                model.includes(label.id)
                    ? 'font-medium'
                    : 'text-muted-foreground hover:text-foreground'
            "
            :style="
                model.includes(label.id)
                    ? {
                          backgroundColor: `color-mix(in srgb, ${label.color} 18%, transparent)`,
                          borderColor: label.color,
                      }
                    : undefined
            "
            :aria-pressed="model.includes(label.id)"
            @click="toggle(label.id)"
        >
            <span
                class="size-2.5 shrink-0 rounded-full"
                :style="{ backgroundColor: label.color }"
                aria-hidden="true"
            />
            <span class="truncate">{{ label.name }}</span>
        </button>
    </div>
</template>
