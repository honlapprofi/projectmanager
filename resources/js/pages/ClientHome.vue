<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, Bug, CircleCheck } from '@lucide/vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { dashboard } from '@/routes';
import { create as bugReport } from '@/routes/bug-reports';
import { show as showProject } from '@/routes/projects';
import { mine as myTasks, show as showTask } from '@/routes/tasks';

/**
 * Az ugyfel kezdolapja. Szandekosan rovid: elol az, amiben neki kell lepnie.
 */
type ClientTask = {
    id: number;
    title: string;
    project: { name: string; color: string };
    status: { name: string; color: string };
    due_date: string | null;
    requested_at: string | null;
    completed_at: string | null;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.dashboard'), href: dashboard() }],
    },
});

defineProps<{
    waiting: ClientTask[];
    inProgress: ClientTask[];
    inProgressCount: number;
    completed: ClientTask[];
    projects: {
        id: number;
        name: string;
        color: string;
        tasks_count: number;
        done_count: number;
    }[];
    canReportBug: boolean;
}>();

const page = usePage();
</script>

<template>
    <Head :title="t('nav.dashboard')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('client_home.title', { name: page.props.auth.user.name })"
            :description="t('client_home.description')"
        >
            <template #actions>
                <Button v-if="canReportBug" as-child variant="outline">
                    <Link :href="bugReport()"
                        ><Bug /> {{ t('bug_report.button') }}</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <section
            class="rounded-xl border bg-card"
            :class="waiting.length ? 'border-primary/50' : ''"
        >
            <header v-if="waiting.length" class="border-b px-4 py-3">
                <h2 class="flex items-center gap-2 font-semibold">
                    <BadgeCheck
                        class="size-5 text-primary"
                        aria-hidden="true"
                    />
                    {{ t('client_home.waiting') }}
                    <span
                        class="rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground tabular-nums"
                        >{{ waiting.length }}</span
                    >
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ t('client_home.waiting_hint') }}
                </p>
            </header>
            <ul v-if="waiting.length" class="divide-y">
                <li
                    v-for="task in waiting"
                    :key="task.id"
                    class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center"
                >
                    <div class="min-w-0 flex-1">
                        <p class="font-medium break-words">{{ task.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ task.project.name }}
                            <template v-if="task.requested_at">
                                ·
                                {{
                                    t('client_home.waiting_since', {
                                        date: formatDate(task.requested_at),
                                    })
                                }}
                            </template>
                        </p>
                    </div>
                    <Button as-child class="w-full sm:w-auto">
                        <Link
                            :href="showTask(task.id)"
                            :aria-label="`${t('client_home.waiting_open')}: ${task.title}`"
                            >{{ t('client_home.waiting_open') }} <ArrowRight
                        /></Link>
                    </Button>
                </li>
            </ul>
            <p
                v-else
                class="flex items-center gap-2 px-4 py-4 text-sm text-muted-foreground"
            >
                <CircleCheck
                    class="size-5 shrink-0 text-green-600 dark:text-green-400"
                    aria-hidden="true"
                />
                {{ t('client_home.waiting_empty') }}
            </p>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card">
                <header
                    class="flex items-center justify-between gap-3 border-b px-4 py-3"
                >
                    <h2 class="font-semibold">
                        {{ t('client_home.in_progress') }}
                    </h2>
                    <Link
                        v-if="inProgressCount > inProgress.length"
                        :href="myTasks()"
                        class="text-sm text-primary hover:underline"
                        >{{
                            t('client_home.in_progress_all', {
                                count: inProgressCount,
                            })
                        }}</Link
                    >
                </header>
                <ul v-if="inProgress.length" class="divide-y">
                    <li v-for="task in inProgress" :key="task.id">
                        <Link
                            :href="showTask(task.id)"
                            class="flex flex-wrap items-center gap-x-3 gap-y-1.5 px-4 py-3 transition-colors hover:bg-accent/50"
                        >
                            <div class="min-w-0 flex-1 basis-48">
                                <p class="font-medium break-words">
                                    {{ task.title }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ task.project.name }}
                                    <template v-if="task.due_date">
                                        ·
                                        {{
                                            t('client_home.expected', {
                                                date: formatDate(task.due_date),
                                            })
                                        }}
                                    </template>
                                </p>
                            </div>
                            <StatusBadge
                                :name="task.status.name"
                                :color="task.status.color"
                            />
                        </Link>
                    </li>
                </ul>
                <p v-else class="px-4 py-4 text-sm text-muted-foreground">
                    {{ t('client_home.in_progress_empty') }}
                </p>
            </section>

            <section class="rounded-xl border bg-card">
                <header class="border-b px-4 py-3">
                    <h2 class="font-semibold">
                        {{ t('client_home.completed') }}
                    </h2>
                </header>
                <ul v-if="completed.length" class="divide-y">
                    <li v-for="task in completed" :key="task.id">
                        <Link
                            :href="showTask(task.id)"
                            class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-accent/50"
                        >
                            <CircleCheck
                                class="mt-0.5 size-4 shrink-0 text-green-600 dark:text-green-400"
                                aria-hidden="true"
                            />
                            <div class="min-w-0">
                                <p class="font-medium break-words">
                                    {{ task.title }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ task.project.name }} ·
                                    {{
                                        t('client_home.completed_at', {
                                            date: formatDate(task.completed_at),
                                        })
                                    }}
                                </p>
                            </div>
                        </Link>
                    </li>
                </ul>
                <p v-else class="px-4 py-4 text-sm text-muted-foreground">
                    {{ t('client_home.completed_empty') }}
                </p>
            </section>
        </div>

        <section class="rounded-xl border bg-card">
            <header class="border-b px-4 py-3">
                <h2 class="font-semibold">{{ t('client_home.projects') }}</h2>
            </header>
            <ul v-if="projects.length" class="divide-y">
                <li v-for="project in projects" :key="project.id">
                    <Link
                        :href="showProject(project.id)"
                        class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-accent/50"
                    >
                        <span
                            class="size-2.5 shrink-0 rounded-full"
                            :style="{ backgroundColor: project.color }"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1 truncate font-medium">{{
                            project.name
                        }}</span>
                        <span
                            class="shrink-0 text-xs text-muted-foreground tabular-nums"
                            >{{
                                t('client_home.progress', {
                                    done: project.done_count,
                                    total: project.tasks_count,
                                })
                            }}</span
                        >
                    </Link>
                </li>
            </ul>
            <p v-else class="px-4 py-4 text-sm text-muted-foreground">
                {{ t('client_home.no_projects') }}
            </p>
        </section>
    </div>
</template>
