<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Hourglass, ListTree } from '@lucide/vue';
import AvatarStack from '@/components/app/AvatarStack.vue';
import DueDate from '@/components/app/DueDate.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import ApprovalBadge from '@/components/tasks/ApprovalBadge.vue';
import ClientReportBadge from '@/components/tasks/ClientReportBadge.vue';
import LabelBadges from '@/components/tasks/LabelBadges.vue';
import { t } from '@/composables/useI18n';
import { show as showTask } from '@/routes/tasks';
import type { Task } from '@/types';

/**
 * Feladatkártya a Kanban-táblán.
 */
defineProps<{ task: Task; draggable?: boolean }>();
</script>

<template>
    <article
        class="group rounded-lg border bg-card p-3 text-sm shadow-xs transition hover:border-primary/40"
        :class="draggable ? 'cursor-grab active:cursor-grabbing' : ''"
    >
        <Link
            :href="showTask(task.id)"
            class="block font-medium break-words hover:text-primary"
            :class="
                task.is_completed ? 'text-muted-foreground line-through' : ''
            "
            >{{ task.title }}</Link
        >
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <PriorityBadge :priority="task.priority" />
            <LabelBadges :labels="task.labels" />
            <ClientReportBadge v-if="task.is_client_report" />
            <ApprovalBadge
                v-if="task.approval_state"
                :state="task.approval_state"
                :label="task.approval_label"
            />
            <DueDate
                v-if="task.due_date"
                :date="task.due_date"
                :completed="task.is_completed"
            />
            <span
                v-if="task.waiting_for_count && !task.is_completed"
                class="inline-flex items-center gap-1 text-xs text-amber-700 dark:text-amber-400"
                :title="
                    t('dependencies.waiting', { count: task.waiting_for_count })
                "
            >
                <Hourglass class="size-3.5" aria-hidden="true" />
                {{ task.waiting_for_count }}
            </span>
            <span
                v-if="task.subtasks_count"
                class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                :title="
                    t('tasks.subtasks_count', { count: task.subtasks_count })
                "
            >
                <ListTree class="size-3.5" aria-hidden="true" />
                {{ task.subtasks_count }}
            </span>
            <AvatarStack
                v-if="task.assignees?.length"
                :users="task.assignees"
                :max="3"
                class="ml-auto"
            />
        </div>
    </article>
</template>
