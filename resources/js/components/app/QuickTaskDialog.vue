<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import NativeSelect from '@/components/app/NativeSelect.vue';
import TaskFormDialog from '@/components/app/TaskFormDialog.vue';
import { Label } from '@/components/ui/label';
import { t } from '@/composables/useI18n';
import { getJson, quickTaskOpen } from '@/composables/useQuickActions';
import {
    projects as quickProjects,
    taskOptions as quickTaskOptions,
} from '@/routes/quick';
import type {
    Option,
    Priority,
    TaskLabel,
    TaskStatus,
    TemplateOption,
    UserSummary,
} from '@/types';

/**
 * Gyors feladatlétrehozás bárhonnan (N billentyű): projektválasztó + a
 * szokásos feladat űrlap. Az utoljára választott projektet megjegyzi.
 */
type QuickProject = { id: number; name: string; workspace: string | null };
type TaskOptions = {
    members: UserSummary[];
    statuses: TaskStatus[];
    priorities: Option<Priority>[];
    templates: TemplateOption[];
    labels: TaskLabel[];
};

const STORAGE_KEY = 'pm.quick_task_project';

const projects = ref<QuickProject[]>([]);
const projectId = ref<number | null>(null);
const options = ref<TaskOptions>({
    members: [],
    statuses: [],
    priorities: [],
    templates: [],
    labels: [],
});

const ready = computed(
    () => projectId.value !== null && options.value.statuses.length > 0,
);

watch(quickTaskOpen, async (open) => {
    if (!open) {
        return;
    }

    try {
        const response = await getJson<{ data: QuickProject[] }>(
            quickProjects().url,
        );
        projects.value = response.data;
        const remembered = Number(localStorage.getItem(STORAGE_KEY));
        const fromUrl = Number(
            /\/projects\/(\d+)/.exec(window.location.pathname)?.[1],
        );
        const preferred = [fromUrl, remembered].find((id) =>
            projects.value.some((p) => p.id === id),
        );
        projectId.value = preferred ?? projects.value[0]?.id ?? null;

        if (projectId.value === null) {
            quickTaskOpen.value = false;
            toast(t('quick.no_projects'));
        }
    } catch {
        quickTaskOpen.value = false;
        toast.error(t('quick.load_error'));
    }
});

watch(projectId, async (id) => {
    if (id === null) {
        return;
    }

    localStorage.setItem(STORAGE_KEY, String(id));

    try {
        options.value = await getJson<TaskOptions>(quickTaskOptions(id).url);
    } catch {
        quickTaskOpen.value = false;
        toast.error(t('quick.load_error'));
    }
});
</script>

<template>
    <TaskFormDialog
        v-if="ready && projectId !== null"
        v-model:open="quickTaskOpen"
        :project-id="projectId"
        :statuses="options.statuses"
        :priorities="options.priorities"
        :members="options.members"
        :templates="options.templates"
        :labels="options.labels"
    >
        <template #before>
            <div class="grid gap-2">
                <Label for="quick-task-project">{{
                    t('fields.project')
                }}</Label>
                <NativeSelect id="quick-task-project" v-model="projectId">
                    <option v-for="p in projects" :key="p.id" :value="p.id">
                        {{
                            p.workspace ? `${p.workspace} / ${p.name}` : p.name
                        }}
                    </option>
                </NativeSelect>
            </div>
        </template>
    </TaskFormDialog>
</template>
