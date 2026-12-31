<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Archive,
    ArchiveRestore,
    ArrowDownUp,
    Bug,
    CalendarDays,
    CalendarRange,
    Columns3,
    CopyPlus,
    List,
    ListTodo,
    MoreHorizontal,
    Pencil,
    Plus,
    Search,
    Trash2,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import AvatarStack from '@/components/app/AvatarStack.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DueDate from '@/components/app/DueDate.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import RetainerBar from '@/components/app/RetainerBar.vue';
import ApprovalBadge from '@/components/tasks/ApprovalBadge.vue';
import TaskFormDialog from '@/components/app/TaskFormDialog.vue';
import BulkTaskBar from '@/components/tasks/BulkTaskBar.vue';
import TaskBoard from '@/components/tasks/TaskBoard.vue';
import ClientReportBadge from '@/components/tasks/ClientReportBadge.vue';
import LabelBadges from '@/components/tasks/LabelBadges.vue';
import TaskCalendar from '@/components/tasks/TaskCalendar.vue';
import TaskTimeline from '@/components/tasks/TaskTimeline.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/composables/useFormat';
import { useFreshOnReturn } from '@/composables/useFreshOnReturn';
import { t } from '@/composables/useI18n';
import {
    archive as archiveProject,
    destroy as destroyProject,
    edit as editProject,
    index as projectsIndex,
    restore as restoreProject,
    saveAsTemplate,
    show as showProject,
} from '@/routes/projects';
import { create as bugReport } from '@/routes/bug-reports';
import { show as showTask, status as taskStatus } from '@/routes/tasks';
import type {
    TemplateOption,
    Option,
    Paginated,
    Priority,
    Project,
    RetainerStatus,
    Task,
    TaskLabel,
    TaskStatus,
    Timeline,
} from '@/types';

type Filters = {
    search: string;
    status: number | null;
    priority: string | null;
    assignee: string | null;
    due: string | null;
    label: number | null;
    sort: string;
    direction: string;
    completed: boolean;
};

type View = 'list' | 'board' | 'calendar' | 'timeline';

const props = defineProps<{
    project: Project;
    view: View;
    month: string;
    tasks: Paginated<Task> | null;
    items: Task[] | null;
    timeline: Timeline | null;
    canReportBug: boolean;
    statuses: TaskStatus[];
    priorities: Option<Priority>[];
    labels: TaskLabel[];
    templates: TemplateOption[];
    filters: Filters;
    retainer: RetainerStatus | null;
}>();

// Masik lapon tortent valtozas (pl. visszaallitas a Lomtarbol) is latszodjon.
useFreshOnReturn([
    'project',
    'tasks',
    'items',
    'timeline',
    'statuses',
    'retainer',
]);

const filters = reactive<Filters>({ ...props.filters });
const createOpen = ref(false);
const members = computed(() => props.project.members ?? []);
const canWork = computed(() => props.project.can?.create_task ?? false);
let timer: ReturnType<typeof setTimeout> | undefined;

const views: { value: View; icon: typeof List }[] = [
    { value: 'board', icon: Columns3 },
    { value: 'calendar', icon: CalendarDays },
    { value: 'timeline', icon: CalendarRange },
    { value: 'list', icon: List },
];

function visit(view: View, month?: string): void {
    router.get(
        showProject(props.project.id, {
            query: {
                view: view !== 'board' ? view : undefined,
                month: view === 'calendar' ? month : undefined,
                search: filters.search || undefined,
                priority: filters.priority || undefined,
                assignee: filters.assignee || undefined,
                due: filters.due || undefined,
                label: filters.label || undefined,
            },
        }).url,
        {},
        { preserveState: true, preserveScroll: true },
    );
}

watch(filters, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            showProject(props.project.id, {
                query: {
                    view: props.view !== 'board' ? props.view : undefined,
                    month: props.view === 'calendar' ? props.month : undefined,
                    search: filters.search || undefined,
                    status: filters.status || undefined,
                    priority: filters.priority || undefined,
                    assignee: filters.assignee || undefined,
                    due: filters.due || undefined,
                    label: filters.label || undefined,
                    sort:
                        filters.sort !== 'position' ? filters.sort : undefined,
                    direction:
                        filters.direction !== 'asc'
                            ? filters.direction
                            : undefined,
                    completed: filters.completed ? undefined : 0,
                },
            }).url,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['tasks', 'items', 'timeline', 'filters'],
            },
        );
    }, 300);
});

// Tomeges muvelet: csak az aktualis oldalon latszo feladatok jelolhetok ki.
const selected = ref<number[]>([]);
const pageIds = computed(() => props.tasks?.data.map((task) => task.id) ?? []);
const allSelected = computed(
    () =>
        pageIds.value.length > 0 &&
        selected.value.length === pageIds.value.length,
);

watch(pageIds, (ids) => {
    selected.value = selected.value.filter((id) => ids.includes(id));
});

function toggleAll(): void {
    selected.value = allSelected.value ? [] : [...pageIds.value];
}

function changeStatus(task: Task, statusId: number): void {
    router.patch(
        taskStatus(task.id).url,
        { status_id: statusId },
        { preserveScroll: true, only: ['tasks'] },
    );
}

const hasFilters = computed(() =>
    Boolean(
        filters.search ||
        filters.status ||
        filters.priority ||
        filters.assignee ||
        filters.due ||
        filters.label,
    ),
);

/** A szurok szama nezetenkent mas, es cimke nelkul az a valaszto elmarad. */
const filterColumns = computed(() => {
    const count =
        3 + (props.view === 'list' ? 1 : 0) + (props.labels.length ? 1 : 0);

    return {
        3: 'lg:grid-cols-3 2xl:grid-cols-[minmax(14rem,1fr)_repeat(3,minmax(0,11rem))]',
        4: 'lg:grid-cols-4 2xl:grid-cols-[minmax(14rem,1fr)_repeat(4,minmax(0,11rem))]',
        5: 'lg:grid-cols-5 2xl:grid-cols-[minmax(14rem,1fr)_repeat(5,minmax(0,11rem))]',
    }[count];
});

function resetFilters(): void {
    Object.assign(filters, {
        search: '',
        status: null,
        priority: null,
        assignee: null,
        due: null,
        label: null,
    });
}
</script>

<template>
    <Head :title="project.name" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <nav
            class="text-sm text-muted-foreground"
            :aria-label="t('common.breadcrumbs')"
        >
            <Link :href="projectsIndex()" class="hover:underline">{{
                t('nav.projects')
            }}</Link>
            <span class="mx-1.5">/</span>
            <span>{{ project.workspace?.name }}</span>
        </nav>

        <PageHeader :title="project.name" :description="project.description">
            <template #before-title>
                <span
                    class="size-3 shrink-0 rounded-full"
                    :style="{ backgroundColor: project.color }"
                    aria-hidden="true"
                />
            </template>
            <template #after-title>
                <span
                    v-if="project.is_archived"
                    class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                    >{{ t('projects.status_archived') }}</span
                >
            </template>
            <template #actions>
                <Button v-if="canReportBug" as-child>
                    <Link :href="bugReport({ query: { project: project.id } })"
                        ><Bug /> {{ t('bug_report.button') }}</Link
                    >
                </Button>
                <Button v-if="canWork" @click="createOpen = true">
                    <Plus /> {{ t('tasks.create') }}
                </Button>
                <DropdownMenu v-if="project.can?.update || project.can?.delete">
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="outline"
                            size="icon"
                            :aria-label="t('common.more_actions')"
                        >
                            <MoreHorizontal />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-52">
                        <DropdownMenuItem v-if="project.can?.update" as-child>
                            <Link
                                :href="editProject(project.id)"
                                class="cursor-pointer"
                            >
                                <Pencil class="mr-2 size-4" />
                                {{ t('projects.edit') }}
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            v-if="project.can?.update && !project.is_archived"
                            class="cursor-pointer"
                            @click="
                                router.post(
                                    archiveProject(project.id).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            "
                        >
                            <Archive class="mr-2 size-4" />
                            {{ t('projects.archive') }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            v-if="project.can?.update && project.is_archived"
                            class="cursor-pointer"
                            @click="
                                router.post(
                                    restoreProject(project.id).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            "
                        >
                            <ArchiveRestore class="mr-2 size-4" />
                            {{ t('projects.restore') }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            v-if="project.can?.update"
                            class="cursor-pointer"
                            @click="router.post(saveAsTemplate(project.id).url)"
                        >
                            <CopyPlus class="mr-2 size-4" />
                            {{ t('project_templates.save_as_template') }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <ConfirmAction
                    v-if="project.can?.delete"
                    :action="destroyProject(project.id)"
                    :title="t('projects.delete_title')"
                    :description="t('projects.delete_description')"
                    :confirm-label="t('common.delete')"
                >
                    <Button
                        variant="outline"
                        size="icon"
                        :aria-label="t('projects.delete_title')"
                    >
                        <Trash2 class="text-destructive" />
                    </Button>
                </ConfirmAction>
            </template>
        </PageHeader>

        <dl
            class="grid grid-cols-2 gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-4"
        >
            <div>
                <dt class="text-muted-foreground">{{ t('fields.owner') }}</dt>
                <dd class="font-medium">
                    {{ project.owner?.name ?? t('common.none') }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">
                    {{ t('fields.start_date') }}
                </dt>
                <dd class="font-medium">
                    {{ formatDate(project.start_date) || t('common.none') }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">
                    {{ t('fields.due_date') }}
                </dt>
                <dd class="font-medium">
                    <DueDate :date="project.due_date" />
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">
                    {{ t('projects.members') }}
                </dt>
                <dd class="mt-0.5">
                    <AvatarStack :users="members" :max="6" />
                </dd>
            </div>
        </dl>

        <RetainerBar
            v-if="retainer"
            class="rounded-xl border bg-card p-4"
            :retainer="retainer"
            :label="t('retainers.project_bar', { name: retainer.name })"
        />

        <section class="flex flex-col gap-4">
            <div
                class="inline-flex w-fit rounded-lg border bg-card p-1"
                role="tablist"
                :aria-label="t('tasks.views.label')"
            >
                <button
                    v-for="option in views"
                    :key="option.value"
                    type="button"
                    role="tab"
                    :aria-selected="view === option.value"
                    class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition"
                    :class="
                        view === option.value
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="visit(option.value, month)"
                >
                    <component :is="option.icon" class="size-4" />
                    {{ t(`tasks.views.${option.value}`) }}
                </button>
            </div>
            <div class="grid gap-2 sm:grid-cols-2" :class="filterColumns">
                <div class="relative sm:col-span-full 2xl:col-span-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="filters.search"
                        type="search"
                        class="pl-8"
                        :placeholder="t('tasks.search_placeholder')"
                        :aria-label="t('tasks.search_placeholder')"
                    />
                </div>
                <NativeSelect
                    v-if="view === 'list'"
                    v-model="filters.status"
                    :aria-label="t('fields.status')"
                >
                    <option :value="null">
                        {{ t('tasks.filter.all_statuses') }}
                    </option>
                    <option v-for="s in statuses" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </option>
                </NativeSelect>
                <NativeSelect
                    v-model="filters.priority"
                    :aria-label="t('fields.priority')"
                >
                    <option :value="null">
                        {{ t('tasks.filter.all_priorities') }}
                    </option>
                    <option
                        v-for="p in priorities"
                        :key="p.value"
                        :value="p.value"
                    >
                        {{ p.label }}
                    </option>
                </NativeSelect>
                <NativeSelect
                    v-model="filters.assignee"
                    :aria-label="t('fields.assignees')"
                >
                    <option :value="null">
                        {{ t('tasks.filter.all_assignees') }}
                    </option>
                    <option value="me">{{ t('tasks.filter.mine') }}</option>
                    <option
                        v-for="m in members"
                        :key="m.id"
                        :value="String(m.id)"
                    >
                        {{ m.name }}
                    </option>
                </NativeSelect>
                <NativeSelect
                    v-model="filters.due"
                    :aria-label="t('fields.due_date')"
                >
                    <option :value="null">
                        {{ t('tasks.filter.any_due') }}
                    </option>
                    <option value="overdue">
                        {{ t('tasks.filter.overdue') }}
                    </option>
                    <option value="today">{{ t('tasks.filter.today') }}</option>
                    <option value="week">{{ t('tasks.filter.week') }}</option>
                    <option value="none">{{ t('tasks.filter.no_due') }}</option>
                </NativeSelect>
                <NativeSelect
                    v-if="labels.length"
                    v-model="filters.label"
                    :aria-label="t('fields.labels')"
                >
                    <option :value="null">
                        {{ t('tasks.filter.all_labels') }}
                    </option>
                    <option v-for="l in labels" :key="l.id" :value="l.id">
                        {{ l.name }}
                    </option>
                </NativeSelect>
            </div>
            <div
                v-if="view === 'list'"
                class="flex flex-wrap items-center gap-3 text-sm"
            >
                <label class="inline-flex items-center gap-2">
                    <input
                        v-model="filters.completed"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    {{ t('tasks.filter.show_completed') }}
                </label>
                <span class="inline-flex items-center gap-2">
                    <ArrowDownUp
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <NativeSelect
                        v-model="filters.sort"
                        :aria-label="t('tasks.sort.label')"
                        class="w-40"
                    >
                        <option value="position">
                            {{ t('tasks.sort.position') }}
                        </option>
                        <option value="due_date">
                            {{ t('tasks.sort.due_date') }}
                        </option>
                        <option value="priority">
                            {{ t('tasks.sort.priority') }}
                        </option>
                        <option value="title">
                            {{ t('tasks.sort.title') }}
                        </option>
                        <option value="created_at">
                            {{ t('tasks.sort.created_at') }}
                        </option>
                    </NativeSelect>
                    <NativeSelect
                        v-model="filters.direction"
                        :aria-label="t('tasks.sort.direction')"
                        class="w-32"
                    >
                        <option value="asc">{{ t('tasks.sort.asc') }}</option>
                        <option value="desc">{{ t('tasks.sort.desc') }}</option>
                    </NativeSelect>
                </span>
                <Button
                    v-if="hasFilters"
                    variant="ghost"
                    size="sm"
                    @click="resetFilters"
                >
                    {{ t('tasks.filter.reset') }}
                </Button>
            </div>

            <TaskBoard
                v-if="view === 'board' && items"
                :tasks="items"
                :statuses="statuses"
                :can-move="canWork"
                :can-manage-columns="
                    (project.can?.update ?? false) && !project.is_archived
                "
                :project-id="project.id"
            />

            <TaskCalendar
                v-else-if="view === 'calendar' && items"
                :tasks="items"
                :month="month"
                @navigate="(m) => visit('calendar', m)"
            />

            <TaskTimeline
                v-else-if="view === 'timeline' && timeline"
                :timeline="timeline"
            />

            <div
                v-else-if="tasks && tasks.data.length"
                class="overflow-x-auto rounded-xl border bg-card"
            >
                <label
                    v-if="canWork"
                    class="flex items-center gap-3 border-b bg-muted/40 px-4 py-2.5 text-sm md:hidden"
                >
                    <input
                        type="checkbox"
                        class="size-5 accent-primary"
                        :checked="allSelected"
                        @change="toggleAll"
                    />
                    {{ t('tasks.bulk.select_all') }}
                </label>
                <table class="hidden w-full text-sm md:table">
                    <thead
                        class="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase"
                    >
                        <tr>
                            <th v-if="canWork" class="w-10 py-2 pl-4">
                                <input
                                    type="checkbox"
                                    class="block size-4 accent-primary"
                                    :aria-label="t('tasks.bulk.select_all')"
                                    :checked="allSelected"
                                    :indeterminate="
                                        selected.length > 0 && !allSelected
                                    "
                                    @change="toggleAll"
                                />
                            </th>
                            <th class="min-w-52 px-4 py-2 font-medium">
                                {{ t('fields.title') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('fields.status') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('fields.priority') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('fields.due_date') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('fields.assignees') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="task in tasks.data"
                            :key="task.id"
                            class="hover:bg-accent/40"
                            :class="
                                selected.includes(task.id) ? 'bg-primary/5' : ''
                            "
                        >
                            <td v-if="canWork" class="py-2.5 pl-4">
                                <input
                                    v-model="selected"
                                    type="checkbox"
                                    class="block size-4 accent-primary"
                                    :value="task.id"
                                    :aria-label="
                                        t('tasks.bulk.select_one', {
                                            title: task.title,
                                        })
                                    "
                                />
                            </td>
                            <td class="max-w-0 px-4 py-2.5">
                                <Link
                                    :href="showTask(task.id)"
                                    class="block truncate font-medium hover:text-primary"
                                    :class="
                                        task.is_completed
                                            ? 'text-muted-foreground line-through'
                                            : ''
                                    "
                                    >{{ task.title }}</Link
                                >
                                <span
                                    v-if="task.subtasks_count"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{
                                        t('tasks.subtasks_count', {
                                            count: task.subtasks_count,
                                        })
                                    }}
                                </span>
                                <ClientReportBadge
                                    v-if="task.is_client_report"
                                    class="mt-1 ml-1"
                                />
                                <ApprovalBadge
                                    v-if="task.approval_state"
                                    :state="task.approval_state"
                                    :label="task.approval_label"
                                    class="mt-1 ml-1"
                                />
                                <span
                                    v-if="task.labels?.length"
                                    class="mt-1 flex flex-wrap gap-1"
                                    ><LabelBadges :labels="task.labels"
                                /></span>
                            </td>
                            <td class="px-4 py-2.5">
                                <NativeSelect
                                    v-if="task.can?.update"
                                    :model-value="task.status_id"
                                    class="w-40"
                                    :aria-label="t('fields.status')"
                                    @update:model-value="
                                        (v) => changeStatus(task, Number(v))
                                    "
                                >
                                    <option
                                        v-for="s in statuses"
                                        :key="s.id"
                                        :value="s.id"
                                    >
                                        {{ s.name }}
                                    </option>
                                </NativeSelect>
                                <span
                                    v-else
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
                            </td>
                            <td class="px-4 py-2.5">
                                <PriorityBadge :priority="task.priority" />
                            </td>
                            <td class="px-4 py-2.5">
                                <DueDate
                                    :date="task.due_date"
                                    :completed="task.is_completed"
                                />
                            </td>
                            <td class="px-4 py-2.5">
                                <AvatarStack
                                    v-if="task.assignees?.length"
                                    :users="task.assignees"
                                />
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                    >{{ t('common.none') }}</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>

                <ul class="divide-y md:hidden">
                    <li
                        v-for="task in tasks.data"
                        :key="task.id"
                        class="flex flex-col gap-2 p-4"
                        :class="
                            selected.includes(task.id) ? 'bg-primary/5' : ''
                        "
                    >
                        <div class="flex items-start gap-3">
                            <input
                                v-if="canWork"
                                v-model="selected"
                                type="checkbox"
                                class="mt-0.5 size-5 shrink-0 accent-primary"
                                :value="task.id"
                                :aria-label="
                                    t('tasks.bulk.select_one', {
                                        title: task.title,
                                    })
                                "
                            />
                            <Link
                                :href="showTask(task.id)"
                                class="min-w-0 font-medium break-words"
                                :class="
                                    task.is_completed
                                        ? 'text-muted-foreground line-through'
                                        : ''
                                "
                                >{{ task.title }}</Link
                            >
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs"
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
                            <LabelBadges :labels="task.labels" />
                            <ApprovalBadge
                                v-if="task.approval_state"
                                :state="task.approval_state"
                                :label="task.approval_label"
                            />
                            <DueDate
                                :date="task.due_date"
                                :completed="task.is_completed"
                            />
                            <AvatarStack
                                v-if="task.assignees?.length"
                                :users="task.assignees"
                                class="ml-auto"
                            />
                        </div>
                    </li>
                </ul>
            </div>

            <EmptyState
                v-else-if="tasks"
                :icon="ListTodo"
                :title="
                    hasFilters ? t('tasks.empty_filtered') : t('tasks.empty')
                "
                :description="
                    canWork && !hasFilters ? t('tasks.empty_hint') : undefined
                "
            >
                <Button
                    v-if="canWork && !hasFilters"
                    @click="createOpen = true"
                >
                    <Plus /> {{ t('tasks.create') }}
                </Button>
            </EmptyState>

            <Pagination
                v-if="tasks"
                :links="tasks.meta.links"
                :from="tasks.meta.from"
                :to="tasks.meta.to"
                :total="tasks.meta.total"
            />

            <BulkTaskBar
                v-if="view === 'list' && canWork && selected.length"
                v-model:selected="selected"
                :project-id="project.id"
                :statuses="statuses"
                :members="members"
            />
        </section>
    </div>

    <TaskFormDialog
        v-if="canWork"
        v-model:open="createOpen"
        :project-id="project.id"
        :statuses="statuses"
        :priorities="priorities"
        :members="members"
        :templates="templates"
        :labels="labels"
    />
</template>
