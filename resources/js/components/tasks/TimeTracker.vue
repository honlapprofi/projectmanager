<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Clock, Play, Plus, Square, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/composables/useFormat';
import { formatClock, formatDuration, useNow } from '@/composables/useDuration';
import { t } from '@/composables/useI18n';
import { destroy as destroyEntry } from '@/routes/time-entries';
import { start as startTimer } from '@/routes/tasks/timer';
import { store as storeEntry } from '@/routes/tasks/time-entries';
import { stop as stopTimer } from '@/routes/timer';
import type { TaskTime } from '@/types';

/**
 * Időmérés a feladaton: indítás/leállítás, kézi rögzítés, bejegyzések.
 */
const props = defineProps<{ taskId: number; time: TaskTime }>();

const page = usePage();
const now = useNow();
const busy = ref(false);
const manualOpen = ref(false);

const runningHere = computed(
    () => page.props.timer && page.props.timer.task_id === props.taskId,
);

const runningSeconds = computed(() =>
    runningHere.value && page.props.timer
        ? (now.value - Date.parse(page.props.timer.started_at)) / 1000
        : 0,
);

// A szerver összesítése a betöltéskor futó mérést is tartalmazza; a
// másodpercenkénti frissítéshez csak a betöltés óta eltelt időt adjuk hozzá.
const loadedAt = ref(Date.now());
const liveExtra = computed(() =>
    runningHere.value ? Math.max(0, (now.value - loadedAt.value) / 1000) : 0,
);

function toggle(): void {
    busy.value = true;
    const route = runningHere.value ? stopTimer() : startTimer(props.taskId);
    router.post(
        route.url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = false;
                loadedAt.value = Date.now();
            },
        },
    );
}

function today(): string {
    const d = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

const form = useForm({ minutes: 30, date: today(), note: '' });

function addManual(): void {
    form.post(storeEntry(props.taskId).url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.date = today();
            manualOpen.value = false;
            loadedAt.value = Date.now();
        },
    });
}
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header
            class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3"
        >
            <h2 class="inline-flex items-center gap-2 font-semibold">
                <Clock class="size-4" aria-hidden="true" />
                {{ t('time.title') }}
            </h2>
            <div
                v-if="time.can_track"
                class="flex flex-wrap items-center gap-2"
            >
                <Button
                    size="sm"
                    variant="outline"
                    :aria-expanded="manualOpen"
                    @click="manualOpen = !manualOpen"
                >
                    <Plus /> {{ t('time.add_manual') }}
                </Button>
                <Button
                    size="sm"
                    :variant="runningHere ? 'destructive' : 'default'"
                    :disabled="busy"
                    @click="toggle"
                >
                    <Square v-if="runningHere" />
                    <Play v-else />
                    {{
                        runningHere
                            ? `${t('time.stop')} ${formatClock(runningSeconds)}`
                            : t('time.start')
                    }}
                </Button>
            </div>
        </header>

        <dl class="grid grid-cols-2 gap-4 px-4 py-3 text-sm">
            <div>
                <dt class="text-muted-foreground">{{ t('time.total') }}</dt>
                <dd class="text-lg font-semibold tabular-nums">
                    {{ formatDuration(time.total_seconds + liveExtra) }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">{{ t('time.mine') }}</dt>
                <dd class="text-lg font-semibold tabular-nums">
                    {{ formatDuration(time.mine_seconds + liveExtra) }}
                </dd>
            </div>
        </dl>

        <form
            v-if="manualOpen && time.can_track"
            class="grid grid-cols-2 gap-3 border-t px-4 py-3"
            @submit.prevent="addManual"
        >
            <div class="grid gap-1">
                <label for="time-minutes" class="text-xs text-muted-foreground">
                    {{ t('time.minutes') }}
                </label>
                <Input
                    id="time-minutes"
                    v-model.number="form.minutes"
                    type="number"
                    min="1"
                    max="1440"
                    required
                />
                <InputError :message="form.errors.minutes" />
            </div>
            <div class="grid gap-1">
                <label for="time-date" class="text-xs text-muted-foreground">
                    {{ t('time.date') }}
                </label>
                <Input
                    id="time-date"
                    v-model="form.date"
                    type="date"
                    :max="today()"
                    required
                />
                <InputError :message="form.errors.date" />
            </div>
            <div class="col-span-2 grid gap-1">
                <label for="time-note" class="text-xs text-muted-foreground">
                    {{ t('time.note') }}
                </label>
                <Input id="time-note" v-model="form.note" maxlength="255" />
                <InputError :message="form.errors.note" />
            </div>
            <Button
                type="submit"
                class="col-span-2"
                :disabled="form.processing"
            >
                {{ t('common.save') }}
            </Button>
        </form>

        <ul v-if="time.entries.length" class="divide-y border-t text-sm">
            <li
                v-for="entry in time.entries"
                :key="entry.id"
                class="flex items-center gap-3 px-4 py-2"
            >
                <span class="w-24 shrink-0 text-muted-foreground">{{
                    formatDate(entry.started_at)
                }}</span>
                <span class="min-w-0 flex-1 truncate">
                    {{ entry.user }}
                    <span v-if="entry.note" class="text-muted-foreground">
                        · {{ entry.note }}</span
                    >
                </span>
                <span class="shrink-0 font-medium tabular-nums">
                    {{
                        entry.is_running
                            ? t('time.running')
                            : formatDuration(entry.seconds)
                    }}
                </span>
                <ConfirmAction
                    v-if="entry.can.delete && !entry.is_running"
                    :action="destroyEntry(entry.id)"
                    :title="t('time.delete_title')"
                    :description="t('time.delete_description')"
                    :confirm-label="t('common.delete')"
                >
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('time.delete_title')"
                    >
                        <Trash2 class="text-muted-foreground" />
                    </Button>
                </ConfirmAction>
            </li>
        </ul>
        <p v-else class="border-t px-4 py-3 text-sm text-muted-foreground">
            {{ t('time.empty') }}
        </p>
    </section>
</template>
