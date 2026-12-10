<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MoreHorizontal, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { VueDraggable } from 'vue-draggable-plus';
import DeleteColumnDialog from '@/components/tasks/DeleteColumnDialog.vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/composables/useI18n';
import { move as moveTask } from '@/routes/tasks';
import type { Task, TaskStatus } from '@/types';

/**
 * Kanban-tábla: oszloponként egy státusz, a kártyák húzással mozgathatók
 * oszlopok között és oszlopon belül. Érintőképernyőn rövid nyomva tartás
 * után indul a húzás, így a görgetés nem akad. Asztali nézetben az oszlopok
 * egyenlő arányban kitöltik a teljes szélességet (bármennyi oszlop esetén),
 * 16rem alá nem szűkülnek, ilyenkor vízszintesen görget a tábla.
 */
const props = defineProps<{
    tasks: Task[];
    statuses: TaskStatus[];
    canMove: boolean;
    /** A projekt oszlopai kezelhetők (törlés ebből a projektből). */
    canManageColumns?: boolean;
    projectId?: number;
}>();

const deleteOpen = ref(false);
const deleting = ref<TaskStatus | null>(null);

function askDelete(status: TaskStatus): void {
    deleting.value = status;
    deleteOpen.value = true;
}

type Column = { status: TaskStatus; tasks: Task[] };

const columns = ref<Column[]>([]);

function build(): void {
    columns.value = props.statuses.map((status) => ({
        status,
        tasks: props.tasks
            .filter((task) => task.status_id === status.id)
            .sort((a, b) => a.position - b.position || a.id - b.id),
    }));
}

watch(() => [props.tasks, props.statuses], build, { immediate: true });

type SortableEnd = {
    item: HTMLElement;
    to: HTMLElement;
    from: HTMLElement;
    newIndex?: number;
    oldIndex?: number;
};

function onEnd(event: SortableEnd): void {
    const taskId = Number(event.item.dataset.taskId);
    const statusId = Number(event.to.dataset.statusId);
    const index = event.newIndex ?? 0;

    if (event.from === event.to && event.oldIndex === event.newIndex) {
        return;
    }

    router.patch(
        moveTask(taskId).url,
        { status_id: statusId, index },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['items'],
            onError: build,
        },
    );
}
</script>

<template>
    <div
        class="-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-3 overflow-x-auto overflow-y-hidden px-4 pb-2 md:mx-0 md:scroll-px-0 md:px-0"
    >
        <section
            v-for="column in columns"
            :key="column.status.id"
            class="flex w-[85vw] max-w-80 shrink-0 snap-start flex-col rounded-xl border bg-muted/40 sm:w-auto sm:max-w-none sm:min-w-64 sm:flex-1 sm:basis-0"
        >
            <header class="flex items-center gap-2 px-3 py-2.5">
                <span
                    class="size-2.5 rounded-full"
                    :style="{ backgroundColor: column.status.color }"
                    aria-hidden="true"
                />
                <h3 class="text-sm font-semibold">{{ column.status.name }}</h3>
                <span
                    class="ml-auto rounded-full bg-background px-2 text-xs text-muted-foreground"
                    >{{ column.tasks.length }}</span
                >
                <DropdownMenu
                    v-if="canManageColumns && projectId && columns.length > 1"
                >
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            class="-my-1 -mr-1.5"
                            :aria-label="
                                t('projects.columns.menu', {
                                    name: column.status.name,
                                })
                            "
                        >
                            <MoreHorizontal />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-48">
                        <DropdownMenuItem
                            class="text-destructive focus:text-destructive"
                            @select="askDelete(column.status)"
                        >
                            <Trash2 class="text-destructive" />
                            {{ t('projects.columns.delete') }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </header>
            <VueDraggable
                v-model="column.tasks"
                group="tasks"
                :data-status-id="column.status.id"
                :disabled="!canMove"
                :animation="150"
                :delay="180"
                :delay-on-touch-only="true"
                ghost-class="opacity-40"
                class="flex min-h-24 flex-1 flex-col gap-2 px-2 pb-2"
                @end="onEnd"
            >
                <TaskCard
                    v-for="task in column.tasks"
                    :key="task.id"
                    :task="task"
                    :draggable="canMove"
                    :data-task-id="task.id"
                />
            </VueDraggable>
            <p
                v-if="!column.tasks.length"
                class="pointer-events-none -mt-20 mb-8 px-3 text-center text-xs text-muted-foreground"
            >
                {{ t('tasks.board.empty_column') }}
            </p>
        </section>
    </div>

    <DeleteColumnDialog
        v-if="canManageColumns && projectId"
        v-model:open="deleteOpen"
        :project-id="projectId"
        :status="deleting"
        :statuses="statuses"
    />
</template>
