<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Archive, FolderKanban, Plus, Search, Users } from '@lucide/vue';
import { reactive, watch } from 'vue';
import DueDate from '@/components/app/DueDate.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFreshOnReturn } from '@/composables/useFreshOnReturn';
import { t } from '@/composables/useI18n';
import {
    create as createProject,
    index as projectsIndex,
    show as showProject,
} from '@/routes/projects';
import type { Paginated, Project, Workspace } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.projects'), href: projectsIndex() }],
    },
});

const props = defineProps<{
    projects: Paginated<Project>;
    workspaces: Workspace[];
    filters: {
        search: string;
        workspace: number | null;
        status: 'active' | 'archived';
    };
    can: { create: boolean };
}>();

useFreshOnReturn(['projects', 'workspaces']);

const filters = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;

watch(filters, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            projectsIndex({
                query: {
                    search: filters.search || undefined,
                    workspace: filters.workspace || undefined,
                    status:
                        filters.status === 'archived' ? 'archived' : undefined,
                },
            }).url,
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});

function progress(project: Project): number {
    const total = project.tasks_count ?? 0;

    return total === 0
        ? 0
        : Math.round(((total - (project.open_tasks_count ?? 0)) / total) * 100);
}
</script>

<template>
    <Head :title="t('nav.projects')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('projects.title')"
            :description="t('projects.description')"
        >
            <template #actions>
                <Button v-if="can.create" as-child>
                    <Link
                        :href="
                            createProject({
                                query: {
                                    workspace: filters.workspace || undefined,
                                },
                            })
                        "
                    >
                        <Plus /> {{ t('projects.create') }}
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto]">
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    v-model="filters.search"
                    type="search"
                    class="pl-8"
                    :placeholder="t('projects.search_placeholder')"
                    :aria-label="t('projects.search_placeholder')"
                />
            </div>
            <NativeSelect
                v-model="filters.workspace"
                :aria-label="t('fields.workspace')"
                class="sm:w-56"
            >
                <option :value="null">
                    {{ t('projects.all_workspaces') }}
                </option>
                <option
                    v-for="workspace in workspaces"
                    :key="workspace.id"
                    :value="workspace.id"
                >
                    {{ workspace.name }}
                </option>
            </NativeSelect>
            <NativeSelect
                v-model="filters.status"
                :aria-label="t('fields.status')"
                class="sm:w-40"
            >
                <option value="active">
                    {{ t('projects.status_active') }}
                </option>
                <option value="archived">
                    {{ t('projects.status_archived') }}
                </option>
            </NativeSelect>
        </div>

        <div
            v-if="projects.data.length"
            class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3"
        >
            <Link
                v-for="project in projects.data"
                :key="project.id"
                :href="showProject(project.id)"
                class="group flex flex-col gap-3 rounded-xl border bg-card p-4 transition-colors hover:border-primary/40 hover:bg-accent/30"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-1 size-3 shrink-0 rounded-full"
                        :style="{ backgroundColor: project.color }"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <h2
                            class="truncate font-semibold group-hover:text-primary"
                        >
                            {{ project.name }}
                        </h2>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ project.workspace?.name }}
                        </p>
                    </div>
                    <Archive
                        v-if="project.is_archived"
                        class="size-4 text-muted-foreground"
                        :aria-label="t('projects.status_archived')"
                    />
                </div>
                <p
                    v-if="project.description"
                    class="line-clamp-2 text-sm text-muted-foreground"
                >
                    {{ project.description }}
                </p>
                <div class="flex items-center gap-3">
                    <div
                        class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full rounded-full bg-primary"
                            :style="{ width: `${progress(project)}%` }"
                        />
                    </div>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{
                            t('projects.tasks_done', {
                                done:
                                    (project.tasks_count ?? 0) -
                                    (project.open_tasks_count ?? 0),
                                total: project.tasks_count ?? 0,
                            })
                        }}
                    </span>
                </div>
                <div
                    class="mt-auto flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <Users class="size-4" aria-hidden="true" />
                        {{
                            t('projects.members_count', {
                                count: project.members_count ?? 0,
                            })
                        }}
                    </span>
                    <DueDate :date="project.due_date" />
                </div>
            </Link>
        </div>

        <EmptyState
            v-else
            :icon="FolderKanban"
            :title="t('projects.empty')"
            :description="
                can.create
                    ? t('projects.empty_hint_create')
                    : t('projects.empty_hint')
            "
        />

        <Pagination
            :links="projects.meta.links"
            :from="projects.meta.from"
            :to="projects.meta.to"
            :total="projects.meta.total"
        />
    </div>
</template>
