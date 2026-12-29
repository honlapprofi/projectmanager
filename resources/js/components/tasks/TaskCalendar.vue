<script setup lang="ts">
import { computed } from 'vue';
import MonthCalendar from '@/components/app/MonthCalendar.vue';
import { todayIso } from '@/composables/useFormat';
import type { CalendarItem, Task } from '@/types';

/**
 * Egy projekt feladatai a havi naptarban, a statuszuk szinevel. Ha csak a
 * kezdes vagy csak a hatarido van megadva, a feladat egynapos.
 */
const props = defineProps<{ tasks: Task[]; month: string }>();
const emit = defineEmits<{ navigate: [month: string] }>();

const events = computed<CalendarItem[]>(() =>
    props.tasks.flatMap((task) => {
        const start = task.start_date ?? task.due_date;
        const end = task.due_date ?? task.start_date;

        if (!start || !end) {
            return [];
        }

        return [
            {
                key: `task:${task.id}`,
                type: 'task' as const,
                id: task.id,
                title: task.title,
                color: task.status?.color ?? 'currentColor',
                caption: task.status?.name ?? '',
                start,
                end,
                is_completed: task.is_completed,
                is_overdue: task.is_overdue,
            },
        ];
    }),
);
</script>

<template>
    <MonthCalendar
        :month="month"
        :today="todayIso()"
        :events="events"
        @navigate="(m) => emit('navigate', m)"
    />
</template>
