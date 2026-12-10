<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CircleCheck, Hourglass, RotateCcw, Send, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import ApprovalBadge from '@/components/tasks/ApprovalBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    decide as decideApproval,
    destroy as cancelApproval,
    store as requestApproval,
} from '@/routes/tasks/approval';
import type { Task, TaskApproval } from '@/types';

/**
 * Ügyfél jóváhagyás a feladatoldalon.
 * Munkatárs: kérés, visszavonás, újbóli kérés. Ügyfél: Elfogadom / Javítást kérek.
 */
const props = defineProps<{ task: Task; approval: TaskApproval }>();

const changesOpen = ref(false);
const busy = ref(false);
const form = useForm({ decision: 'changes', reason: '' });

const state = computed(() => props.task.approval_state);
const visible = computed(
    () =>
        state.value !== null ||
        props.approval.can_request ||
        props.approval.can_decide,
);

function post(url: string, method: 'post' | 'delete'): void {
    router.visit(url, {
        method,
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
    });
}

function approve(): void {
    router.post(
        decideApproval(props.task.id).url,
        { decision: 'approve' },
        {
            preserveScroll: true,
            onStart: () => (busy.value = true),
            onFinish: () => (busy.value = false),
        },
    );
}

function sendChanges(): void {
    form.post(decideApproval(props.task.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            changesOpen.value = false;
        },
    });
}
</script>

<template>
    <section
        v-if="visible"
        class="rounded-xl border p-4 sm:p-5"
        :class="
            state === 'requested'
                ? 'border-amber-500/40 bg-amber-500/5'
                : 'bg-card'
        "
        :aria-label="t('tasks.approval.title')"
    >
        <div
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex min-w-[14rem] flex-1 items-start gap-3">
                <Hourglass
                    v-if="state === 'requested'"
                    class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400"
                    aria-hidden="true"
                />
                <div class="min-w-0">
                    <p class="font-semibold">
                        {{
                            state === 'requested'
                                ? approval.can_decide
                                    ? t('tasks.approval.client_prompt')
                                    : t('tasks.approval.waiting')
                                : t('tasks.approval.title')
                        }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        <template
                            v-if="
                                state === 'requested' && approval.requested_at
                            "
                        >
                            {{
                                t('tasks.approval.requested_at', {
                                    date: formatDateTime(approval.requested_at),
                                })
                            }}
                        </template>
                        <template
                            v-else-if="state !== null && approval.decided_at"
                        >
                            {{
                                t('tasks.approval.decided_at', {
                                    date: formatDateTime(approval.decided_at),
                                })
                            }}
                        </template>
                        <template v-else>
                            {{ t('tasks.approval.hint') }}
                        </template>
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <ApprovalBadge
                    v-if="state !== null && state !== 'requested'"
                    :state="state"
                    :label="task.approval_label"
                />

                <template v-if="state === 'requested' && approval.can_decide">
                    <Button :disabled="busy" @click="approve">
                        <CircleCheck /> {{ t('tasks.approval.approve') }}
                    </Button>
                    <Button
                        variant="outline"
                        :disabled="busy"
                        @click="changesOpen = !changesOpen"
                    >
                        <RotateCcw /> {{ t('tasks.approval.request_changes') }}
                    </Button>
                </template>

                <Button
                    v-if="state === 'requested' && approval.can_request"
                    variant="outline"
                    size="sm"
                    :disabled="busy"
                    @click="post(cancelApproval(task.id).url, 'delete')"
                >
                    <X /> {{ t('tasks.approval.cancel') }}
                </Button>

                <Button
                    v-if="state !== 'requested' && approval.can_request"
                    variant="outline"
                    size="sm"
                    :disabled="busy"
                    @click="post(requestApproval(task.id).url, 'post')"
                >
                    <Send />
                    {{
                        state === null
                            ? t('tasks.approval.request')
                            : t('tasks.approval.request_again')
                    }}
                </Button>
            </div>
        </div>

        <form
            v-if="changesOpen && state === 'requested' && approval.can_decide"
            class="mt-4 flex flex-col gap-2"
            @submit.prevent="sendChanges"
        >
            <label for="approval-reason" class="text-sm font-medium">
                {{ t('tasks.approval.reason_label') }}
            </label>
            <textarea
                id="approval-reason"
                v-model="form.reason"
                rows="4"
                required
                minlength="3"
                maxlength="5000"
                class="w-full rounded-md border bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :placeholder="t('tasks.approval.reason_placeholder')"
                :aria-invalid="!!form.errors.reason"
            />
            <p v-if="form.errors.reason" class="text-sm text-destructive">
                {{ form.errors.reason }}
            </p>
            <p v-if="form.errors.decision" class="text-sm text-destructive">
                {{ form.errors.decision }}
            </p>
            <p class="text-xs text-muted-foreground">
                {{ t('tasks.approval.reason_hint') }}
            </p>
            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    <Send /> {{ t('tasks.approval.send_changes') }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    @click="changesOpen = false"
                >
                    {{ t('common.cancel') }}
                </Button>
            </div>
        </form>
    </section>
</template>
