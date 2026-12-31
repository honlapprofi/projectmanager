<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import TextArea from '@/components/app/TextArea.vue';
import UserPicker from '@/components/app/UserPicker.vue';
import LabelPicker from '@/components/tasks/LabelPicker.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { store as storeTask } from '@/routes/projects/tasks';
import { update as updateTask } from '@/routes/tasks';
import type {
    Option,
    Priority,
    Recurrence,
    Task,
    TaskLabel,
    TaskStatus,
    TemplateOption,
    UserSummary,
} from '@/types';

/**
 * Feladat létrehozása / szerkesztése párbeszédablakban.
 */
const props = defineProps<{
    projectId: number;
    task?: Task | null;
    parentId?: number | null;
    statuses: TaskStatus[];
    priorities: Option<Priority>[];
    members: UserSummary[];
    templates?: TemplateOption[];
    labels?: TaskLabel[];
}>();

const open = defineModel<boolean>('open', { required: true });

const defaultStatus = computed(
    () => props.statuses.find((s) => s.is_default)?.id ?? props.statuses[0]?.id,
);

function initialData() {
    return {
        title: props.task?.title ?? '',
        description: props.task?.description ?? '',
        status_id: props.task?.status_id ?? defaultStatus.value ?? null,
        priority: (props.task?.priority ?? 'normal') as Priority,
        start_date: props.task?.start_date ?? '',
        due_date: props.task?.due_date ?? '',
        assignee_ids: props.task?.assignees?.map((u) => u.id) ?? [],
        label_ids: props.task?.labels?.map((l) => l.id) ?? [],
        parent_id: props.task?.parent_id ?? props.parentId ?? null,
        recurrence: (props.task?.recurrence ?? null) as Recurrence | null,
        template_id: null as number | null,
    };
}

const form = useForm(initialData());

watch(open, (isOpen) => {
    if (isOpen) {
        form.defaults(initialData());
        form.reset();
        form.clearErrors();
    }
});

// Projektváltáskor (gyors létrehozás) csak az új projekt tagjai maradhatnak felelősök.
watch(
    () => props.members,
    (members) => {
        const ids = new Set(members.map((m) => m.id));
        form.assignee_ids = form.assignee_ids.filter((id) => ids.has(id));
    },
);

const isEdit = computed(() => Boolean(props.task));
const isSubtask = computed(() => form.parent_id !== null);

const recurrences: Recurrence[] = ['daily', 'weekly', 'monthly', 'yearly'];

const availableTemplates = computed(() =>
    isEdit.value || isSubtask.value ? [] : (props.templates ?? []),
);
const selectedTemplate = computed(() =>
    availableTemplates.value.find((tpl) => tpl.id === form.template_id),
);

function localDate(offsetDays: number): string {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function applyTemplate(): void {
    const tpl = selectedTemplate.value;

    if (!tpl) {
        return;
    }

    form.title = tpl.title;
    form.description = tpl.description ?? '';
    form.priority = tpl.priority;

    if (tpl.due_in_days !== null) {
        form.due_date = localDate(tpl.due_in_days);
    }
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    form.transform((data) => ({
        ...data,
        start_date: data.start_date || null,
        due_date: data.due_date || null,
        recurrence: data.parent_id ? null : data.recurrence,
    }));

    if (props.task) {
        form.submit(updateTask(props.task.id), options);
    } else {
        form.submit(storeTask(props.projectId), options);
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[92dvh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEdit ? t('tasks.edit_title') : t('tasks.create_title')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('tasks.form_description') }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-5" @submit.prevent="submit">
                <slot name="before" />

                <div v-if="availableTemplates.length" class="grid gap-2">
                    <Label for="task-template">{{
                        t('templates.from_template')
                    }}</Label>
                    <NativeSelect
                        id="task-template"
                        v-model="form.template_id"
                        @change="applyTemplate"
                    >
                        <option :value="null">
                            {{ t('templates.none') }}
                        </option>
                        <option
                            v-for="tpl in availableTemplates"
                            :key="tpl.id"
                            :value="tpl.id"
                        >
                            {{ tpl.name }}
                        </option>
                    </NativeSelect>
                    <p
                        v-if="selectedTemplate?.subtasks.length"
                        class="text-xs text-muted-foreground"
                    >
                        {{
                            t('templates.subtasks_hint', {
                                count: selectedTemplate.subtasks.length,
                            })
                        }}
                    </p>
                </div>
                <div class="grid gap-2">
                    <Label for="task-title">{{ t('fields.title') }}</Label>
                    <Input
                        id="task-title"
                        v-model="form.title"
                        required
                        maxlength="255"
                        v-focus
                        :placeholder="t('tasks.title_placeholder')"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="task-status">{{
                            t('fields.status')
                        }}</Label>
                        <NativeSelect id="task-status" v-model="form.status_id">
                            <option
                                v-for="status in statuses"
                                :key="status.id"
                                :value="status.id"
                            >
                                {{ status.name }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.status_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="task-priority">{{
                            t('fields.priority')
                        }}</Label>
                        <NativeSelect
                            id="task-priority"
                            v-model="form.priority"
                        >
                            <option
                                v-for="priority in priorities"
                                :key="priority.value"
                                :value="priority.value"
                            >
                                {{ priority.label }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.priority" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="task-start">{{
                            t('fields.start_date')
                        }}</Label>
                        <Input
                            id="task-start"
                            v-model="form.start_date"
                            type="date"
                        />
                        <InputError :message="form.errors.start_date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="task-due">{{ t('fields.due_date') }}</Label>
                        <Input
                            id="task-due"
                            v-model="form.due_date"
                            type="date"
                            :min="form.start_date || undefined"
                        />
                        <InputError :message="form.errors.due_date" />
                    </div>
                    <div v-if="!isSubtask" class="grid gap-2 sm:col-span-2">
                        <Label for="task-recurrence">{{
                            t('tasks.recurrence.label')
                        }}</Label>
                        <NativeSelect
                            id="task-recurrence"
                            v-model="form.recurrence"
                        >
                            <option :value="null">
                                {{ t('tasks.recurrence.none') }}
                            </option>
                            <option
                                v-for="r in recurrences"
                                :key="r"
                                :value="r"
                            >
                                {{ t(`tasks.recurrence.${r}`) }}
                            </option>
                        </NativeSelect>
                        <p
                            v-if="form.recurrence"
                            class="text-xs text-muted-foreground"
                        >
                            {{ t('tasks.recurrence.hint') }}
                        </p>
                        <InputError :message="form.errors.recurrence" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="task-description">{{
                        t('fields.description')
                    }}</Label>
                    <TextArea
                        id="task-description"
                        v-model="form.description"
                        rows="5"
                        maxlength="20000"
                        :placeholder="t('tasks.description_placeholder')"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-2">
                    <span class="text-sm font-medium">{{
                        t('fields.assignees')
                    }}</span>
                    <UserPicker v-model="form.assignee_ids" :users="members" />
                    <InputError :message="form.errors.assignee_ids" />
                </div>

                <div v-if="labels?.length" class="grid gap-2">
                    <span class="text-sm font-medium">{{
                        t('fields.labels')
                    }}</span>
                    <LabelPicker v-model="form.label_ids" :labels="labels" />
                    <InputError :message="form.errors.label_ids" />
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ isEdit ? t('common.save') : t('tasks.create') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
