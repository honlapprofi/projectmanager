<script setup lang="ts">
import { CircleCheck, Hourglass, RotateCcw } from '@lucide/vue';
import { computed } from 'vue';
import type { ApprovalState } from '@/types';

/**
 * Ügyfél jóváhagyás állapota kis címkeként (kártyán, listában, feladatoldalon).
 */
const props = defineProps<{ state: ApprovalState; label: string | null }>();

const style = computed(
    () =>
        ({
            requested: {
                icon: Hourglass,
                class: 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
            },
            approved: {
                icon: CircleCheck,
                class: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
            },
            changes_requested: {
                icon: RotateCcw,
                class: 'border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300',
            },
        })[props.state],
);
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-medium"
        :class="style.class"
    >
        <component :is="style.icon" class="size-3.5" aria-hidden="true" />
        {{ label }}
    </span>
</template>
