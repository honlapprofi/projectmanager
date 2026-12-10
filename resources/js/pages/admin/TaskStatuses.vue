<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Pencil, Plus, Star, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ColorField from '@/components/app/ColorField.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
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
import {
    approvalTargets as saveApprovalTargets,
    destroy as destroyStatus,
    index as statusesIndex,
    store as storeStatus,
    update as updateStatus,
} from '@/routes/admin/task-statuses';
import type { TaskStatus } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.task_statuses'), href: statusesIndex() }],
    },
});

const props = defineProps<{
    statuses: TaskStatus[];
    approvalTargets: {
        approved_status_id: number | null;
        changes_status_id: number | null;
    };
}>();

const targetsForm = useForm({
    approved_status_id: props.approvalTargets.approved_status_id,
    changes_status_id: props.approvalTargets.changes_status_id,
});

function saveTargets(): void {
    targetsForm.submit(saveApprovalTargets(), { preserveScroll: true });
}

const open = ref(false);
const editing = ref<TaskStatus | null>(null);
const form = useForm({
    name: '',
    color: '#64748b',
    position: 1,
    is_default: false,
    is_completed: false,
});

function openDialog(status: TaskStatus | null = null): void {
    editing.value = status;
    form.defaults({
        name: status?.name ?? '',
        color: status?.color ?? '#64748b',
        position:
            status?.position ?? (props.statuses.at(-1)?.position ?? 0) + 1,
        is_default: status?.is_default ?? false,
        is_completed: status?.is_completed ?? false,
    });
    form.reset();
    form.clearErrors();
    open.value = true;
}

function submit(): void {
    form.submit(
        editing.value ? updateStatus(editing.value.id) : storeStatus(),
        {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        },
    );
}
</script>

<template>
    <Head :title="t('nav.task_statuses')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('statuses.title')"
            :description="t('statuses.description')"
        >
            <template #actions>
                <Button @click="openDialog()"
                    ><Plus /> {{ t('statuses.create') }}</Button
                >
            </template>
        </PageHeader>

        <ul class="max-w-2xl divide-y rounded-xl border bg-card">
            <li
                v-for="status in statuses"
                :key="status.id"
                class="flex items-center gap-3 px-4 py-3"
            >
                <span
                    class="w-6 text-center text-xs text-muted-foreground tabular-nums"
                    >{{ status.position }}</span
                >
                <span
                    class="size-3 shrink-0 rounded-full"
                    :style="{ backgroundColor: status.color }"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 font-medium">
                        {{ status.name }}
                        <span
                            v-if="status.is_default"
                            class="inline-flex items-center gap-1 rounded bg-primary/10 px-1.5 py-0.5 text-xs font-normal text-primary"
                        >
                            <Star class="size-3" /> {{ t('statuses.default') }}
                        </span>
                        <span
                            v-if="status.is_completed"
                            class="inline-flex items-center gap-1 rounded bg-green-100 px-1.5 py-0.5 text-xs font-normal text-green-800 dark:bg-green-950 dark:text-green-300"
                        >
                            <CheckCircle2 class="size-3" />
                            {{ t('statuses.completed') }}
                        </span>
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{
                            t('statuses.tasks_count', {
                                count: status.tasks_count ?? 0,
                            })
                        }}
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('common.edit')"
                    @click="openDialog(status)"
                    ><Pencil
                /></Button>
                <ConfirmAction
                    v-if="!status.is_default && !status.tasks_count"
                    :action="destroyStatus(status.id)"
                    :title="t('statuses.delete_title')"
                    :description="t('statuses.delete_description')"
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

        <section class="max-w-2xl rounded-xl border bg-card p-4 sm:p-5">
            <h2 class="font-semibold">
                {{ t('tasks.approval.targets_title') }}
            </h2>
            <p class="mb-4 text-sm text-muted-foreground">
                {{ t('tasks.approval.targets_hint') }}
            </p>
            <form
                class="grid gap-4 sm:grid-cols-2"
                @submit.prevent="saveTargets"
            >
                <div class="grid gap-2">
                    <Label for="approval-approved">{{
                        t('tasks.approval.approved_target')
                    }}</Label>
                    <NativeSelect
                        id="approval-approved"
                        v-model.number="targetsForm.approved_status_id"
                        required
                    >
                        <option v-for="s in statuses" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </option>
                    </NativeSelect>
                    <InputError
                        :message="targetsForm.errors.approved_status_id"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="approval-changes">{{
                        t('tasks.approval.changes_target')
                    }}</Label>
                    <NativeSelect
                        id="approval-changes"
                        v-model.number="targetsForm.changes_status_id"
                        required
                    >
                        <option v-for="s in statuses" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </option>
                    </NativeSelect>
                    <InputError
                        :message="targetsForm.errors.changes_status_id"
                    />
                </div>
                <div class="sm:col-span-2">
                    <Button type="submit" :disabled="targetsForm.processing">
                        {{ t('tasks.approval.save_targets') }}
                    </Button>
                </div>
            </form>
        </section>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? t('statuses.edit') : t('statuses.create')
                }}</DialogTitle>
                <DialogDescription>{{
                    t('statuses.form_description')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="s-name">{{ t('fields.name') }}</Label>
                    <Input
                        id="s-name"
                        v-model="form.name"
                        required
                        maxlength="64"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="s-position">{{ t('fields.position') }}</Label>
                    <Input
                        id="s-position"
                        v-model.number="form.position"
                        type="number"
                        min="0"
                        max="1000"
                        required
                        class="w-28"
                    />
                    <InputError :message="form.errors.position" />
                </div>
                <div class="grid gap-2">
                    <Label for="s-color">{{ t('fields.color') }}</Label>
                    <ColorField id="s-color" v-model="form.color" />
                    <InputError :message="form.errors.color" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_default"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    {{ t('statuses.is_default') }}
                </label>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_completed"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    {{ t('statuses.is_completed') }}
                </label>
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
