<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    FolderKanban,
} from '@lucide/vue';
import { computed } from 'vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    buildWeeks,
    eventsInMonth,
    isMultiDay,
    shiftMonth,
} from '@/lib/calendar';
import type { CalendarSegment } from '@/lib/calendar';
import { calendar } from '@/routes';
import { show as showProject } from '@/routes/projects';
import { show as showTask } from '@/routes/tasks';
import type { CalendarEvent } from '@/types';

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

const WEEKDAYS = ['H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V'];

const weeks = computed(() => buildWeeks(props.month, props.events));
const agenda = computed(() => eventsInMonth(props.month, props.events));

const title = computed(() =>
    new Intl.DateTimeFormat('hu-HU', {
        year: 'numeric',
        month: 'long',
        timeZone: 'UTC',
    }).format(new Date(`${props.month}-01T00:00:00Z`)),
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

function href(event: CalendarEvent) {
    return event.type === 'project'
        ? showProject(event.id)
        : showTask(event.id);
}

function range(event: CalendarEvent): string {
    return isMultiDay(event)
        ? `${formatDate(event.start)} – ${formatDate(event.end)}`
        : formatDate(event.start);
}

/** Teljes leiras a buborekhoz es a kepernyoolvasonak. */
function describe(event: CalendarEvent): string {
    return [
        event.title,
        event.type === 'project'
            ? t('calendar.project_event')
            : `${event.project.name}, ${t('calendar.task_event')}`,
        range(event),
        event.is_completed ? t('calendar.completed') : '',
        event.is_overdue ? t('calendar.overdue') : '',
    ]
        .filter(Boolean)
        .join(', ');
}

function segmentStyle(segment: CalendarSegment): Record<string, string> {
    const { color } = segment.event.project;

    return {
        gridColumn: `${segment.column + 1} / span ${segment.span}`,
        // Az elso sor a napok szama.
        gridRow: String(segment.lane + 2),
        ...(isMultiDay(segment.event)
            ? {
                  backgroundColor: `color-mix(in srgb, ${color} 28%, transparent)`,
                  borderColor: color,
              }
            : {}),
    };
}

function segmentClass(segment: CalendarSegment): string[] {
    const { event, starts, ends } = segment;

    return [
        isMultiDay(event) ? 'border-y' : 'hover:bg-accent',
        isMultiDay(event) && starts ? 'ml-1 rounded-l-md border-l-4' : '',
        isMultiDay(event) && ends ? 'mr-1 rounded-r-md border-r' : '',
        isMultiDay(event) ? '' : 'mx-1 rounded-md',
        // Szines csikon a piros szoveg olvashatatlan, ott ikon jelzi a lejartat.
        isMultiDay(event) && !event.is_completed ? '' : textClass(event),
    ];
}

function textClass(event: CalendarEvent): string {
    if (event.is_completed) {
        return 'text-muted-foreground line-through';
    }

    return event.is_overdue ? 'text-destructive' : '';
}
</script>

<template>
    <Head :title="t('nav.calendar')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('calendar.title')"
            :description="t('calendar.description')"
        />

        <section class="flex flex-col gap-3">
            <div class="flex items-center gap-2">
                <h2 class="mr-auto text-lg font-semibold">{{ title }}</h2>
                <Button
                    variant="outline"
                    size="sm"
                    @click="go(today.slice(0, 7))"
                >
                    {{ t('calendar.today') }}
                </Button>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :aria-label="t('calendar.previous')"
                    @click="go(shiftMonth(month, -1))"
                >
                    <ChevronLeft />
                </Button>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :aria-label="t('calendar.next')"
                    @click="go(shiftMonth(month, 1))"
                >
                    <ChevronRight />
                </Button>
            </div>

            <p v-if="truncated" class="text-sm text-muted-foreground">
                {{ t('calendar.truncated') }}
            </p>

            <!-- Asztali nezet: havi racs, hetenkent atmeno csikokkal -->
            <div
                class="hidden overflow-hidden rounded-xl border bg-card md:block"
            >
                <div
                    class="grid grid-cols-7 bg-muted/40 text-center text-xs font-medium text-muted-foreground"
                >
                    <div v-for="d in WEEKDAYS" :key="d" class="py-2">
                        {{ d }}
                    </div>
                </div>
                <div
                    v-for="week in weeks"
                    :key="week.days[0].iso"
                    class="relative border-t"
                >
                    <div
                        class="absolute inset-0 grid grid-cols-7"
                        aria-hidden="true"
                    >
                        <div
                            v-for="day in week.days"
                            :key="day.iso"
                            class="border-r last:border-r-0"
                            :class="day.inMonth ? '' : 'bg-muted/30'"
                        />
                    </div>
                    <div
                        class="relative grid min-h-28 auto-rows-min grid-cols-7 gap-y-1 pb-2"
                    >
                        <div
                            v-for="(day, i) in week.days"
                            :key="day.iso"
                            class="p-1.5 pb-0"
                            :class="day.inMonth ? '' : 'text-muted-foreground'"
                            :style="{ gridColumn: i + 1, gridRow: 1 }"
                        >
                            <span
                                class="inline-flex size-6 items-center justify-center rounded-full text-xs"
                                :class="
                                    day.iso === today
                                        ? 'bg-primary font-semibold text-primary-foreground'
                                        : ''
                                "
                                >{{ day.day }}</span
                            >
                        </div>
                        <Link
                            v-for="segment in week.segments"
                            :key="segment.event.key"
                            :href="href(segment.event)"
                            class="flex h-6 min-w-0 items-center gap-1.5 px-1.5 text-xs hover:brightness-95 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="segmentClass(segment)"
                            :style="segmentStyle(segment)"
                            :title="describe(segment.event)"
                            :aria-label="describe(segment.event)"
                        >
                            <FolderKanban
                                v-if="segment.event.type === 'project'"
                                class="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                v-else-if="!isMultiDay(segment.event)"
                                class="size-2 shrink-0 rounded-full"
                                :style="{
                                    backgroundColor:
                                        segment.event.project.color,
                                }"
                            />
                            <CircleAlert
                                v-if="
                                    segment.event.is_overdue &&
                                    isMultiDay(segment.event)
                                "
                                class="size-4 shrink-0 rounded-full bg-background text-destructive"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                segment.event.title
                            }}</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Mobil nezet: idorendi lista -->
            <ol
                v-if="agenda.length"
                class="divide-y rounded-xl border bg-card md:hidden"
            >
                <li v-for="event in agenda" :key="event.key">
                    <Link
                        :href="href(event)"
                        class="flex items-stretch gap-3 px-4 py-2.5 text-sm"
                    >
                        <span
                            class="w-1 shrink-0 rounded-full"
                            :style="{ backgroundColor: event.project.color }"
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                class="block truncate font-medium"
                                :class="textClass(event)"
                                >{{ event.title }}</span
                            >
                            <span class="block text-xs text-muted-foreground">{{
                                range(event)
                            }}</span>
                            <span
                                class="block truncate text-xs text-muted-foreground"
                                >{{
                                    event.type === 'project'
                                        ? t('calendar.project_event')
                                        : event.project.name
                                }}</span
                            >
                        </span>
                    </Link>
                </li>
            </ol>
            <p
                v-if="!agenda.length"
                class="rounded-xl border bg-card p-4 text-sm text-muted-foreground"
            >
                {{ t('calendar.empty') }}
            </p>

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
        </section>
    </div>
</template>
