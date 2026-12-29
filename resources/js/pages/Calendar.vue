<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import MonthCalendar from '@/components/app/MonthCalendar.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { t } from '@/composables/useI18n';
import { calendar } from '@/routes';
import type { CalendarEvent, CalendarItem } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.calendar'), href: calendar() }],
    },
});

const props = defineProps<{
    month: string;
    today: string;
    truncated: boolean;
    events: CalendarEvent[];
}>();

const items = computed<CalendarItem[]>(() =>
    props.events.map(({ project, ...event }) => ({
        ...event,
        color: project.color,
        caption:
            event.type === 'project'
                ? t('calendar.project_event')
                : project.name,
    })),
);

const projects = computed(() =>
    [
        ...new Map(props.events.map((e) => [e.project.id, e.project])).values(),
    ].sort((a, b) => a.name.localeCompare(b.name, 'hu')),
);

function go(month: string): void {
    router.get(
        calendar({ query: { month } }).url,
        {},
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="t('nav.calendar')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('calendar.title')"
            :description="t('calendar.description')"
        />

        <p v-if="truncated" class="text-sm text-muted-foreground">
            {{ t('calendar.truncated') }}
        </p>

        <div class="flex flex-col gap-3">
            <MonthCalendar
                :month="month"
                :today="today"
                :events="items"
                @navigate="go"
            />

            <ul
                v-if="projects.length"
                class="hidden flex-wrap gap-x-4 gap-y-1.5 text-xs text-muted-foreground md:flex"
                :aria-label="t('calendar.legend')"
            >
                <li
                    v-for="project in projects"
                    :key="project.id"
                    class="flex items-center gap-1.5"
                >
                    <span
                        class="size-2.5 rounded-sm"
                        :style="{ backgroundColor: project.color }"
                    />
                    {{ project.name }}
                </li>
            </ul>
        </div>
    </div>
</template>
