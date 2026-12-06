<script setup lang="ts">
import { computed } from 'vue';
import { t } from '@/composables/useI18n';
import type { Priority } from '@/types';

const props = defineProps<{ priority: Priority }>();

const styles: Record<Priority, string> = {
    low: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    normal: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
    high: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    urgent: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
};

const classes = computed(() => styles[props.priority]);
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
            classes,
        ]"
    >
        {{ t(`priority.${priority}`) }}
    </span>
</template>
