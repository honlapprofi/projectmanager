<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import ColorField from '@/components/app/ColorField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TextArea from '@/components/app/TextArea.vue';
import UserPicker from '@/components/app/UserPicker.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import {
    index as projectsIndex,
    show as showProject,
    store as storeProject,
    update as updateProject,
} from '@/routes/projects';
import type { Project, ProjectTemplateOption } from '@/types';

type FormProject = Project & { member_ids: number[]; owner_id: number | null };
type PickUser = { id: number; name: string; role: string };

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.projects'), href: projectsIndex() }],
    },
});

const props = defineProps<{
    project: FormProject | null;
    defaultWorkspaceId: number | null;
    workspaces: { id: number; name: string }[];
    users: PickUser[];
    ownerRoles: string[];
    statuses: { id: number; name: string; color: string }[];
    templates: ProjectTemplateOption[];
    defaultTemplateId: number | null;
}>();

const form = useForm({
    workspace_id:
        props.project?.workspace_id ??
        props.defaultWorkspaceId ??
        props.workspaces[0]?.id ??
        null,
    name: props.project?.name ?? '',
    description: props.project?.description ?? '',
    color: props.project?.color ?? '#0ea5e9',
    start_date: props.project?.start_date ?? '',
    due_date: props.project?.due_date ?? '',
    owner_id: props.project?.owner_id ?? null,
    member_ids: props.project?.member_ids ?? ([] as number[]),
    status_names: Object.fromEntries(
        props.statuses.map((s) => [
            s.id,
            props.project?.status_names?.[s.id] ?? '',
        ]),
    ) as Record<number, string>,
    template_id: null as number | null,
});

const selectedTemplate = computed(
    () => props.templates.find((tpl) => tpl.id === form.template_id) ?? null,
);

/**
 * Sablon választásakor a szín, a leírás (ha üres vagy az előző sablonból
 * jött) és az oszlopnevek is a sablonból töltődnek.
 */
function applyTemplate(
    next: ProjectTemplateOption | null,
    previous: ProjectTemplateOption | null,
): void {
    if (!next) {
        return;
    }

    form.color = next.color;

    if (!form.description || form.description === previous?.description) {
        form.description = next.description ?? '';
    }

    for (const status of props.statuses) {
        form.status_names[status.id] = next.status_names[status.id] ?? '';
    }
}

watch(
    () => form.template_id,
    (id, previousId) =>
        applyTemplate(
            props.templates.find((tpl) => tpl.id === id) ?? null,
            props.templates.find((tpl) => tpl.id === previousId) ?? null,
        ),
);

if (
    !props.project &&
    props.defaultTemplateId &&
    props.templates.some((tpl) => tpl.id === props.defaultTemplateId)
) {
    form.template_id = props.defaultTemplateId;
    applyTemplate(selectedTemplate.value, null);
}

const owners = computed(() =>
    props.users.filter((u) => props.ownerRoles.includes(u.role)),
);

// A felelős mindig tag is.
watch(
    () => form.owner_id,
    (ownerId) => {
        if (ownerId && !form.member_ids.includes(ownerId)) {
            form.member_ids = [...form.member_ids, ownerId];
        }
    },
);

function submit(): void {
    form.transform(({ template_id, ...data }) => ({
        ...data,
        start_date: data.start_date || null,
        due_date: data.due_date || null,
        ...(props.project ? {} : { template_id }),
    }));

    if (props.project) {
        form.submit(updateProject(props.project.id));
    } else {
        form.submit(storeProject());
    }
}
</script>

<template>
    <Head :title="project ? t('projects.edit') : t('projects.create')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="project ? t('projects.edit') : t('projects.create')"
            :description="t('projects.form_description')"
        />

        <form class="grid max-w-3xl gap-6" @submit.prevent="submit">
            <div
                v-if="!project && templates.length"
                class="grid gap-2 rounded-xl border bg-card p-4 sm:p-6"
            >
                <Label for="p-template">{{
                    t('project_templates.from_template')
                }}</Label>
                <NativeSelect id="p-template" v-model="form.template_id">
                    <option :value="null">
                        {{ t('project_templates.none') }}
                    </option>
                    <option
                        v-for="tpl in templates"
                        :key="tpl.id"
                        :value="tpl.id"
                    >
                        {{ tpl.name }}
                    </option>
                </NativeSelect>
                <p
                    v-if="selectedTemplate"
                    class="text-sm text-muted-foreground"
                >
                    {{
                        t('project_templates.will_create', {
                            count: selectedTemplate.tasks_count,
                        })
                    }}
                </p>
                <InputError :message="form.errors.template_id" />
            </div>

            <div class="grid gap-4 rounded-xl border bg-card p-4 sm:p-6">
                <div class="grid gap-2">
                    <Label for="p-name">{{ t('fields.name') }}</Label>
                    <Input
                        id="p-name"
                        v-model="form.name"
                        required
                        maxlength="160"
                        v-focus
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="p-workspace">{{
                            t('fields.workspace')
                        }}</Label>
                        <NativeSelect
                            id="p-workspace"
                            v-model="form.workspace_id"
                            required
                        >
                            <option
                                v-for="w in workspaces"
                                :key="w.id"
                                :value="w.id"
                            >
                                {{ w.name }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.workspace_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="p-owner">{{ t('fields.owner') }}</Label>
                        <NativeSelect id="p-owner" v-model="form.owner_id">
                            <option :value="null">
                                {{ t('projects.owner_me') }}
                            </option>
                            <option
                                v-for="u in owners"
                                :key="u.id"
                                :value="u.id"
                            >
                                {{ u.name }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.owner_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="p-start">{{
                            t('fields.start_date')
                        }}</Label>
                        <Input
                            id="p-start"
                            v-model="form.start_date"
                            type="date"
                        />
                        <InputError :message="form.errors.start_date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="p-due">{{ t('fields.due_date') }}</Label>
                        <Input
                            id="p-due"
                            v-model="form.due_date"
                            type="date"
                            :min="form.start_date || undefined"
                        />
                        <InputError :message="form.errors.due_date" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="p-description">{{
                        t('fields.description')
                    }}</Label>
                    <TextArea
                        id="p-description"
                        v-model="form.description"
                        rows="4"
                        maxlength="10000"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-2">
                    <Label for="p-color">{{ t('fields.color') }}</Label>
                    <ColorField id="p-color" v-model="form.color" />
                    <InputError :message="form.errors.color" />
                </div>
            </div>

            <div class="grid gap-2 rounded-xl border bg-card p-4 sm:p-6">
                <h2 class="font-semibold">{{ t('projects.members') }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('projects.members_hint') }}
                </p>
                <UserPicker
                    v-model="form.member_ids"
                    :users="users"
                    :locked="form.owner_id ? [form.owner_id] : []"
                />
                <InputError :message="form.errors.member_ids" />
            </div>

            <div class="grid gap-3 rounded-xl border bg-card p-4 sm:p-6">
                <h2 class="font-semibold">
                    {{ t('projects.status_names') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('projects.status_names_hint') }}
                </p>
                <div
                    v-for="status in statuses"
                    :key="status.id"
                    class="grid items-center gap-2 sm:grid-cols-[12rem_1fr]"
                >
                    <Label
                        :for="`p-status-${status.id}`"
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
                        :id="`p-status-${status.id}`"
                        v-model="form.status_names[status.id]"
                        maxlength="60"
                        :placeholder="status.name"
                    />
                    <InputError
                        :message="
                            (form.errors as Record<string, string>)[
                                `status_names.${status.id}`
                            ]
                        "
                        class="sm:col-start-2"
                    />
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    {{ project ? t('common.save') : t('projects.create') }}
                </Button>
                <Button variant="outline" as-child>
                    <Link
                        :href="
                            project ? showProject(project.id) : projectsIndex()
                        "
                        >{{ t('common.cancel') }}</Link
                    >
                </Button>
            </div>
        </form>
    </div>
</template>
