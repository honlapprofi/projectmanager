<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FolderKanban, SearchX } from '@lucide/vue';
import DueDate from '@/components/app/DueDate.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import { t } from '@/composables/useI18n';
import { search } from '@/routes';
import { show as showProject } from '@/routes/projects';
import { show as showTask } from '@/routes/tasks';
import type { Project, Task } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.search'), href: search() }],
    },
});

defineProps<{
    term: string;
    minLength: number;
    projects: Project[];
    tasks: Task[];
}>();
</script>

<template>
    <Head :title="t('nav.search')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="
                term ? t('search.results_for', { term }) : t('search.title')
            "
            :description="
                term.length < minLength
                    ? t('search.hint', { min: minLength })
                    : undefined
            "
        />

        <template v-if="term.length >= minLength">
            <EmptyState
                v-if="!projects.length && !tasks.length"
                :icon="SearchX"
                :title="t('search.no_results')"
                :description="t('search.no_results_hint')"
            />

            <section v-if="projects.length" class="rounded-xl border bg-card">
                <header class="border-b px-4 py-3">
                    <h2 class="font-semibold">
                        {{ t('search.projects', { count: projects.length }) }}
                    </h2>
                </header>
                <ul class="divide-y">
                    <li v-for="project in projects" :key="project.id">
                        <Link
                            :href="showProject(project.id)"
                            class="flex items-center gap-3 px-4 py-3 hover:bg-accent/40"
                        >
                            <FolderKanban
                                class="size-4 shrink-0"
                                :style="{ color: project.color }"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1 truncate font-medium">{{
                                project.name
                            }}</span>
                            <span
                                class="hidden truncate text-xs text-muted-foreground sm:inline"
                                >{{ project.workspace?.name }}</span
                            >
                            <span
                                v-if="project.is_archived"
                                class="text-xs text-muted-foreground"
                                >{{ t('projects.status_archived') }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </section>

            <section v-if="tasks.length" class="rounded-xl border bg-card">
                <header class="border-b px-4 py-3">
                    <h2 class="font-semibold">
                        {{ t('search.tasks', { count: tasks.length }) }}
                    </h2>
                </header>
                <ul class="divide-y">
                    <li v-for="task in tasks" :key="task.id">
                        <Link
                            :href="showTask(task.id)"
                            class="flex flex-col gap-1.5 px-4 py-3 hover:bg-accent/40 sm:flex-row sm:items-center sm:gap-3"
                        >
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate font-medium"
                                    :class="
                                        task.is_completed
                                            ? 'text-muted-foreground line-through'
                                            : ''
                                    "
                                >
                                    {{ task.title }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ task.project?.name }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1.5 text-xs"
                                >
                                    <span
                                        class="size-2 rounded-full"
                                        :style="{
                                            backgroundColor: task.status?.color,
                                        }"
                                    />
                                    {{ task.status?.name }}
                                </span>
                                <PriorityBadge :priority="task.priority" />
                                <DueDate
                                    :date="task.due_date"
                                    :completed="task.is_completed"
                                />
                            </div>
                        </Link>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
