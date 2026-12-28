<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarRange, TriangleAlert } from '@lucide/vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { formatDate } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { show as showTask } from '@/routes/tasks';
import type { Timeline, TimelineItem } from '@/types';

/**
 * Idovonal: varhato es tervezett datumok, fuggosegek nyilakkal.
 */
const props = defineProps<{ timeline: Timeline }>();

const DAY = 86400000;
const ROW = 40;
const HEADER = 48;
const BEFORE = 180;
const AFTER = 365;

type Zoom = 'day' | 'week';
const zoom = ref<Zoom>('day');
const dayWidth = computed(() => (zoom.value === 'day' ? 28 : 9));
const scroller = ref<HTMLElement | null>(null);

const toDay = (value: string): number =>
    Math.round(Date.parse(`${value}T00:00:00Z`) / DAY);

const today = computed(() => toDay(props.timeline.today));

// A megjelenitett idoszak: minden sav, de a mai naptol ertelmes tavolsagban.
const range = computed(() => {
    const days = props.timeline.items.flatMap((item) => [
        toDay(item.start),
        toDay(item.end),
        ...(item.planned_end ? [toDay(item.planned_end)] : []),
    ]);
    const first = Math.min(today.value, ...days) - 3;
    const last = Math.max(today.value, ...days) + 10;

    return {
        first: Math.max(first, today.value - BEFORE),
        last: Math.min(last, today.value + AFTER),
    };
});
const width = computed(
    () => (range.value.last - range.value.first + 1) * dayWidth.value,
);
const height = computed(() => props.timeline.items.length * ROW);

const clamp = (day: number): number =>
    Math.min(range.value.last + 1, Math.max(range.value.first, day));
const x = (day: number): number =>
    (clamp(day) - range.value.first) * dayWidth.value;

function span(start: string, end: string): { left: number; width: number } {
    const left = x(toDay(start));

    return { left, width: Math.max(6, x(toDay(end) + 1) - left) };
}

const months = computed(() => {
    const list: { label: string; left: number; width: number }[] = [];
    let day = range.value.first;

    while (day <= range.value.last) {
        const date = new Date(day * DAY);
        const next =
            Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + 1, 1) / DAY;
        const end = Math.min(next, range.value.last + 1);
        list.push({
            label: new Intl.DateTimeFormat('hu-HU', {
                year: 'numeric',
                month: 'long',
                timeZone: 'UTC',
            }).format(date),
            left: x(day),
            width: (end - day) * dayWidth.value,
        });
        day = end;
    }

    return list;
});

const days = computed(() => {
    const list: { day: number; label: string; weekend: boolean }[] = [];

    for (let day = range.value.first; day <= range.value.last; day++) {
        const date = new Date(day * DAY);
        const weekday = date.getUTCDay();
        list.push({
            day,
            // Heti nezetben csak a hetfok kapnak szamot.
            label:
                zoom.value === 'day' || weekday === 1
                    ? String(date.getUTCDate())
                    : '',
            weekend: weekday === 0 || weekday === 6,
        });
    }

    return list;
});

const rows = computed(
    () =>
        new Map(
            props.timeline.items.map((item, index) => [
                item.id,
                { item, index },
            ]),
        ),
);

const arrows = computed(() =>
    props.timeline.items.flatMap((item, index) =>
        item.depends_on.flatMap((id) => {
            const from = rows.value.get(id);

            if (!from) {
                return [];
            }

            const x1 = x(toDay(from.item.end) + 1);
            const y1 = from.index * ROW + ROW / 2;
            const x2 = x(toDay(item.start));
            const y2 = index * ROW + ROW / 2;
            const down = y2 > y1 ? 1 : -1;
            const bend = y1 + (down * ROW) / 2;

            return [
                {
                    key: `${id}-${item.id}`,
                    late: item.pushed_by === id && item.delay_days > 0,
                    path: `M${x1} ${y1} h6 V${bend} H${x2 - 8} V${y2} H${x2 - 1}`,
                },
            ];
        }),
    ),
);

function label(item: TimelineItem): string {
    return item.delay_days > 0
        ? t('timeline.bar_delayed', {
              title: item.title,
              end: formatDate(item.end),
              days: item.delay_days,
              planned: formatDate(item.planned_end),
          })
        : t('timeline.bar', {
              title: item.title,
              start: formatDate(item.start),
              end: formatDate(item.end),
          });
}

function scrollToToday(): void {
    void nextTick(() => {
        scroller.value?.scrollTo({ left: Math.max(0, x(today.value) - 120) });
    });
}

onMounted(scrollToToday);
watch(zoom, scrollToToday);
</script>

<template>
    <div class="flex flex-col gap-4">
        <section
            v-if="timeline.delays.length"
            class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100"
        >
            <h2 class="mb-2 flex items-center gap-2 font-semibold">
                <TriangleAlert class="size-4" aria-hidden="true" />
                {{ t('timeline.delays_title') }}
            </h2>
            <ul class="max-h-40 space-y-1.5 overflow-y-auto">
                <li v-for="delay in timeline.delays" :key="delay.id">
                    <Link
                        :href="showTask(delay.id)"
                        class="font-medium underline-offset-2 hover:underline"
                        >{{ delay.title }}</Link
                    ><template v-if="delay.days > 0"
                        >:
                        {{
                            t('timeline.delay_item', { days: delay.days })
                        }}</template
                    ><template v-if="delay.affected.length"
                        >, {{ t('timeline.delay_pushes') }}
                        <template
                            v-for="(task, i) in delay.affected"
                            :key="task.id"
                            ><template v-if="i > 0">, </template
                            ><Link
                                :href="showTask(task.id)"
                                class="underline-offset-2 hover:underline"
                                >{{ task.title }} ({{
                                    t('timeline.delayed', { days: task.days })
                                }})</Link
                            ></template
                        ></template
                    >
                </li>
            </ul>
        </section>

        <template v-if="timeline.items.length">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div
                    class="inline-flex rounded-lg border bg-card p-1 text-sm"
                    role="group"
                    :aria-label="t('timeline.zoom')"
                >
                    <button
                        v-for="option in ['day', 'week'] as const"
                        :key="option"
                        type="button"
                        :aria-pressed="zoom === option"
                        class="rounded-md px-3 py-1 font-medium"
                        :class="
                            zoom === option
                                ? 'bg-muted text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="zoom = option"
                    >
                        {{ t(`timeline.${option}`) }}
                    </button>
                </div>
                <div
                    class="flex items-center gap-4 text-xs text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-6 rounded bg-primary/70" />{{
                            t('timeline.legend_expected')
                        }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span
                            class="h-3 w-6 rounded border border-dashed border-foreground/50"
                        />{{ t('timeline.legend_planned') }}
                    </span>
                </div>
            </div>

            <div
                ref="scroller"
                class="relative overflow-x-auto rounded-xl border bg-card"
                tabindex="0"
                role="region"
                :aria-label="t('tasks.views.timeline')"
            >
                <div class="flex w-max min-w-full">
                    <div
                        class="sticky left-0 z-20 w-36 shrink-0 border-r bg-popover sm:w-60"
                    >
                        <div
                            class="flex items-end border-b px-3 pb-1.5 text-xs font-medium text-muted-foreground"
                            :style="{ height: `${HEADER}px` }"
                        >
                            {{ t('timeline.task') }}
                        </div>
                        <Link
                            v-for="item in timeline.items"
                            :key="item.id"
                            :href="showTask(item.id)"
                            class="flex items-center gap-2 border-b px-3 text-sm last:border-b-0 hover:bg-accent/40"
                            :style="{ height: `${ROW}px` }"
                            :title="item.title"
                        >
                            <span
                                class="min-w-0 flex-1 truncate"
                                :class="
                                    item.is_completed
                                        ? 'text-muted-foreground line-through'
                                        : ''
                                "
                                >{{ item.title }}</span
                            >
                            <span
                                v-if="item.delay_days > 0"
                                class="shrink-0 rounded bg-red-100 px-1.5 py-0.5 text-[11px] font-medium text-red-800 dark:bg-red-950 dark:text-red-300"
                                >{{
                                    t('timeline.delayed', {
                                        days: item.delay_days,
                                    })
                                }}</span
                            >
                        </Link>
                    </div>

                    <div
                        class="relative shrink-0"
                        :style="{ width: `${width}px` }"
                    >
                        <div
                            class="relative border-b text-xs text-muted-foreground"
                            :style="{ height: `${HEADER}px` }"
                            aria-hidden="true"
                        >
                            <span
                                v-for="month in months"
                                :key="month.left"
                                class="absolute top-0 truncate border-l px-1.5 py-1 font-medium"
                                :style="{
                                    left: `${month.left}px`,
                                    width: `${month.width}px`,
                                }"
                                >{{ month.label }}</span
                            >
                            <span
                                v-for="day in days"
                                :key="day.day"
                                class="absolute bottom-1 text-center tabular-nums"
                                :class="
                                    day.day === today
                                        ? 'font-bold text-primary'
                                        : ''
                                "
                                :style="{
                                    left: `${x(day.day)}px`,
                                    width: `${Math.max(dayWidth, 16)}px`,
                                }"
                                >{{ day.label }}</span
                            >
                        </div>

                        <div
                            class="relative"
                            :style="{ height: `${height}px` }"
                        >
                            <template v-for="day in days" :key="day.day">
                                <span
                                    v-if="day.weekend"
                                    class="absolute inset-y-0 bg-muted/50"
                                    :style="{
                                        left: `${x(day.day)}px`,
                                        width: `${dayWidth}px`,
                                    }"
                                    aria-hidden="true"
                                />
                            </template>
                            <span
                                v-for="(item, i) in timeline.items"
                                :key="`line-${item.id}`"
                                class="absolute inset-x-0 border-b"
                                :style="{ top: `${(i + 1) * ROW - 1}px` }"
                                aria-hidden="true"
                            />
                            <span
                                class="absolute inset-y-0 w-0.5 bg-primary/60"
                                :style="{ left: `${x(today)}px` }"
                                :title="t('timeline.today')"
                                aria-hidden="true"
                            />

                            <template
                                v-for="(item, i) in timeline.items"
                                :key="item.id"
                            >
                                <span
                                    v-if="
                                        item.delay_days > 0 &&
                                        item.planned_start &&
                                        item.planned_end
                                    "
                                    class="absolute rounded border border-dashed border-foreground/50"
                                    :style="{
                                        top: `${i * ROW + 6}px`,
                                        height: `${ROW - 12}px`,
                                        left: `${span(item.planned_start, item.planned_end).left}px`,
                                        width: `${span(item.planned_start, item.planned_end).width}px`,
                                    }"
                                    aria-hidden="true"
                                />
                                <Link
                                    :href="showTask(item.id)"
                                    class="absolute rounded outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    :class="[
                                        item.is_completed ? 'opacity-40' : '',
                                        item.delay_days > 0
                                            ? 'ring-1 ring-red-600'
                                            : '',
                                    ]"
                                    :style="{
                                        top: `${i * ROW + 10}px`,
                                        height: `${ROW - 20}px`,
                                        left: `${span(item.start, item.end).left}px`,
                                        width: `${span(item.start, item.end).width}px`,
                                        backgroundColor: item.color,
                                    }"
                                    :aria-label="label(item)"
                                    :title="label(item)"
                                />
                            </template>

                            <svg
                                class="pointer-events-none absolute inset-0"
                                :width="width"
                                :height="height"
                                aria-hidden="true"
                            >
                                <defs>
                                    <marker
                                        id="timeline-arrow"
                                        viewBox="0 0 6 6"
                                        refX="5"
                                        refY="3"
                                        markerWidth="6"
                                        markerHeight="6"
                                        orient="auto"
                                    >
                                        <path
                                            d="M0 0 L6 3 L0 6 z"
                                            fill="context-stroke"
                                        />
                                    </marker>
                                </defs>
                                <path
                                    v-for="arrow in arrows"
                                    :key="arrow.key"
                                    :d="arrow.path"
                                    fill="none"
                                    stroke-width="1.5"
                                    marker-end="url(#timeline-arrow)"
                                    :class="
                                        arrow.late
                                            ? 'stroke-red-600'
                                            : 'stroke-foreground/50'
                                    "
                                />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
            <p class="text-xs text-muted-foreground">
                {{ t('timeline.note') }}
            </p>
        </template>
        <EmptyState
            v-else
            :icon="CalendarRange"
            :title="t('timeline.empty')"
            :description="t('timeline.empty_hint')"
        />

        <details
            v-if="timeline.unscheduled.length"
            class="rounded-xl border bg-card px-4 py-3 text-sm"
        >
            <summary class="cursor-pointer font-medium">
                {{
                    t('timeline.unscheduled', {
                        count: timeline.unscheduled.length,
                    })
                }}
            </summary>
            <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                <li v-for="task in timeline.unscheduled" :key="task.id">
                    <Link
                        :href="showTask(task.id)"
                        class="block truncate hover:underline"
                        >{{ task.title }}</Link
                    >
                </li>
            </ul>
        </details>
    </div>
</template>
