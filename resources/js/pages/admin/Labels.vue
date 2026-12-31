<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Tags, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ColorField from '@/components/app/ColorField.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import LabelBadges from '@/components/tasks/LabelBadges.vue';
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
import {
    destroy as destroyLabel,
    index as labelsIndex,
    store as storeLabel,
    update as updateLabel,
} from '@/routes/admin/labels';
import type { TaskLabel } from '@/types';

type AdminLabel = TaskLabel & { tasks_count: number };

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.labels'), href: labelsIndex() }],
    },
});

defineProps<{ labels: AdminLabel[] }>();

const open = ref(false);
const editing = ref<AdminLabel | null>(null);
const form = useForm({ name: '', color: '#a855f7' });

function openDialog(label: AdminLabel | null = null): void {
    editing.value = label;
    form.defaults({
        name: label?.name ?? '',
        color: label?.color ?? '#a855f7',
    });
    form.reset();
    form.clearErrors();
    open.value = true;
}

function submit(): void {
    form.submit(editing.value ? updateLabel(editing.value.id) : storeLabel(), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Head :title="t('nav.labels')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('labels.title')"
            :description="t('labels.description')"
        >
            <template #actions>
                <Button @click="openDialog()"
                    ><Plus /> {{ t('labels.create') }}</Button
                >
            </template>
        </PageHeader>

        <EmptyState
            v-if="labels.length === 0"
            :icon="Tags"
            :title="t('labels.empty')"
            :description="t('labels.empty_hint')"
        >
            <Button @click="openDialog()"
                ><Plus /> {{ t('labels.create') }}</Button
            >
        </EmptyState>

        <ul v-else class="max-w-2xl divide-y rounded-xl border bg-card">
            <li
                v-for="label in labels"
                :key="label.id"
                class="flex items-center gap-3 px-4 py-3"
            >
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <LabelBadges :labels="[label]" />
                    <span class="text-xs text-muted-foreground">{{
                        t('labels.tasks_count', { count: label.tasks_count })
                    }}</span>
                </div>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('common.edit')"
                    @click="openDialog(label)"
                    ><Pencil
                /></Button>
                <ConfirmAction
                    :action="destroyLabel(label.id)"
                    :title="t('labels.delete_title', { name: label.name })"
                    :description="t('labels.delete_description')"
                    :confirm-label="t('common.delete')"
                >
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('common.delete')"
                        ><Trash2
                    /></Button>
                </ConfirmAction>
            </li>
        </ul>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? t('labels.edit') : t('labels.create')
                }}</DialogTitle>
                <DialogDescription>{{
                    t('labels.form_description')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="l-name">{{ t('fields.name') }}</Label>
                    <Input
                        id="l-name"
                        v-model="form.name"
                        v-focus
                        required
                        maxlength="64"
                        :placeholder="t('labels.name_placeholder')"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="l-color">{{ t('fields.color') }}</Label>
                    <ColorField id="l-color" v-model="form.color" />
                    <InputError :message="form.errors.color" />
                </div>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >{{ t('common.cancel') }}</Button
                    >
                    <Button type="submit" :disabled="form.processing">{{
                        t('common.save')
                    }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
