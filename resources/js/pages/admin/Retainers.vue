<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Gauge, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import RetainerBar from '@/components/app/RetainerBar.vue';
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
import { formatDuration } from '@/composables/useDuration';
import { t } from '@/composables/useI18n';
import {
    destroy as destroyRetainer,
    index as retainersIndex,
    store as storeRetainer,
    update as updateRetainer,
} from '@/routes/admin/retainers';
import { show as showProject } from '@/routes/projects';
import type { Retainer } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.retainers'), href: retainersIndex() }],
    },
});

const props = defineProps<{
    retainers: Retainer[];
    projects: { id: number; name: string; retainer_id: number | null }[];
}>();

const dialogOpen = ref(false);
const editing = ref<Retainer | null>(null);
const form = useForm({
    name: '',
    monthly_hours: '5',
    warning_percent: 80,
    is_active: true,
    note: '',
    project_ids: [] as number[],
});

// A mar hozzarendelt archivalt projekt is latsszon szerkeszteskor.
const selectable = computed(() => {
    const own = editing.value?.projects ?? [];
    const free = props.projects.filter(
        (p) =>
            p.retainer_id === null && !own.some((other) => other.id === p.id),
    );

    return [...own, ...free];
});

const projectError = computed(
    () =>
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('project_ids'),
        )?.[1],
);

function openDialog(retainer: Retainer | null = null): void {
    editing.value = retainer;
    form.defaults({
        name: retainer?.name ?? '',
        monthly_hours: retainer
            ? String(
                  Math.round((retainer.monthly_minutes / 60) * 100) / 100,
              ).replace('.', ',')
            : '5',
        warning_percent: retainer?.warning_percent ?? 80,
        is_active: retainer?.is_active ?? true,
        note: retainer?.note ?? '',
        project_ids: retainer?.projects.map((p) => p.id) ?? [],
    });
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    form.submit(
        editing.value ? updateRetainer(editing.value.id) : storeRetainer(),
        {
            preserveScroll: true,
            onSuccess: () => (dialogOpen.value = false),
        },
    );
}

function monthLabel(month: string): string {
    const [year, number] = month.split('-').map(Number);

    return new Intl.DateTimeFormat('hu-HU', {
        month: 'short',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, number - 1, 1)));
}
</script>

<template>
    <Head :title="t('nav.retainers')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('retainers.title')"
            :description="t('retainers.description')"
        >
            <template #actions>
                <Button @click="openDialog()">
                    <Plus /> {{ t('retainers.create') }}
                </Button>
            </template>
        </PageHeader>

        <div v-if="retainers.length" class="grid gap-4 xl:grid-cols-2">
            <article
                v-for="retainer in retainers"
                :key="retainer.id"
                class="flex flex-col gap-4 rounded-xl border bg-card p-4"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="flex items-center gap-2 font-semibold">
                            <span class="truncate">{{ retainer.name }}</span>
                            <span
                                v-if="!retainer.is_active"
                                class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                                >{{ t('retainers.inactive') }}</span
                            >
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            <template v-if="retainer.projects.length">
                                <template
                                    v-for="(project, i) in retainer.projects"
                                    :key="project.id"
                                    ><template v-if="i > 0">, </template
                                    ><Link
                                        :href="showProject(project.id)"
                                        class="hover:underline"
                                        >{{ project.name }}</Link
                                    ></template
                                >
                            </template>
                            <template v-else>{{
                                t('retainers.no_projects')
                            }}</template>
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('common.edit')"
                            @click="openDialog(retainer)"
                            ><Pencil
                        /></Button>
                        <ConfirmAction
                            :action="destroyRetainer(retainer.id)"
                            :title="t('retainers.delete_title')"
                            :description="t('retainers.delete_description')"
                            :confirm-label="t('common.delete')"
                        >
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                :aria-label="t('common.delete')"
                                ><Trash2
                            /></Button>
                        </ConfirmAction>
                    </div>
                </div>

                <RetainerBar :retainer="retainer" />

                <p
                    v-if="retainer.note"
                    class="text-sm whitespace-pre-line text-muted-foreground"
                >
                    {{ retainer.note }}
                </p>

                <div>
                    <p class="mb-2 text-xs text-muted-foreground">
                        {{ t('retainers.history') }}
                    </p>
                    <ol class="grid grid-cols-6 gap-2 text-center text-xs">
                        <li
                            v-for="month in retainer.months"
                            :key="month.month"
                            :title="
                                t('retainers.history_item', {
                                    month: month.month,
                                    used: formatDuration(month.seconds),
                                    percent: month.percent,
                                })
                            "
                        >
                            <span
                                class="flex h-12 items-end overflow-hidden rounded bg-muted"
                                aria-hidden="true"
                            >
                                <span
                                    class="w-full"
                                    :class="
                                        month.percent >= 100
                                            ? 'bg-red-600'
                                            : 'bg-primary/70'
                                    "
                                    :style="{
                                        height: `${Math.min(100, month.percent)}%`,
                                    }"
                                />
                            </span>
                            <span class="mt-1 block text-muted-foreground">{{
                                monthLabel(month.month)
                            }}</span>
                            <span class="block tabular-nums"
                                >{{ month.percent }}%</span
                            >
                        </li>
                    </ol>
                </div>
            </article>
        </div>
        <EmptyState
            v-else
            :icon="Gauge"
            :title="t('retainers.empty')"
            :description="t('retainers.empty_hint')"
        >
            <Button @click="openDialog()">
                <Plus /> {{ t('retainers.create') }}
            </Button>
        </EmptyState>
    </div>

    <Dialog v-model:open="dialogOpen">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? t('retainers.edit') : t('retainers.create')
                }}</DialogTitle>
                <DialogDescription>{{
                    t('retainers.form_description')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="retainer-name">{{ t('fields.name') }}</Label>
                    <Input
                        id="retainer-name"
                        v-model="form.name"
                        required
                        maxlength="120"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="retainer-hours">{{
                            t('retainers.monthly_hours')
                        }}</Label>
                        <Input
                            id="retainer-hours"
                            v-model="form.monthly_hours"
                            inputmode="decimal"
                            required
                        />
                        <InputError :message="form.errors.monthly_hours" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="retainer-warning">{{
                            t('retainers.warning_percent')
                        }}</Label>
                        <Input
                            id="retainer-warning"
                            v-model.number="form.warning_percent"
                            type="number"
                            min="1"
                            max="100"
                            required
                        />
                        <InputError :message="form.errors.warning_percent" />
                    </div>
                </div>
                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">
                        {{ t('retainers.projects') }}
                    </legend>
                    <ul class="max-h-48 overflow-y-auto rounded-md border p-1">
                        <li v-for="project in selectable" :key="project.id">
                            <label
                                class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-accent"
                            >
                                <input
                                    v-model="form.project_ids"
                                    type="checkbox"
                                    :value="project.id"
                                    class="size-4 accent-primary"
                                />
                                <span class="min-w-0 flex-1 truncate">{{
                                    project.name
                                }}</span>
                            </label>
                        </li>
                        <li
                            v-if="selectable.length === 0"
                            class="px-2 py-3 text-center text-sm text-muted-foreground"
                        >
                            {{ t('retainers.picker_empty') }}
                        </li>
                    </ul>
                    <InputError :message="projectError" />
                </fieldset>
                <div class="grid gap-2">
                    <Label for="retainer-note">{{ t('retainers.note') }}</Label>
                    <TextArea
                        id="retainer-note"
                        v-model="form.note"
                        rows="2"
                        maxlength="2000"
                    />
                    <InputError :message="form.errors.note" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    {{ t('retainers.active') }}
                </label>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="dialogOpen = false"
                        >{{ t('common.cancel') }}</Button
                    >
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />{{ t('common.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
