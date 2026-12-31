<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronDown, ChevronLeft, ChevronRight, Users } from '@lucide/vue';
import { computed, reactive } from 'vue';
import DueDate from '@/components/app/DueDate.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { workload } from '@/routes';
import { show as showTask } from '@/routes/tasks';

type WorkloadTask = {
    id: number;
    title: string;
    project: string;
    color: string;
    due_date: string;
    bucket: 'overdue' | 'week' | 'ongoing';
};
type Person = {
    /** null: a felelos nelkuli feladatok sora */
    id: number | null;
    name: string | null;
    initials: string | null;
    overdue: number;
    days: number[];
    ongoing: number;
    total: number;
    done: number;
    tasks: WorkloadTask[];
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.workload'), href: workload() }],
    },
});

const props = defineProps<{
    week: string;
    currentWeek: string;
    today: string;
    people: Person[];
    scope: 'all' | 'projects';
}>();

const open = reactive<Record<string, boolean>>({});
const dayKeys = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
const busiest = computed(() =>
    Math.max(1, ...props.people.map((person) => person.total)),
);

function shift(days: number): string {
    const date = new Date(`${props.week}T12:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);

    return date.toISOString().slice(0, 10);
}

const days = computed(() =>
    dayKeys.map((key, index) => {
        const date = shift(index);

        return {
            key,
            label: t(`workload.days.${key}`),
            date,
            isToday: date === props.today,
        };
    }),
);

function go(week: string): void {
    router.get(
        workload({
            query: { week: week === props.currentWeek ? undefined : week },
        }).url,
        {},
        { preserveState: true, preserveScroll: true },
    );
}

/** Minel tobb a feladat egy napon, annal erosebb a hatter (4 folott mar nem no). */
function intensity(count: number): string {
    const levels = [
        'text-muted-foreground/60',
        'bg-primary/10',
        'bg-primary/20',
        'bg-primary/35',
        'bg-primary/50',
    ];

    return levels[Math.min(count, 4)];
}
</script>

<template>
    <Head :title="t('nav.workload')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('workload.title')"
            :description="
                scope === 'all'
                    ? t('workload.description')
                    : t('workload.description_projects')
            "
        />

        <div class="flex flex-wrap items-center gap-2">
            <Button
                variant="outline"
                size="icon"
                :aria-label="t('workload.previous')"
                @click="go(shift(-7))"
                ><ChevronLeft
            /></Button>
            <Button
                variant="outline"
                size="icon"
                :aria-label="t('workload.next')"
                @click="go(shift(7))"
                ><ChevronRight
            /></Button>
            <h2 class="font-semibold tabular-nums" aria-live="polite">
                {{ formatDate(week) }} – {{ formatDate(shift(6)) }}
            </h2>
            <Button
                v-if="week !== currentWeek"
                variant="ghost"
                size="sm"
                @click="go(currentWeek)"
                >{{ t('workload.this_week') }}</Button
            >
        </div>

        <EmptyState
            v-if="people.length === 0"
            :icon="Users"
            :title="t('workload.empty')"
        />

        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="person in people" :key="person.id ?? 'none'">
                <div
                    class="grid gap-3 px-4 py-3 lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)_13rem] lg:items-center lg:gap-6"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                            aria-hidden="true"
                            >{{ person.initials ?? '?' }}</span
                        >
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">
                                {{ person.name ?? t('workload.unassigned') }}
                            </p>
                            <div
                                class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"
                                aria-hidden="true"
                            >
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :style="{
                                        width: `${(person.total / busiest) * 100}%`,
                                    }"
                                />
                            </div>
                        </div>
                    </div>

                    <ol class="grid grid-cols-7 gap-1">
                        <li
                            v-for="(day, index) in days"
                            :key="day.key"
                            class="rounded-md border py-1 text-center"
                            :class="[
                                intensity(person.days[index]),
                                day.isToday
                                    ? 'border-primary'
                                    : 'border-transparent',
                            ]"
                            :title="formatDate(day.date)"
                        >
                            <span class="block text-xs">{{ day.label }}</span>
                            <span
                                class="block text-sm font-semibold tabular-nums"
                                >{{ person.days[index] }}</span
                            >
                        </li>
                    </ol>

                    <button
                        type="button"
                        class="flex items-center justify-between gap-2 rounded-md text-left text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-default"
                        :disabled="person.total === 0"
                        :aria-expanded="Boolean(open[String(person.id)])"
                        @click="
                            open[String(person.id)] = !open[String(person.id)]
                        "
                    >
                        <span class="min-w-0">
                            <span class="block font-medium">{{
                                t('workload.total', { count: person.total })
                            }}</span>
                            <span
                                class="flex flex-wrap gap-x-2 text-xs text-muted-foreground"
                            >
                                <span
                                    v-if="person.overdue"
                                    class="font-medium text-destructive"
                                    >{{
                                        t('workload.overdue', {
                                            count: person.overdue,
                                        })
                                    }}</span
                                >
                                <span v-if="person.ongoing">{{
                                    t('workload.ongoing', {
                                        count: person.ongoing,
                                    })
                                }}</span>
                                <span v-if="person.done">{{
                                    t('workload.done', { count: person.done })
                                }}</span>
                            </span>
                        </span>
                        <ChevronDown
                            v-if="person.total"
                            class="size-4 shrink-0 text-muted-foreground transition-transform"
                            :class="open[String(person.id)] ? 'rotate-180' : ''"
                            aria-hidden="true"
                        />
                    </button>
                </div>

                <ul
                    v-if="open[String(person.id)] && person.tasks.length"
                    class="divide-y border-t bg-muted/30"
                >
                    <li v-for="task in person.tasks" :key="task.id">
                        <Link
                            :href="showTask(task.id)"
                            class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-2 text-sm hover:bg-accent/50"
                        >
                            <span
                                class="size-2.5 shrink-0 rounded-full"
                                :style="{ backgroundColor: task.color }"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1 basis-48 truncate">{{
                                task.title
                            }}</span>
                            <span
                                class="max-w-48 truncate text-xs text-muted-foreground"
                                >{{ task.project }}</span
                            >
                            <DueDate
                                :date="task.due_date"
                                class="shrink-0 text-xs"
                            />
                        </Link>
                    </li>
                </ul>
            </li>
        </ul>

        <p class="text-xs text-muted-foreground">{{ t('workload.note') }}</p>
    </div>
</template>
