<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { t } from '@/composables/useI18n';
import { show as showTask } from '@/routes/tasks';
import type { Task } from '@/types';

/**
 * Havi naptár a feladatok határideje (ennek hiányában kezdőnapja) szerint.
 * Kis képernyőn napokra bontott lista jelenik meg.
 */
const props = defineProps<{ tasks: Task[]; month: string }>();
const emit = defineEmits<{ navigate: [month: string] }>();

const WEEKDAYS = ['H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V'];

function pad(n: number): string {
    return String(n).padStart(2, '0');
}

function iso(date: Date): string {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

const first = computed(() => {
    const [y, m] = props.month.split('-').map(Number);

    return new Date(y, m - 1, 1);
});

const title = computed(() =>
    new Intl.DateTimeFormat('hu-HU', { year: 'numeric', month: 'long' }).format(
        first.value,
    ),
);

const todayIso = iso(new Date());

const byDate = computed(() => {
    const map = new Map<string, Task[]>();

    for (const task of props.tasks) {
        const date = task.due_date ?? task.start_date;

        if (!date) {
            continue;
        }

        map.set(date, [...(map.get(date) ?? []), task]);
    }

    return map;
});

const days = computed(() => {
    const start = new Date(first.value);
    start.setDate(1 - ((start.getDay() + 6) % 7));
    const last = new Date(
        first.value.getFullYear(),
        first.value.getMonth() + 1,
        0,
    );
    const end = new Date(last);
    end.setDate(last.getDate() + (6 - ((last.getDay() + 6) % 7)));

    const result: { iso: string; day: number; inMonth: boolean }[] = [];

    for (const d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
        result.push({
            iso: iso(d),
            day: d.getDate(),
            inMonth: d.getMonth() === first.value.getMonth(),
        });
    }

    return result;
});

const agenda = computed(() =>
    days.value.filter((d) => d.inMonth && byDate.value.has(d.iso)),
);

function shift(delta: number): void {
    const d = new Date(
        first.value.getFullYear(),
        first.value.getMonth() + delta,
        1,
    );
    emit('navigate', `${d.getFullYear()}-${pad(d.getMonth() + 1)}`);
}

function goToday(): void {
    const d = new Date();
    emit('navigate', `${d.getFullYear()}-${pad(d.getMonth() + 1)}`);
}

function dayLabel(value: string): string {
    return new Intl.DateTimeFormat('hu-HU', {
        month: 'long',
        day: 'numeric',
        weekday: 'long',
    }).format(new Date(`${value}T12:00:00`));
}
</script>

<template>
    <section class="flex flex-col gap-3">
        <div class="flex items-center gap-2">
            <h2 class="mr-auto text-lg font-semibold capitalize">
                {{ title }}
            </h2>
            <Button variant="outline" size="sm" @click="goToday">
                {{ t('tasks.calendar.today') }}
            </Button>
            <Button
                variant="outline"
                size="icon-sm"
                :aria-label="t('tasks.calendar.previous')"
                @click="shift(-1)"
            >
                <ChevronLeft />
            </Button>
            <Button
                variant="outline"
                size="icon-sm"
                :aria-label="t('tasks.calendar.next')"
                @click="shift(1)"
            >
                <ChevronRight />
            </Button>
        </div>

        <!-- Asztali nézet: havi rács -->
        <div class="hidden overflow-hidden rounded-xl border bg-card md:block">
            <div
                class="grid grid-cols-7 border-b bg-muted/40 text-center text-xs font-medium text-muted-foreground"
            >
                <div v-for="d in WEEKDAYS" :key="d" class="py-2">{{ d }}</div>
            </div>
            <div class="grid grid-cols-7">
                <div
                    v-for="day in days"
                    :key="day.iso"
                    class="min-h-28 border-r border-b p-1.5 [&:nth-child(7n)]:border-r-0"
                    :class="
                        day.inMonth ? '' : 'bg-muted/30 text-muted-foreground'
                    "
                >
                    <span
                        class="inline-flex size-6 items-center justify-center rounded-full text-xs"
                        :class="
                            day.iso === todayIso
                                ? 'bg-primary font-semibold text-primary-foreground'
                                : ''
                        "
                        >{{ day.day }}</span
                    >
                    <ul class="mt-1 flex flex-col gap-1">
                        <li
                            v-for="task in byDate.get(day.iso) ?? []"
                            :key="task.id"
                        >
                            <Link
                                :href="showTask(task.id)"
                                class="flex items-center gap-1.5 truncate rounded px-1.5 py-0.5 text-xs hover:bg-accent"
                                :class="
                                    task.is_completed
                                        ? 'text-muted-foreground line-through'
                                        : task.is_overdue
                                          ? 'text-destructive'
                                          : ''
                                "
                                :title="task.title"
                            >
                                <span
                                    class="size-1.5 shrink-0 rounded-full"
                                    :style="{
                                        backgroundColor: task.status?.color,
                                    }"
                                />
                                <span class="truncate">{{ task.title }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Mobil nézet: napok listája -->
        <div class="md:hidden">
            <ol v-if="agenda.length" class="flex flex-col gap-3">
                <li
                    v-for="day in agenda"
                    :key="day.iso"
                    class="rounded-xl border bg-card"
                >
                    <h3
                        class="border-b px-4 py-2 text-sm font-medium capitalize"
                        :class="day.iso === todayIso ? 'text-primary' : ''"
                    >
                        {{ dayLabel(day.iso) }}
                    </h3>
                    <ul class="divide-y">
                        <li v-for="task in byDate.get(day.iso)" :key="task.id">
                            <Link
                                :href="showTask(task.id)"
                                class="flex items-center gap-2 px-4 py-2.5 text-sm"
                                :class="
                                    task.is_completed
                                        ? 'text-muted-foreground line-through'
                                        : ''
                                "
                            >
                                <span
                                    class="size-2 shrink-0 rounded-full"
                                    :style="{
                                        backgroundColor: task.status?.color,
                                    }"
                                />
                                {{ task.title }}
                            </Link>
                        </li>
                    </ul>
                </li>
            </ol>
            <p
                v-else
                class="rounded-xl border bg-card p-4 text-sm text-muted-foreground"
            >
                {{ t('tasks.calendar.empty') }}
            </p>
        </div>
    </section>
</template>
