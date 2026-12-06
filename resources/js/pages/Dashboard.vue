<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { AlarmClock, CalendarRange, FolderKanban, ListTodo } from '@lucide/vue';
import AvatarStack from '@/components/app/AvatarStack.vue';
import DueDate from '@/components/app/DueDate.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import StatCard from '@/components/app/StatCard.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { formatRelative } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { dashboard } from '@/routes';
import { index as projectsIndex, show as showProject } from '@/routes/projects';
import { show as showTask } from '@/routes/tasks';
import type { Project, Task } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.dashboard'), href: dashboard() }],
    },
});

defineProps<{
    stats: {
        active_projects: number;
        open_tasks: number;
        overdue_tasks: number;
        due_this_week: number;
    };
    upcomingTasks: Task[];
    recentTasks: Task[];
    projects: Project[];
    scope: 'assigned' | 'projects';
}>();

function progress(project: Project): number {
    const total = project.tasks_count ?? 0;

    if (total === 0) {
        return 0;
    }

    return Math.round(
        ((total - (project.open_tasks_count ?? 0)) / total) * 100,
    );
}
</script>

<template>
    <Head :title="t('nav.dashboard')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('dashboard.title')"
            :description="
                scope === 'assigned'
                    ? t('dashboard.subtitle_assigned')
                    : t('dashboard.subtitle_projects')
            "
        />

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard
                :label="t('dashboard.stats.active_projects')"
                :value="stats.active_projects"
                :icon="FolderKanban"
                :href="projectsIndex()"
            />
            <StatCard
                :label="t('dashboard.stats.open_tasks')"
                :value="stats.open_tasks"
                :icon="ListTodo"
            />
            <StatCard
                :label="t('dashboard.stats.overdue')"
                :value="stats.overdue_tasks"
                :icon="AlarmClock"
                :tone="stats.overdue_tasks > 0 ? 'danger' : 'default'"
            />
            <StatCard
                :label="t('dashboard.stats.due_this_week')"
                :value="stats.due_this_week"
                :icon="CalendarRange"
                :tone="stats.due_this_week > 0 ? 'warning' : 'default'"
            />
        </div>

        <div class="grid gap-6 xl:grid-cols-5">
            <section class="rounded-xl border bg-card xl:col-span-3">
                <header
                    class="flex items-center justify-between border-b px-4 py-3"
                >
                    <h2 class="font-semibold">{{ t('dashboard.upcoming') }}</h2>
                </header>
                <ul v-if="upcomingTasks.length" class="divide-y">
                    <li v-for="task in upcomingTasks" :key="task.id">
                        <Link
                            :href="showTask(task.id)"
                            class="flex flex-col gap-2 px-4 py-3 transition-colors hover:bg-accent/50 sm:flex-row sm:items-center sm:gap-4"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{ task.title }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ task.project?.name }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge
                                    v-if="task.status"
                                    :name="task.status.name"
                                    :color="task.status.color"
                                />
                                <PriorityBadge :priority="task.priority" />
                                <DueDate
                                    :date="task.due_date"
                                    :completed="task.is_completed"
                                />
                            </div>
                        </Link>
                    </li>
                </ul>
                <div v-else class="p-4">
                    <EmptyState
                        :icon="CalendarRange"
                        :title="t('dashboard.no_upcoming')"
                        :description="t('dashboard.no_upcoming_hint')"
                    />
                </div>
            </section>

            <section class="rounded-xl border bg-card xl:col-span-2">
                <header
                    class="flex items-center justify-between border-b px-4 py-3"
                >
                    <h2 class="font-semibold">
                        {{ t('dashboard.active_projects') }}
                    </h2>
                    <Link
                        :href="projectsIndex()"
                        class="text-sm text-primary hover:underline"
                        >{{ t('common.view_all') }}</Link
                    >
                </header>
                <ul v-if="projects.length" class="divide-y">
                    <li v-for="project in projects" :key="project.id">
                        <Link
                            :href="showProject(project.id)"
                            class="block px-4 py-3 transition-colors hover:bg-accent/50"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="size-2.5 shrink-0 rounded-full"
                                    :style="{ backgroundColor: project.color }"
                                    aria-hidden="true"
                                />
                                <span
                                    class="min-w-0 flex-1 truncate font-medium"
                                    >{{ project.name }}</span
                                >
                                <DueDate
                                    v-if="project.due_date"
                                    :date="project.due_date"
                                />
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <div
                                    class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
                                    role="progressbar"
                                    :aria-valuenow="progress(project)"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                >
                                    <div
                                        class="h-full rounded-full bg-primary transition-all"
                                        :style="{
                                            width: `${progress(project)}%`,
                                        }"
                                    />
                                </div>
                                <span
                                    class="text-xs text-muted-foreground tabular-nums"
                                    >{{ progress(project) }}%</span
                                >
                            </div>
                        </Link>
                    </li>
                </ul>
                <div v-else class="p-4">
                    <EmptyState
                        :icon="FolderKanban"
                        :title="t('dashboard.no_projects')"
                    />
                </div>
            </section>
        </div>

        <section class="rounded-xl border bg-card">
            <header class="border-b px-4 py-3">
                <h2 class="font-semibold">{{ t('dashboard.recent') }}</h2>
            </header>
            <ul v-if="recentTasks.length" class="divide-y">
                <li v-for="task in recentTasks" :key="task.id">
                    <Link
                        :href="showTask(task.id)"
                        class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-accent/50"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ task.title }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ task.project?.name }} ·
                                {{ t('common.updated') }}
                                {{ formatRelative(task.updated_at) }}
                            </p>
                        </div>
                        <AvatarStack
                            v-if="task.assignees?.length"
                            :users="task.assignees"
                        />
                    </Link>
                </li>
            </ul>
            <p
                v-else
                class="px-4 py-6 text-center text-sm text-muted-foreground"
            >
                {{ t('dashboard.no_recent') }}
            </p>
        </section>
    </div>
</template>
