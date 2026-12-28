<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Bug, FolderKanban, Upload, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TextArea from '@/components/app/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { acceptedTypes, validateFiles } from '@/composables/useAttachmentRules';
import { formatBytes, formatRelative } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { create, store } from '@/routes/bug-reports';
import { show as showTask } from '@/routes/tasks';
import type { AttachmentRules, Priority } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: t('nav.bug_report'), href: create() }] },
});

const props = defineProps<{
    projects: { id: number; name: string }[];
    projectId: number | null;
    priorities: Priority[];
    rules: AttachmentRules;
    recent: {
        id: number;
        title: string;
        project: string;
        status: string;
        status_color: string;
        created_at: string | null;
    }[];
}>();

const form = useForm({
    project_id: props.projectId,
    title: '',
    description: '',
    page_url: '',
    priority: 'normal' as Priority,
    files: [] as File[],
});
const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);
const fileProblems = ref<string[]>([]);
const fileErrors = computed(() => [
    ...fileProblems.value,
    ...Object.entries(form.errors)
        .filter(([key]) => key.startsWith('files'))
        .map(([, message]) => message),
]);

function addFiles(list: FileList | null | undefined): void {
    const added = Array.from(list ?? []);

    if (!added.length) {
        return;
    }

    const next = [...form.files, ...added];
    fileProblems.value = validateFiles(next, props.rules);

    if (!fileProblems.value.length) {
        form.files = next;
    }

    if (input.value) {
        input.value.value = '';
    }
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    addFiles(event.dataTransfer?.files);
}

function onPaste(event: ClipboardEvent): void {
    addFiles(event.clipboardData?.files);
}

function submit(): void {
    form.submit(store(), { forceFormData: true });
}

onMounted(() => window.addEventListener('paste', onPaste));
onBeforeUnmount(() => window.removeEventListener('paste', onPaste));
</script>

<template>
    <Head :title="t('nav.bug_report')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('bug_report.title')"
            :description="t('bug_report.description')"
        />

        <EmptyState
            v-if="projects.length === 0"
            :icon="FolderKanban"
            :title="t('bug_report.no_projects')"
            :description="t('bug_report.no_projects_hint')"
        />

        <div v-else class="grid items-start gap-6 lg:grid-cols-3">
            <form
                class="grid gap-5 rounded-xl border bg-card p-4 sm:p-6 lg:col-span-2"
                @submit.prevent="submit"
            >
                <div class="grid gap-2">
                    <Label for="bug-project">{{ t('fields.project') }}</Label>
                    <NativeSelect
                        id="bug-project"
                        v-model="form.project_id"
                        required
                    >
                        <option :value="null" disabled>
                            {{ t('bug_report.project_placeholder') }}
                        </option>
                        <option
                            v-for="project in projects"
                            :key="project.id"
                            :value="project.id"
                        >
                            {{ project.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.project_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="bug-title">{{ t('bug_report.name') }}</Label>
                    <Input
                        id="bug-title"
                        v-model="form.title"
                        required
                        maxlength="200"
                        :placeholder="t('bug_report.name_placeholder')"
                    />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="bug-description">{{
                        t('bug_report.details')
                    }}</Label>
                    <TextArea
                        id="bug-description"
                        v-model="form.description"
                        rows="6"
                        required
                        maxlength="10000"
                        :placeholder="t('bug_report.details_placeholder')"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="bug-url">{{ t('bug_report.page_url') }}</Label>
                    <Input
                        id="bug-url"
                        v-model="form.page_url"
                        type="url"
                        maxlength="2000"
                        placeholder="https://"
                    />
                    <InputError :message="form.errors.page_url" />
                </div>
                <div class="grid gap-2">
                    <Label for="bug-priority">{{
                        t('bug_report.urgency')
                    }}</Label>
                    <NativeSelect id="bug-priority" v-model="form.priority">
                        <option v-for="p in priorities" :key="p" :value="p">
                            {{ t(`bug_report.urgencies.${p}`) }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.priority" />
                </div>
                <div class="grid gap-2">
                    <Label for="bug-files">{{ t('bug_report.files') }}</Label>
                    <div
                        class="flex flex-col items-center gap-3 rounded-lg border border-dashed p-5 text-center text-sm text-muted-foreground"
                        :class="dragging ? 'border-primary bg-primary/5' : ''"
                        @dragover.prevent="dragging = true"
                        @dragleave.self="dragging = false"
                        @drop.prevent="onDrop"
                    >
                        <p>
                            {{
                                t('bug_report.files_hint', {
                                    count: rules.max_files,
                                    max: formatBytes(rules.max_kb * 1024),
                                })
                            }}
                        </p>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="input?.click()"
                        >
                            <Upload /> {{ t('bug_report.choose') }}
                        </Button>
                        <input
                            id="bug-files"
                            ref="input"
                            type="file"
                            multiple
                            tabindex="-1"
                            class="sr-only"
                            :accept="acceptedTypes(rules)"
                            @change="
                                addFiles(
                                    ($event.target as HTMLInputElement).files,
                                )
                            "
                        />
                    </div>
                    <ul v-if="form.files.length" class="grid gap-1 text-sm">
                        <li
                            v-for="(file, i) in form.files"
                            :key="i"
                            class="flex items-center gap-2 rounded-md bg-muted/50 py-1 pr-1 pl-3"
                        >
                            <span class="min-w-0 flex-1 truncate">{{
                                file.name
                            }}</span>
                            <span class="text-xs text-muted-foreground">{{
                                formatBytes(file.size)
                            }}</span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                :aria-label="
                                    t('bug_report.remove', { name: file.name })
                                "
                                @click="
                                    form.files = form.files.filter(
                                        (_, index) => index !== i,
                                    )
                                "
                                ><X
                            /></Button>
                        </li>
                    </ul>
                    <InputError
                        v-for="(message, i) in fileErrors"
                        :key="i"
                        :message="message"
                    />
                </div>
                <div
                    v-if="form.progress"
                    class="h-1.5 overflow-hidden rounded-full bg-muted"
                >
                    <div
                        class="h-full bg-primary transition-[width]"
                        :style="{ width: `${form.progress.percentage}%` }"
                    />
                </div>
                <Button
                    type="submit"
                    class="w-full sm:w-fit"
                    :disabled="form.processing"
                >
                    <Spinner v-if="form.processing" /><Bug v-else />
                    {{ t('bug_report.submit') }}
                </Button>
            </form>

            <section v-if="recent.length" class="rounded-xl border bg-card">
                <h2 class="border-b px-4 py-3 font-semibold">
                    {{ t('bug_report.recent') }}
                </h2>
                <ul class="divide-y">
                    <li v-for="item in recent" :key="item.id">
                        <Link
                            :href="showTask(item.id)"
                            class="grid gap-1 px-4 py-2.5 text-sm hover:bg-accent/40"
                        >
                            <span class="truncate font-medium">{{
                                item.title
                            }}</span>
                            <span
                                class="flex items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                <span
                                    class="size-2 shrink-0 rounded-full"
                                    :style="{
                                        backgroundColor: item.status_color,
                                    }"
                                    aria-hidden="true"
                                />
                                <span class="truncate"
                                    >{{ item.status }} · {{ item.project }} ·
                                    {{ formatRelative(item.created_at) }}</span
                                >
                            </span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
