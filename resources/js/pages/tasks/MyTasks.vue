<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Circle, CircleCheck, ChevronDown, ListChecks } from '@lucide/vue';
import { computed, reactive } from 'vue';
import DueDate from '@/components/app/DueDate.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import ApprovalBadge from '@/components/tasks/ApprovalBadge.vue';
import LabelBadges from '@/components/tasks/LabelBadges.vue';
import { t } from '@/composables/useI18n';
import { show as showProject } from '@/routes/projects';
import {
    mine as myTasks,
    show as showTask,
    status as taskStatus,
} from '@/routes/tasks';
import type { Task, TaskStatus } from '@/types';

type GroupKey = 'overdue' | 'today' | 'this_week' | 'later' | 'no_date';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.my_tasks'), href: myTasks() }],
    },
});

const props = defineProps<{
    groups: Record<GroupKey, Task[]>;
    statuses: TaskStatus[];
    scope: 'assigned' | 'projects';
}>();

const order: GroupKey[] = ['overdue', 'today', 'this_week', 'later', 'no_date'];
const collapsed = reactive<Record<string, boolean>>({ later: true });

const total = computed(() =>
    order.reduce((sum, key) => sum + props.groups[key].length, 0),
);
/** A feladat projektjében látható oszlopok (a törölt oszlopok nélkül). */
function statusesFor(task: Task): TaskStatus[] {
    const hidden = task.project?.hidden_status_ids ?? [];
    const visible = props.statuses.filter(
        (s) => !hidden.includes(s.id) || s.id === task.status_id,
    );

    return visible.length ? visible : props.statuses;
}

function doneStatusFor(task: Task): TaskStatus | undefined {
    return statusesFor(task).find((s) => s.is_completed);
}

function setStatus(task: Task, statusId: number): void {
    router.patch(
        taskStatus(task.id).url,
        { status_id: statusId },
        { preserveScroll: true, only: ['groups'] },
    );
}

const tone: Record<GroupKey, string> = {
    overdue: 'text-destructive',
    today: 'text-primary',
    this_week: '',
    later: 'text-muted-foreground',
    no_date: 'text-muted-foreground',
};
</script>

<template>
    <Head :title="t('nav.my_tasks')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('my_tasks.title')"
            :description="
                scope === 'assigned'
                    ? t('my_tasks.description')
                    : t('my_tasks.description_client')
            "
        />

        <EmptyState
            v-if="total === 0"
            :icon="ListChecks"
            :title="t('my_tasks.empty')"
            :description="t('my_tasks.empty_hint')"
        />

        <template v-else>
            <section
                v-for="key in order"
                v-show="groups[key].length"
                :key="key"
                class="rounded-xl border bg-card"
            >
                <button
                    type="button"
                    class="flex w-full items-center gap-2 px-4 py-3 text-left"
                    :aria-expanded="!collapsed[key]"
                    @click="collapsed[key] = !collapsed[key]"
                >
                    <ChevronDown
                        class="size-4 text-muted-foreground transition-transform"
                        :class="collapsed[key] ? '-rotate-90' : ''"
                        aria-hidden="true"
                    />
                    <h2 class="font-semibold" :class="tone[key]">
                        {{ t(`my_tasks.groups.${key}`) }}
                    </h2>
                    <span
                        class="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground"
                        >{{ groups[key].length }}</span
                    >
                </button>

                <ul v-show="!collapsed[key]" class="divide-y border-t">
                    <li
                        v-for="task in groups[key]"
                        :key="task.id"
                        class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5 text-sm sm:flex-nowrap"
                    >
                        <button
                            v-if="task.can?.update && doneStatusFor(task)"
                            type="button"
                            class="shrink-0 text-muted-foreground hover:text-primary"
                            :aria-label="t('my_tasks.complete')"
                            :title="t('my_tasks.complete')"
                            @click="setStatus(task, doneStatusFor(task)!.id)"
                        >
                            <Circle class="size-5" />
                        </button>
                        <CircleCheck
                            v-else
                            class="size-5 shrink-0 text-muted-foreground/40"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="showTask(task.id)"
                                class="block truncate font-medium hover:underline"
                                >{{ task.title }}</Link
                            >
                            <Link
                                v-if="task.project"
                                :href="showProject(task.project.id)"
                                class="block truncate text-xs text-muted-foreground hover:underline"
                                >{{ task.project.name }}</Link
                            >
                        </div>
                        <LabelBadges :labels="task.labels" />
                        <ApprovalBadge
                            v-if="task.approval_state"
                            :state="task.approval_state"
                            :label="task.approval_label"
                            class="hidden sm:inline-flex"
                        />
                        <PriorityBadge
                            :priority="task.priority"
                            class="shrink-0"
                        />
                        <DueDate
                            :date="task.due_date"
                            :completed="task.is_completed"
                            class="shrink-0 text-xs sm:w-44"
                        />
                        <NativeSelect
                            v-if="task.can?.update"
                            :model-value="task.status_id"
                            class="w-full sm:w-40"
                            :aria-label="t('fields.status')"
                            @update:model-value="
                                (v) => setStatus(task, Number(v))
                            "
                        >
                            <option
                                v-for="s in statusesFor(task)"
                                :key="s.id"
                                :value="s.id"
                            >
                                {{
                                    task.project?.status_names?.[s.id] || s.name
                                }}
                            </option>
                        </NativeSelect>
                        <span
                            v-else
                            class="inline-flex shrink-0 items-center gap-1.5 text-xs"
                        >
                            <span
                                class="size-2 rounded-full"
                                :style="{ backgroundColor: task.status?.color }"
                            />
                            {{ task.status?.name }}
                        </span>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
