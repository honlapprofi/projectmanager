<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    Download,
    File as FileIcon,
    FileImage,
    Lock,
    Paperclip,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import { formatBytes, formatRelative } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    destroy as destroyAttachment,
    download as downloadAttachment,
} from '@/routes/attachments';
import { store as storeAttachments } from '@/routes/tasks/attachments';
import type { AttachmentRules, TaskAttachment } from '@/types';
import { Button } from '@/components/ui/button';

/**
 * Feladat-csatolmányok: lista, letöltés, feltöltés (húzással is).
 */
const props = defineProps<{
    taskId: number;
    attachments: TaskAttachment[];
    canAttach: boolean;
    rules: AttachmentRules;
}>();

const page = usePage();
const isClient = computed(() => page.props.auth.user.role === 'client');
const isInternal = ref(!isClient.value);
const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);
const progress = ref<number | null>(null);
const errors = ref<string[]>([]);

const accept = computed(() =>
    props.rules.extensions.map((ext) => `.${ext}`).join(','),
);

function validate(files: File[]): string[] {
    const problems: string[] = [];

    if (files.length > props.rules.max_files) {
        problems.push(
            t('attachments.too_many', { count: props.rules.max_files }),
        );
    }

    for (const file of files) {
        const ext = file.name.split('.').pop()?.toLowerCase() ?? '';

        if (!props.rules.extensions.includes(ext)) {
            problems.push(t('attachments.bad_type', { name: file.name }));
        } else if (file.size > props.rules.max_kb * 1024) {
            problems.push(
                t('attachments.too_large', {
                    name: file.name,
                    max: formatBytes(props.rules.max_kb * 1024),
                }),
            );
        }
    }

    return problems;
}

function upload(list: FileList | null | undefined): void {
    const files = Array.from(list ?? []);

    if (!files.length || progress.value !== null) {
        return;
    }

    errors.value = validate(files);

    if (errors.value.length) {
        return;
    }

    router.post(
        storeAttachments(props.taskId).url,
        { files, is_internal: isInternal.value },
        {
            forceFormData: true,
            preserveScroll: true,
            onProgress: (event) => {
                progress.value = event?.percentage ?? 0;
            },
            onError: (bag) => {
                errors.value = Object.values(bag);
            },
            onFinish: () => {
                progress.value = null;

                if (input.value) {
                    input.value.value = '';
                }
            },
        },
    );
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    upload(event.dataTransfer?.files);
}
</script>

<template>
    <section
        class="rounded-xl border bg-card"
        @dragover.prevent="canAttach && (dragging = true)"
        @dragleave.self="dragging = false"
        @drop.prevent="canAttach && onDrop($event)"
    >
        <header
            class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3"
        >
            <h2 class="inline-flex items-center gap-2 font-semibold">
                <Paperclip class="size-4" aria-hidden="true" />
                {{ t('attachments.title') }}
                <span class="text-sm font-normal text-muted-foreground">{{
                    attachments.length
                }}</span>
            </h2>
            <div v-if="canAttach" class="flex flex-wrap items-center gap-3">
                <label
                    v-if="!isClient"
                    class="inline-flex items-center gap-1.5 text-sm"
                >
                    <input
                        v-model="isInternal"
                        type="checkbox"
                        class="size-4 rounded border-input accent-primary"
                    />
                    {{ t('attachments.internal_label') }}
                </label>
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="progress !== null"
                    @click="input?.click()"
                >
                    <Upload /> {{ t('attachments.upload') }}
                </Button>
                <input
                    ref="input"
                    type="file"
                    multiple
                    class="sr-only"
                    :accept="accept"
                    :aria-label="t('attachments.upload')"
                    @change="upload(($event.target as HTMLInputElement).files)"
                />
            </div>
        </header>

        <div
            v-if="dragging"
            class="m-3 rounded-lg border-2 border-dashed border-primary/50 bg-primary/5 p-6 text-center text-sm text-primary"
        >
            {{ t('attachments.drop_here') }}
        </div>

        <div v-if="progress !== null" class="px-4 pt-3">
            <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full bg-primary transition-[width]"
                    :style="{ width: `${progress}%` }"
                />
            </div>
        </div>

        <div v-if="errors.length" class="px-4 pt-3">
            <InputError
                v-for="(error, i) in errors"
                :key="i"
                :message="error"
            />
        </div>

        <ul v-if="attachments.length" class="divide-y">
            <li
                v-for="file in attachments"
                :key="file.id"
                class="flex items-center gap-3 px-4 py-2.5 text-sm"
            >
                <component
                    :is="file.is_image ? FileImage : FileIcon"
                    class="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <a
                        :href="downloadAttachment(file.id).url"
                        class="block truncate font-medium hover:underline"
                        >{{ file.name }}</a
                    >
                    <p class="truncate text-xs text-muted-foreground">
                        {{ formatBytes(file.size) }}
                        <template v-if="file.uploader">
                            · {{ file.uploader }}</template
                        >
                        <template v-if="file.created_at">
                            · {{ formatRelative(file.created_at) }}</template
                        >
                    </p>
                </div>
                <span
                    v-if="file.is_internal"
                    class="inline-flex items-center gap-1 rounded bg-amber-500/15 px-1.5 py-0.5 text-[11px] font-medium text-amber-700 dark:text-amber-400"
                >
                    <Lock class="size-3" aria-hidden="true" />
                    {{ t('comments.internal_badge') }}
                </span>
                <Button variant="ghost" size="icon-sm" as-child>
                    <a
                        :href="downloadAttachment(file.id).url"
                        :aria-label="t('attachments.download')"
                        ><Download
                    /></a>
                </Button>
                <ConfirmAction
                    v-if="file.can.delete"
                    :action="destroyAttachment(file.id)"
                    :title="t('attachments.delete_title')"
                    :description="t('attachments.delete_description')"
                    :confirm-label="t('common.delete')"
                >
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('attachments.delete_title')"
                    >
                        <Trash2 class="text-muted-foreground" />
                    </Button>
                </ConfirmAction>
            </li>
        </ul>
        <p v-else class="px-4 py-4 text-sm text-muted-foreground">
            {{
                canAttach ? t('attachments.empty_hint') : t('attachments.empty')
            }}
        </p>
    </section>
</template>
