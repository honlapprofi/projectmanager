<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { FolderKanban, Pencil, Plus, Shapes, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ColorField from '@/components/app/ColorField.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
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
import { t } from '@/composables/useI18n';
import { index as projectsIndex } from '@/routes/projects';
import {
    destroy as destroyWorkspace,
    index as workspacesIndex,
    store as storeWorkspace,
    update as updateWorkspace,
} from '@/routes/workspaces';
import type { Workspace } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.workspaces'), href: workspacesIndex() }],
    },
});

defineProps<{
    workspaces: Workspace[];
    can: { create: boolean; manage: boolean };
}>();

const dialogOpen = ref(false);
const editing = ref<Workspace | null>(null);
const form = useForm({ name: '', description: '', color: '#6366f1' });

function openDialog(workspace: Workspace | null = null): void {
    editing.value = workspace;
    form.defaults({
        name: workspace?.name ?? '',
        description: workspace?.description ?? '',
        color: workspace?.color ?? '#6366f1',
    });
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    const route = editing.value
        ? updateWorkspace(editing.value.id)
        : storeWorkspace();

    form.submit(route, {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    });
}
</script>

<template>
    <Head :title="t('nav.workspaces')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('workspaces.title')"
            :description="t('workspaces.description')"
        >
            <template #actions>
                <Button v-if="can.create" @click="openDialog()">
                    <Plus /> {{ t('workspaces.create') }}
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="workspaces.length"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <article
                v-for="workspace in workspaces"
                :key="workspace.id"
                class="flex flex-col rounded-xl border bg-card"
            >
                <div
                    class="h-1.5 rounded-t-xl"
                    :style="{ backgroundColor: workspace.color }"
                    aria-hidden="true"
                />
                <div class="flex flex-1 flex-col gap-3 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-semibold">{{ workspace.name }}</h2>
                        <div v-if="can.manage" class="flex shrink-0 gap-1">
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                :aria-label="t('common.edit')"
                                @click="openDialog(workspace)"
                            >
                                <Pencil />
                            </Button>
                            <ConfirmAction
                                :action="destroyWorkspace(workspace.id)"
                                :title="t('workspaces.delete_title')"
                                :description="
                                    t('workspaces.delete_description')
                                "
                                :confirm-label="t('common.delete')"
                            >
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="t('common.delete')"
                                >
                                    <Trash2 />
                                </Button>
                            </ConfirmAction>
                        </div>
                    </div>
                    <p
                        v-if="workspace.description"
                        class="line-clamp-3 text-sm text-muted-foreground"
                    >
                        {{ workspace.description }}
                    </p>
                    <div class="mt-auto flex items-center justify-between pt-2">
                        <span
                            class="inline-flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <FolderKanban class="size-4" aria-hidden="true" />
                            {{
                                t('workspaces.projects_count', {
                                    count: workspace.projects_count ?? 0,
                                })
                            }}
                        </span>
                        <Link
                            :href="
                                projectsIndex({
                                    query: { workspace: workspace.id },
                                })
                            "
                            class="text-sm font-medium text-primary hover:underline"
                        >
                            {{ t('workspaces.open_projects') }}
                        </Link>
                    </div>
                </div>
            </article>
        </div>

        <EmptyState
            v-else
            :icon="Shapes"
            :title="t('workspaces.empty')"
            :description="
                can.create
                    ? t('workspaces.empty_hint_admin')
                    : t('workspaces.empty_hint')
            "
        >
            <Button v-if="can.create" @click="openDialog()">
                <Plus /> {{ t('workspaces.create') }}
            </Button>
        </EmptyState>
    </div>

    <Dialog v-model:open="dialogOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editing ? t('workspaces.edit') : t('workspaces.create')
                    }}
                </DialogTitle>
                <DialogDescription>{{
                    t('workspaces.form_description')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="ws-name">{{ t('fields.name') }}</Label>
                    <Input
                        id="ws-name"
                        v-model="form.name"
                        required
                        maxlength="120"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="ws-description">{{
                        t('fields.description')
                    }}</Label>
                    <TextArea
                        id="ws-description"
                        v-model="form.description"
                        rows="3"
                        maxlength="2000"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="ws-color">{{ t('fields.color') }}</Label>
                    <ColorField id="ws-color" v-model="form.color" />
                    <InputError :message="form.errors.color" />
                </div>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="dialogOpen = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ t('common.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
