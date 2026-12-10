<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ChevronDown, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ColorField from '@/components/app/ColorField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TextArea from '@/components/app/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import {
    index as projectTemplatesIndex,
    store as storeTemplate,
    update as updateTemplate,
} from '@/routes/project-templates';
import type { Option, Priority, ProjectTemplate, Recurrence } from '@/types';

type Status = {
    id: number;
    name: string;
    color: string;
    is_default: boolean;
    is_completed: boolean;
};

/** Szerkesztés közbeni feladat: az alfeladatok egy szövegmezőben, soronként. */
type Row = {
    key: number;
    title: string;
    description: string;
    status_id: number | null;
    priority: Priority;
    recurrence: Recurrence | '';
    start_offset_days: number | '';
    due_offset_days: number | '';
    subtasks: string;
    open: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('nav.templates'), href: projectTemplatesIndex() },
        ],
    },
});

const props = defineProps<{
    template: ProjectTemplate | null;
    statuses: Status[];
    priorities: Option<Priority>[];
    recurrences: Option<Recurrence>[];
}>();

let nextKey = 0;

function toRow(task?: NonNullable<ProjectTemplate['tasks']>[number]): Row {
    return {
        key: nextKey++,
        title: task?.title ?? '',
        description: task?.description ?? '',
        // Az alapállapot a „null” opció (az alapállapotba kerül).
        status_id:
            task?.status_id && task.status_id !== defaultStatus?.id
                ? task.status_id
                : null,
        priority: task?.priority ?? 'normal',
        recurrence: task?.recurrence ?? '',
        start_offset_days: task?.start_offset_days ?? '',
        due_offset_days: task?.due_offset_days ?? '',
        subtasks: (task?.subtasks ?? []).join('\n'),
        open: false,
    };
}

const defaultStatus =
    props.statuses.find((s) => s.is_default) ?? props.statuses[0];

const rows = ref<Row[]>(
    (props.template?.tasks ?? []).map((task) => toRow(task)),
);

const form = useForm({
    name: props.template?.name ?? '',
    description: props.template?.description ?? '',
    color: props.template?.color ?? '#0ea5e9',
    status_names: Object.fromEntries(
        props.statuses.map((s) => [
            s.id,
            props.template?.status_names?.[s.id] ?? '',
        ]),
    ) as Record<number, string>,
    hidden_status_ids: [
        ...(props.template?.hidden_status_ids ?? []),
    ] as number[],
});

const visibleStatuses = computed(() => {
    const visible = props.statuses.filter(
        (s) => !form.hidden_status_ids.includes(s.id),
    );

    return visible.length ? visible : props.statuses;
});

/** A sablonnal indított projekt alap oszlopa (az elrejtettek nélkül). */
const effectiveDefault = computed(
    () =>
        visibleStatuses.value.find((s) => s.is_default) ??
        visibleStatuses.value.find((s) => !s.is_completed) ??
        visibleStatuses.value[0],
);

/** Elrejtett vagy alap oszlopú feladat az „alap oszlop” (null) értéket kapja. */
function normalizeRows(): void {
    for (const row of rows.value) {
        if (
            row.status_id !== null &&
            (row.status_id === effectiveDefault.value?.id ||
                !visibleStatuses.value.some((s) => s.id === row.status_id))
        ) {
            row.status_id = null;
        }
    }
}

normalizeRows();

function setVisible(statusId: number, visible: boolean): void {
    const hidden = form.hidden_status_ids.filter((id) => id !== statusId);

    // Legalább egy oszlop maradjon látható.
    if (!visible && hidden.length + 1 >= props.statuses.length) {
        return;
    }

    form.hidden_status_ids = visible ? hidden : [...hidden, statusId];
    normalizeRows();
}

const errors = (): Record<string, string> =>
    form.errors as Record<string, string>;

function rowError(index: number, field: string): string | undefined {
    return errors()[`tasks.${index}.${field}`];
}

function subtaskError(index: number): string | undefined {
    return (
        errors()[`tasks.${index}.subtasks`] ??
        Object.entries(errors()).find(([k]) =>
            k.startsWith(`tasks.${index}.subtasks.`),
        )?.[1]
    );
}

function addRow(): void {
    rows.value.push(toRow());
}

function removeRow(index: number): void {
    rows.value.splice(index, 1);
}

function moveRow(index: number, delta: -1 | 1): void {
    const target = index + delta;

    if (target < 0 || target >= rows.value.length) {
        return;
    }

    const [row] = rows.value.splice(index, 1);
    rows.value.splice(target, 0, row);
}

function statusLabel(status: Status): string {
    const custom = form.status_names[status.id]?.trim();

    return custom || status.name;
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        tasks: rows.value.map((row) => ({
            title: row.title,
            description: row.description || null,
            status_id: row.status_id,
            priority: row.priority,
            recurrence: row.recurrence || null,
            start_offset_days:
                row.start_offset_days === '' ? null : row.start_offset_days,
            due_offset_days:
                row.due_offset_days === '' ? null : row.due_offset_days,
            subtasks: row.subtasks
                .split('\n')
                .map((line) => line.trim())
                .filter(Boolean),
        })),
    }));

    form.submit(
        props.template ? updateTemplate(props.template.id) : storeTemplate(),
        {
            onError: (errs) => {
                // A hibás feladatsorok kinyílnak, hogy a hiba látsszon.
                Object.keys(errs).forEach((key) => {
                    const match = /^tasks\.(\d+)\.(description|subtasks)/.exec(
                        key,
                    );

                    if (match) {
                        const row = rows.value[Number(match[1])];

                        if (row) {
                            row.open = true;
                        }
                    }
                });
            },
        },
    );
}
</script>

<template>
    <Head
        :title="
            template
                ? t('project_templates.edit')
                : t('project_templates.create')
        "
    />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="
                template
                    ? t('project_templates.edit')
                    : t('project_templates.create')
            "
            :description="t('project_templates.form_description')"
        />

        <form class="grid max-w-4xl gap-6" @submit.prevent="submit">
            <div class="grid gap-4 rounded-xl border bg-card p-4 sm:p-6">
                <div class="grid gap-2">
                    <Label for="pt-name">{{
                        t('project_templates.name')
                    }}</Label>
                    <Input
                        id="pt-name"
                        v-model="form.name"
                        required
                        maxlength="120"
                        :placeholder="t('project_templates.name_placeholder')"
                        v-focus
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="pt-description">{{
                        t('fields.description')
                    }}</Label>
                    <TextArea
                        id="pt-description"
                        v-model="form.description"
                        rows="3"
                        maxlength="10000"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="pt-color">{{ t('fields.color') }}</Label>
                    <ColorField id="pt-color" v-model="form.color" />
                    <InputError :message="form.errors.color" />
                </div>
            </div>

            <div class="grid gap-3 rounded-xl border bg-card p-4 sm:p-6">
                <h2 class="font-semibold">
                    {{ t('project_templates.columns') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('project_templates.columns_hint') }}
                </p>
                <InputError :message="form.errors.hidden_status_ids" />
                <div
                    v-for="status in statuses"
                    :key="status.id"
                    class="grid grid-cols-[auto_1fr] items-center gap-x-3 gap-y-2 sm:grid-cols-[auto_12rem_1fr]"
                    :class="
                        form.hidden_status_ids.includes(status.id)
                            ? 'opacity-50'
                            : ''
                    "
                >
                    <input
                        type="checkbox"
                        class="size-4 accent-primary"
                        :checked="!form.hidden_status_ids.includes(status.id)"
                        :aria-label="
                            t('projects.column_visible', { name: status.name })
                        "
                        @change="
                            setVisible(
                                status.id,
                                ($event.target as HTMLInputElement).checked,
                            );
                            ($event.target as HTMLInputElement).checked =
                                !form.hidden_status_ids.includes(status.id);
                        "
                    />
                    <Label
                        :for="`pt-status-${status.id}`"
                        class="flex items-center gap-2"
                    >
                        <span
                            class="size-2.5 shrink-0 rounded-full"
                            :style="{ backgroundColor: status.color }"
                            aria-hidden="true"
                        />
                        {{ status.name }}
                    </Label>
                    <Input
                        :id="`pt-status-${status.id}`"
                        v-model="form.status_names[status.id]"
                        maxlength="60"
                        :placeholder="status.name"
                        :disabled="form.hidden_status_ids.includes(status.id)"
                        class="col-span-2 sm:col-span-1"
                    />
                    <InputError
                        :message="errors()[`status_names.${status.id}`]"
                        class="col-span-2 sm:col-start-3"
                    />
                </div>
            </div>

            <div class="grid gap-3 rounded-xl border bg-card p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="space-y-1">
                        <h2 class="font-semibold">
                            {{ t('project_templates.tasks') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ t('project_templates.tasks_hint') }}
                        </p>
                    </div>
                </div>

                <p
                    v-if="!rows.length"
                    class="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground"
                >
                    {{ t('project_templates.no_tasks') }}
                </p>

                <ol class="grid gap-3">
                    <li
                        v-for="(row, index) in rows"
                        :key="row.key"
                        class="grid gap-3 rounded-lg border bg-background/50 p-3"
                    >
                        <div class="flex items-start gap-2">
                            <span
                                class="mt-2 w-6 shrink-0 text-right text-sm text-muted-foreground tabular-nums"
                                >{{ index + 1 }}.</span
                            >
                            <div class="grid min-w-0 flex-1 gap-1">
                                <Label
                                    :for="`pt-task-${row.key}`"
                                    class="sr-only"
                                    >{{
                                        t('project_templates.task_title')
                                    }}</Label
                                >
                                <Input
                                    :id="`pt-task-${row.key}`"
                                    v-model="row.title"
                                    required
                                    maxlength="255"
                                    :placeholder="
                                        t('project_templates.task_title')
                                    "
                                />
                                <InputError
                                    :message="rowError(index, 'title')"
                                />
                            </div>
                            <div class="flex shrink-0 items-center">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :disabled="index === 0"
                                    :aria-label="t('project_templates.move_up')"
                                    @click="moveRow(index, -1)"
                                    ><ArrowUp
                                /></Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :disabled="index === rows.length - 1"
                                    :aria-label="
                                        t('project_templates.move_down')
                                    "
                                    @click="moveRow(index, 1)"
                                    ><ArrowDown
                                /></Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="
                                        t('project_templates.remove_task')
                                    "
                                    @click="removeRow(index)"
                                    ><Trash2
                                /></Button>
                            </div>
                        </div>

                        <div
                            class="grid gap-3 sm:ml-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5"
                        >
                            <div class="grid gap-1">
                                <Label
                                    :for="`pt-status-of-${row.key}`"
                                    class="text-xs"
                                    >{{ t('project_templates.column') }}</Label
                                >
                                <NativeSelect
                                    :id="`pt-status-of-${row.key}`"
                                    v-model="row.status_id"
                                >
                                    <option :value="null">
                                        {{
                                            effectiveDefault
                                                ? statusLabel(effectiveDefault)
                                                : ''
                                        }}
                                    </option>
                                    <option
                                        v-for="status in visibleStatuses.filter(
                                            (s) =>
                                                s.id !== effectiveDefault?.id,
                                        )"
                                        :key="status.id"
                                        :value="status.id"
                                    >
                                        {{ statusLabel(status) }}
                                    </option>
                                </NativeSelect>
                                <InputError
                                    :message="rowError(index, 'status_id')"
                                />
                            </div>
                            <div class="grid gap-1">
                                <Label
                                    :for="`pt-priority-${row.key}`"
                                    class="text-xs"
                                    >{{ t('fields.priority') }}</Label
                                >
                                <NativeSelect
                                    :id="`pt-priority-${row.key}`"
                                    v-model="row.priority"
                                >
                                    <option
                                        v-for="p in priorities"
                                        :key="p.value"
                                        :value="p.value"
                                    >
                                        {{ p.label }}
                                    </option>
                                </NativeSelect>
                            </div>
                            <div class="grid gap-1">
                                <Label
                                    :for="`pt-start-${row.key}`"
                                    class="text-xs"
                                    >{{
                                        t('project_templates.start_offset')
                                    }}</Label
                                >
                                <Input
                                    :id="`pt-start-${row.key}`"
                                    v-model.number="row.start_offset_days"
                                    type="number"
                                    min="0"
                                    max="3650"
                                    :title="t('project_templates.offset_hint')"
                                />
                                <InputError
                                    :message="
                                        rowError(index, 'start_offset_days')
                                    "
                                />
                            </div>
                            <div class="grid gap-1">
                                <Label
                                    :for="`pt-due-${row.key}`"
                                    class="text-xs"
                                    >{{
                                        t('project_templates.due_offset')
                                    }}</Label
                                >
                                <Input
                                    :id="`pt-due-${row.key}`"
                                    v-model.number="row.due_offset_days"
                                    type="number"
                                    min="0"
                                    max="3650"
                                    :title="t('project_templates.offset_hint')"
                                />
                                <InputError
                                    :message="
                                        rowError(index, 'due_offset_days')
                                    "
                                />
                            </div>
                            <div class="grid gap-1">
                                <Label
                                    :for="`pt-recurrence-${row.key}`"
                                    class="text-xs"
                                    >{{
                                        t('project_templates.recurrence')
                                    }}</Label
                                >
                                <NativeSelect
                                    :id="`pt-recurrence-${row.key}`"
                                    v-model="row.recurrence"
                                >
                                    <option value="">
                                        {{
                                            t('project_templates.no_recurrence')
                                        }}
                                    </option>
                                    <option
                                        v-for="r in recurrences"
                                        :key="r.value"
                                        :value="r.value"
                                    >
                                        {{ r.label }}
                                    </option>
                                </NativeSelect>
                            </div>
                        </div>

                        <div class="sm:ml-8">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                                :aria-expanded="row.open"
                                @click="row.open = !row.open"
                            >
                                <ChevronDown
                                    class="size-4 transition"
                                    :class="row.open ? 'rotate-180' : ''"
                                    aria-hidden="true"
                                />
                                {{ t('project_templates.details') }}
                                <span v-if="row.subtasks.trim()" class="text-xs"
                                    >({{
                                        row.subtasks
                                            .split('\n')
                                            .filter((l) => l.trim()).length
                                    }})</span
                                >
                            </button>
                            <div v-if="row.open" class="mt-3 grid gap-3">
                                <div class="grid gap-1">
                                    <Label
                                        :for="`pt-desc-${row.key}`"
                                        class="text-xs"
                                        >{{ t('fields.description') }}</Label
                                    >
                                    <TextArea
                                        :id="`pt-desc-${row.key}`"
                                        v-model="row.description"
                                        rows="3"
                                        maxlength="20000"
                                    />
                                    <InputError
                                        :message="
                                            rowError(index, 'description')
                                        "
                                    />
                                </div>
                                <div class="grid gap-1">
                                    <Label
                                        :for="`pt-subtasks-${row.key}`"
                                        class="text-xs"
                                        >{{
                                            t('project_templates.subtasks')
                                        }}</Label
                                    >
                                    <TextArea
                                        :id="`pt-subtasks-${row.key}`"
                                        v-model="row.subtasks"
                                        rows="4"
                                        :placeholder="
                                            t(
                                                'project_templates.subtasks_placeholder',
                                            )
                                        "
                                    />
                                    <InputError
                                        :message="subtaskError(index)"
                                    />
                                </div>
                            </div>
                        </div>
                    </li>
                </ol>

                <div>
                    <Button type="button" variant="outline" @click="addRow">
                        <Plus /> {{ t('project_templates.add_task') }}
                    </Button>
                </div>
                <InputError :message="errors()['tasks']" />
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    {{ t('common.save') }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="projectTemplatesIndex()">{{
                        t('common.cancel')
                    }}</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
