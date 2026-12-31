<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CornerDownRight,
    ListTree,
    Pencil,
    Plus,
    Repeat,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AvatarStack from '@/components/app/AvatarStack.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DueDate from '@/components/app/DueDate.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import TaskFormDialog from '@/components/app/TaskFormDialog.vue';
import AttachmentList from '@/components/tasks/AttachmentList.vue';
import ClientReportBadge from '@/components/tasks/ClientReportBadge.vue';
import CommentThread from '@/components/tasks/CommentThread.vue';
import DependencyPanel from '@/components/tasks/DependencyPanel.vue';
import LabelBadges from '@/components/tasks/LabelBadges.vue';
import TaskApprovalPanel from '@/components/tasks/TaskApprovalPanel.vue';
import TimeTracker from '@/components/tasks/TimeTracker.vue';
import { Button } from '@/components/ui/button';
import {
    formatDate,
    formatDateTime,
    formatRelative,
} from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { index as projectsIndex, show as showProject } from '@/routes/projects';
import {
    destroy as destroyTask,
    show as showTask,
    status as taskStatus,
} from '@/routes/tasks';
import type {
    AttachmentRules,
    Option,
    Priority,
    Task,
    TaskApproval,
    TaskAttachment,
    TaskComment,
    TaskDependencies,
    TaskLabel,
    TaskStatus,
    TaskTime,
    UserSummary,
} from '@/types';

const props = defineProps<{
    task: Task;
    parent: { id: number; title: string } | null;
    subtasks: Task[];
    members: UserSummary[];
    statuses: TaskStatus[];
    priorities: Option<Priority>[];
    labels: TaskLabel[];
    activity: {
        id: number;
        event: string;
        user: string | null;
        created_at: string;
    }[];
    comments: TaskComment[];
    can_comment: boolean;
    attachments: TaskAttachment[];
    can_attach: boolean;
    attachment_rules: AttachmentRules;
    time: TaskTime | null;
    approval: TaskApproval;
    dependencies: TaskDependencies | null;
}>();

const editOpen = ref(false);
const subtaskOpen = ref(false);
const canUpdate = computed(() => props.task.can?.update ?? false);

function changeStatus(statusId: number): void {
    router.patch(
        taskStatus(props.task.id).url,
        { status_id: statusId },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="task.title" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <nav
            class="flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground"
            :aria-label="t('common.breadcrumbs')"
        >
            <Link :href="projectsIndex()" class="hover:underline">{{
                t('nav.projects')
            }}</Link>
            <span>/</span>
            <Link
                v-if="task.project"
                :href="showProject(task.project.id)"
                class="hover:underline"
                >{{ task.project.name }}</Link
            >
            <template v-if="parent">
                <span>/</span>
                <Link :href="showTask(parent.id)" class="hover:underline">{{
                    parent.title
                }}</Link>
            </template>
        </nav>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="flex flex-col gap-6 lg:col-span-2">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <h1
                        class="text-xl font-semibold tracking-tight break-words sm:text-2xl"
                        :class="
                            task.is_completed
                                ? 'text-muted-foreground line-through'
                                : ''
                        "
                    >
                        {{ task.title }}
                    </h1>
                    <div class="flex shrink-0 gap-2">
                        <Button
                            v-if="canUpdate"
                            variant="outline"
                            @click="editOpen = true"
                        >
                            <Pencil /> {{ t('common.edit') }}
                        </Button>
                        <ConfirmAction
                            v-if="task.can?.delete"
                            :action="destroyTask(task.id)"
                            :title="t('tasks.delete_title')"
                            :description="t('tasks.delete_description')"
                            :confirm-label="t('common.delete')"
                        >
                            <Button
                                variant="outline"
                                size="icon"
                                :aria-label="t('tasks.delete_title')"
                            >
                                <Trash2 class="text-destructive" />
                            </Button>
                        </ConfirmAction>
                    </div>
                </div>

                <ClientReportBadge v-if="task.is_client_report" class="w-fit" />

                <TaskApprovalPanel :task="task" :approval="approval" />

                <section class="rounded-xl border bg-card p-4 sm:p-6">
                    <h2
                        class="mb-2 text-sm font-semibold text-muted-foreground"
                    >
                        {{ t('fields.description') }}
                    </h2>
                    <p
                        v-if="task.description"
                        class="text-sm leading-relaxed break-words whitespace-pre-wrap"
                    >
                        {{ task.description }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ t('tasks.no_description') }}
                    </p>
                </section>

                <section class="rounded-xl border bg-card">
                    <header
                        class="flex items-center justify-between border-b px-4 py-3"
                    >
                        <h2
                            class="inline-flex items-center gap-2 font-semibold"
                        >
                            <ListTree class="size-4" aria-hidden="true" />
                            {{ t('tasks.subtasks') }}
                        </h2>
                        <Button
                            v-if="canUpdate && !task.parent_id"
                            size="sm"
                            variant="outline"
                            @click="subtaskOpen = true"
                        >
                            <Plus /> {{ t('tasks.add_subtask') }}
                        </Button>
                    </header>
                    <ul v-if="subtasks.length" class="divide-y">
                        <li v-for="sub in subtasks" :key="sub.id">
                            <Link
                                :href="showTask(sub.id)"
                                class="flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-accent/40"
                            >
                                <CornerDownRight
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="min-w-0 flex-1 truncate"
                                    :class="
                                        sub.is_completed
                                            ? 'text-muted-foreground line-through'
                                            : ''
                                    "
                                    >{{ sub.title }}</span
                                >
                                <span
                                    class="hidden items-center gap-1.5 text-xs sm:inline-flex"
                                >
                                    <span
                                        class="size-2 rounded-full"
                                        :style="{
                                            backgroundColor: sub.status?.color,
                                        }"
                                    />
                                    {{ sub.status?.name }}
                                </span>
                                <AvatarStack
                                    v-if="sub.assignees?.length"
                                    :users="sub.assignees"
                                    :max="2"
                                />
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="px-4 py-4 text-sm text-muted-foreground">
                        {{ t('tasks.no_subtasks') }}
                    </p>
                </section>

                <DependencyPanel
                    v-if="dependencies"
                    :task-id="task.id"
                    :completed="task.is_completed"
                    :dependencies="dependencies"
                />

                <AttachmentList
                    :task-id="task.id"
                    :attachments="attachments"
                    :can-attach="can_attach"
                    :rules="attachment_rules"
                />

                <CommentThread
                    :task-id="task.id"
                    :comments="comments"
                    :members="members"
                    :can-comment="can_comment"
                />

                <section
                    v-if="activity.length"
                    class="rounded-xl border bg-card"
                >
                    <header class="border-b px-4 py-3">
                        <h2 class="font-semibold">{{ t('tasks.activity') }}</h2>
                    </header>
                    <ol class="divide-y text-sm">
                        <li
                            v-for="item in activity"
                            :key="item.id"
                            class="flex flex-wrap items-center gap-x-2 px-4 py-2.5"
                        >
                            <span class="font-medium">{{
                                item.user ?? t('common.system')
                            }}</span>
                            <span class="text-muted-foreground">{{
                                t(`activity.events.${item.event}`)
                            }}</span>
                            <time
                                class="ml-auto text-xs text-muted-foreground"
                                :datetime="item.created_at"
                                :title="formatDateTime(item.created_at)"
                            >
                                {{ formatRelative(item.created_at) }}
                            </time>
                        </li>
                    </ol>
                </section>
            </div>

            <aside class="flex flex-col gap-4">
                <dl class="grid gap-4 rounded-xl border bg-card p-4 text-sm">
                    <div class="grid gap-1.5">
                        <dt class="text-muted-foreground">
                            {{ t('fields.status') }}
                        </dt>
                        <dd>
                            <NativeSelect
                                v-if="canUpdate"
                                :model-value="task.status_id"
                                :aria-label="t('fields.status')"
                                @update:model-value="
                                    (v) => changeStatus(Number(v))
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
                                class="inline-flex items-center gap-1.5"
                            >
                                <span
                                    class="size-2 rounded-full"
                                    :style="{
                                        backgroundColor: task.status?.color,
                                    }"
                                />
                                {{ task.status?.name }}
                            </span>
                        </dd>
                    </div>
                    <div class="grid gap-1.5">
                        <dt class="text-muted-foreground">
                            {{ t('fields.priority') }}
                        </dt>
                        <dd><PriorityBadge :priority="task.priority" /></dd>
                    </div>
                    <div v-if="task.labels?.length" class="grid gap-1.5">
                        <dt class="text-muted-foreground">
                            {{ t('fields.labels') }}
                        </dt>
                        <dd class="flex flex-wrap gap-1.5">
                            <LabelBadges :labels="task.labels" />
                        </dd>
                    </div>
                    <div v-if="task.recurrence" class="grid gap-1.5">
                        <dt class="text-muted-foreground">
                            {{ t('tasks.recurrence.label') }}
                        </dt>
                        <dd class="inline-flex items-center gap-1.5">
                            <Repeat class="size-4 text-muted-foreground" />
                            {{ t(`tasks.recurrence.${task.recurrence}`) }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-1.5">
                            <dt class="text-muted-foreground">
                                {{ t('fields.start_date') }}
                            </dt>
                            <dd>
                                {{
                                    formatDate(task.start_date) ||
                                    t('common.none')
                                }}
                            </dd>
                        </div>
                        <div class="grid gap-1.5">
                            <dt class="text-muted-foreground">
                                {{ t('fields.due_date') }}
                            </dt>
                            <dd>
                                <DueDate
                                    :date="task.due_date"
                                    :completed="task.is_completed"
                                    class="flex-wrap"
                                />
                            </dd>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <dt class="text-muted-foreground">
                            {{ t('fields.assignees') }}
                        </dt>
                        <dd>
                            <ul
                                v-if="task.assignees?.length"
                                class="flex flex-col gap-1.5"
                            >
                                <li
                                    v-for="user in task.assignees"
                                    :key="user.id"
                                    class="flex items-center gap-2"
                                >
                                    <span
                                        class="inline-flex size-6 items-center justify-center rounded-full bg-primary/10 text-[10px] font-semibold text-primary"
                                        >{{ user.initials }}</span
                                    >
                                    {{ user.name }}
                                </li>
                            </ul>
                            <span v-else class="text-muted-foreground">{{
                                t('common.none')
                            }}</span>
                        </dd>
                    </div>
                    <div v-if="task.completed_at" class="grid gap-1.5">
                        <dt class="text-muted-foreground">
                            {{ t('tasks.completed_at') }}
                        </dt>
                        <dd>{{ formatDateTime(task.completed_at) }}</dd>
                    </div>
                </dl>
                <TimeTracker v-if="time" :task-id="task.id" :time="time" />
                <div
                    class="rounded-xl border bg-card p-4 text-xs text-muted-foreground"
                >
                    <p>
                        {{
                            t('tasks.created_by', {
                                name: task.creator?.name ?? t('common.system'),
                                date: formatDateTime(task.created_at),
                            })
                        }}
                    </p>
                    <p v-if="task.editor" class="mt-1">
                        {{
                            t('tasks.updated_by', {
                                name: task.editor.name,
                                date: formatDateTime(task.updated_at),
                            })
                        }}
                    </p>
                </div>
            </aside>
        </div>
    </div>

    <template v-if="canUpdate">
        <TaskFormDialog
            v-model:open="editOpen"
            :project-id="task.project_id"
            :task="task"
            :statuses="statuses"
            :priorities="priorities"
            :members="members"
            :labels="labels"
        />
        <TaskFormDialog
            v-model:open="subtaskOpen"
            :project-id="task.project_id"
            :parent-id="task.id"
            :statuses="statuses"
            :priorities="priorities"
            :members="members"
            :labels="labels"
        />
    </template>
</template>
