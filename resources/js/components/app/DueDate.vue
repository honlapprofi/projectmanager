<script setup lang="ts">
import { CalendarClock } from '@lucide/vue';
import { computed } from 'vue';
import { daysUntil, formatDate } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';

const props = defineProps<{ date: string | null; completed?: boolean }>();

const days = computed(() => daysUntil(props.date));

const tone = computed(() => {
    if (props.completed || days.value === null) {
        return 'text-muted-foreground';
    }

    if (days.value < 0) {
        return 'text-red-600 dark:text-red-400 font-medium';
    }

    if (days.value <= 1) {
        return 'text-amber-600 dark:text-amber-400 font-medium';
    }

    return 'text-muted-foreground';
});

const hint = computed(() => {
    if (props.completed || days.value === null) {
        return '';
    }

    if (days.value < 0) {
        return t('due.overdue_days', { days: Math.abs(days.value) });
    }

    if (days.value === 0) {
        return t('due.today');
    }

    if (days.value === 1) {
        return t('due.tomorrow');
    }

    return '';
});
</script>

<template>
    <span
        v-if="date"
        :class="[
            'inline-flex items-center gap-1 text-xs whitespace-nowrap',
            tone,
        ]"
    >
        <span class="inline-flex items-center gap-1">
            <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
            {{ formatDate(date) }}
        </span>
        <span v-if="hint">({{ hint }})</span>
    </span>
    <span v-else class="text-xs text-muted-foreground">{{
        t('due.none')
    }}</span>
</template>
