<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Square } from '@lucide/vue';
import { computed } from 'vue';
import { formatClock, useNow } from '@/composables/useDuration';
import { t } from '@/composables/useI18n';
import { show as showTask } from '@/routes/tasks';
import { stop as stopTimer } from '@/routes/timer';

/**
 * A fejlécben látható futó időmérés, leállító gombbal.
 */
const page = usePage();
const now = useNow();
const timer = computed(() => page.props.timer);
const elapsed = computed(() =>
    timer.value ? (now.value - Date.parse(timer.value.started_at)) / 1000 : 0,
);

function stop(): void {
    router.post(stopTimer().url, {}, { preserveScroll: true });
}
</script>

<template>
    <div
        v-if="timer"
        class="flex min-w-0 shrink items-center gap-1 rounded-md border border-red-500/30 bg-red-500/10 py-1 pr-1 pl-2.5 text-sm"
    >
        <span
            class="size-2 shrink-0 animate-pulse rounded-full bg-red-500"
            aria-hidden="true"
        />
        <Link
            :href="showTask(timer.task_id)"
            class="hidden max-w-40 truncate hover:underline md:block"
            :title="timer.task_title"
            >{{ timer.task_title }}</Link
        >
        <span class="font-medium tabular-nums" role="timer">{{
            formatClock(elapsed)
        }}</span>
        <button
            type="button"
            class="inline-flex size-7 items-center justify-center rounded hover:bg-red-500/20"
            :aria-label="t('time.stop')"
            :title="t('time.stop')"
            @click="stop"
        >
            <Square class="size-3.5 fill-current" />
        </button>
    </div>
</template>
