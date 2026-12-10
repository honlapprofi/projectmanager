<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    LayoutTemplate,
    ListTree,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PriorityBadge from '@/components/app/PriorityBadge.vue';
import TemplateTabs from '@/components/app/TemplateTabs.vue';
import TextArea from '@/components/app/TextArea.vue';
import InputError from '@/components/InputError.vue';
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
import {
    destroy as destroyTemplate,
    index as templatesIndex,
    store as storeTemplate,
    update as updateTemplate,
} from '@/routes/templates';
import type { Option, Priority, TaskTemplate } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.templates'), href: templatesIndex() }],
    },
});

defineProps<{
    templates: TaskTemplate[];
    priorities: Option<Priority>[];
}>();

const open = ref(false);
const editing = ref<TaskTemplate | null>(null);
const subtasksText = ref('');

const form = useForm({
    name: '',
    title: '',
    description: '',
    priority: 'normal' as Priority,
    due_in_days: '' as number | '',
    subtasks: [] as string[],
});

function openDialog(template: TaskTemplate | null = null): void {
    editing.value = template;
    form.defaults({
        name: template?.name ?? '',
        title: template?.title ?? '',
        description: template?.description ?? '',
        priority: template?.priority ?? 'normal',
        due_in_days: template?.due_in_days ?? '',
        subtasks: template?.subtasks ?? [],
    });
    form.reset();
    form.clearErrors();
    subtasksText.value = (template?.subtasks ?? []).join('\n');
    open.value = true;
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        due_in_days: data.due_in_days === '' ? null : data.due_in_days,
        subtasks: subtasksText.value
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean),
    }));

    form.submit(
        editing.value ? updateTemplate(editing.value.id) : storeTemplate(),
        {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        },
    );
}
</script>

<template>
    <Head :title="t('nav.templates')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <TemplateTabs active="tasks" />

        <PageHeader
            :title="t('templates.title')"
            :description="t('templates.description')"
        >
            <template #actions>
                <Button @click="openDialog()"
                    ><Plus /> {{ t('templates.create') }}</Button
                >
            </template>
        </PageHeader>

        <EmptyState
            v-if="!templates.length"
            :icon="LayoutTemplate"
            :title="t('templates.empty')"
            :description="t('templates.empty_hint')"
        />

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="template in templates"
                :key="template.id"
                class="flex flex-col gap-3 rounded-xl border bg-card p-4"
            >
                <header class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-semibold">
                            {{ template.name }}
                        </h2>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ template.title }}
                        </p>
                    </div>
                    <Button
                        v-if="template.can.update"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('common.edit')"
                        @click="openDialog(template)"
                        ><Pencil
                    /></Button>
                    <ConfirmAction
                        v-if="template.can.delete"
                        :action="destroyTemplate(template.id)"
                        :title="t('templates.delete_title')"
                        :description="t('templates.delete_description')"
                        :confirm-label="t('common.delete')"
                    >
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('common.delete')"
                            ><Trash2
                        /></Button>
                    </ConfirmAction>
                </header>
                <div
                    class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                >
                    <PriorityBadge :priority="template.priority" />
                    <span
                        v-if="template.due_in_days !== null"
                        class="inline-flex items-center gap-1"
                    >
                        <CalendarClock class="size-3.5" aria-hidden="true" />
                        {{
                            t('templates.due_in', {
                                days: template.due_in_days,
                            })
                        }}
                    </span>
                    <span
                        v-if="template.subtasks.length"
                        class="inline-flex items-center gap-1"
                    >
                        <ListTree class="size-3.5" aria-hidden="true" />
                        {{
                            t('templates.subtasks_count', {
                                count: template.subtasks.length,
                            })
                        }}
                    </span>
                </div>
                <ul
                    v-if="template.subtasks.length"
                    class="list-inside list-disc text-sm text-muted-foreground"
                >
                    <li
                        v-for="(sub, i) in template.subtasks.slice(0, 5)"
                        :key="i"
                        class="truncate"
                    >
                        {{ sub }}
                    </li>
                    <li v-if="template.subtasks.length > 5" class="list-none">
                        …
                    </li>
                </ul>
                <p
                    v-if="template.creator"
                    class="mt-auto text-xs text-muted-foreground"
                >
                    {{ t('templates.by', { name: template.creator }) }}
                </p>
            </article>
        </div>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="max-h-[92dvh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? t('templates.edit') : t('templates.create')
                }}</DialogTitle>
                <DialogDescription>{{
                    t('templates.form_description')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="tpl-name">{{ t('templates.name') }}</Label>
                    <Input
                        id="tpl-name"
                        v-model="form.name"
                        required
                        maxlength="120"
                        :placeholder="t('templates.name_placeholder')"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="tpl-title">{{ t('fields.title') }}</Label>
                    <Input
                        id="tpl-title"
                        v-model="form.title"
                        required
                        maxlength="255"
                        :placeholder="t('tasks.title_placeholder')"
                    />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="tpl-priority">{{
                            t('fields.priority')
                        }}</Label>
                        <NativeSelect id="tpl-priority" v-model="form.priority">
                            <option
                                v-for="p in priorities"
                                :key="p.value"
                                :value="p.value"
                            >
                                {{ p.label }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.priority" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="tpl-due">{{
                            t('templates.due_in_days')
                        }}</Label>
                        <Input
                            id="tpl-due"
                            v-model.number="form.due_in_days"
                            type="number"
                            min="0"
                            max="3650"
                        />
                        <InputError :message="form.errors.due_in_days" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="tpl-description">{{
                        t('fields.description')
                    }}</Label>
                    <TextArea
                        id="tpl-description"
                        v-model="form.description"
                        rows="4"
                        maxlength="20000"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="tpl-subtasks">{{
                        t('templates.subtasks')
                    }}</Label>
                    <TextArea
                        id="tpl-subtasks"
                        v-model="subtasksText"
                        rows="5"
                        :placeholder="t('templates.subtasks_placeholder')"
                    />
                    <InputError
                        :message="
                            form.errors.subtasks ??
                            Object.entries(form.errors).find(([k]) =>
                                k.startsWith('subtasks.'),
                            )?.[1]
                        "
                    />
                </div>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >{{ t('common.cancel') }}</Button
                    >
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ t('common.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
