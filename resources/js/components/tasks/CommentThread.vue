<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Lock, MessageSquare, Send, Trash2 } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime, formatRelative } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { destroy as destroyComment } from '@/routes/comments';
import { store as storeComment } from '@/routes/tasks/comments';
import type { TaskComment, UserSummary } from '@/types';

/**
 * Hozzászólások listája és szerkesztő @említéssel. Az említéseket a
 * szerver is ellenőrzi (csak projekttag, belső hozzászólásnál ügyfél nem).
 */
const props = defineProps<{
    taskId: number;
    comments: TaskComment[];
    members: UserSummary[];
    canComment: boolean;
}>();

const page = usePage();
const me = computed(() => page.props.auth.user);
const isClient = computed(() => me.value.role === 'client');

const form = useForm({
    body: '',
    is_internal: !isClient.value,
    mention_ids: [] as number[],
});

const textarea = ref<HTMLTextAreaElement | null>(null);
const picked = ref<Map<number, string>>(new Map());
const query = ref<string | null>(null);
const highlighted = ref(0);

function normalize(value: string): string {
    return value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

const mentionable = computed(() =>
    props.members.filter(
        (u) =>
            u.id !== me.value.id && !(form.is_internal && u.role === 'client'),
    ),
);

const suggestions = computed(() => {
    if (query.value === null) {
        return [];
    }

    const q = normalize(query.value);

    return mentionable.value
        .filter((u) => normalize(u.name).includes(q))
        .slice(0, 6);
});

function detectMention(): void {
    const el = textarea.value;

    if (!el) {
        return;
    }

    const before = el.value.slice(0, el.selectionStart ?? 0);
    const match = /(?:^|\s)@([^\s@]{0,30})$/u.exec(before);
    query.value = match ? match[1] : null;
    highlighted.value = 0;
}

async function pick(user: UserSummary): Promise<void> {
    const el = textarea.value;

    if (!el || query.value === null) {
        return;
    }

    const caret = el.selectionStart ?? form.body.length;
    const start = caret - query.value.length - 1;
    const insert = `@${user.name} `;
    form.body = form.body.slice(0, start) + insert + form.body.slice(caret);
    picked.value.set(user.id, user.name);
    query.value = null;

    await nextTick();
    const position = start + insert.length;
    el.focus();
    el.setSelectionRange(position, position);
}

function onKeydown(event: KeyboardEvent): void {
    if (suggestions.value.length) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            const count = suggestions.value.length;
            highlighted.value = (highlighted.value + step + count) % count;

            return;
        }

        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();
            void pick(suggestions.value[highlighted.value]);

            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            query.value = null;

            return;
        }
    }

    if (event.key === 'Enter' && (event.metaKey || event.ctrlKey)) {
        event.preventDefault();
        submit();
    }
}

function submit(): void {
    if (!form.body.trim() || form.processing) {
        return;
    }

    const allowed = new Set(mentionable.value.map((u) => u.id));
    form.mention_ids = [...picked.value.entries()]
        .filter(
            ([id, name]) => allowed.has(id) && form.body.includes(`@${name}`),
        )
        .map(([id]) => id);

    form.post(storeComment(props.taskId).url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body', 'mention_ids');
            picked.value = new Map();
        },
    });
}

type Segment = { text: string; mention: boolean };

function segments(comment: TaskComment): Segment[] {
    const names = props.members
        .filter((u) => comment.mentions.includes(u.id))
        .map((u) => `@${u.name}`)
        .sort((a, b) => b.length - a.length);

    if (!names.length) {
        return [{ text: comment.body, mention: false }];
    }

    const pattern = new RegExp(
        `(${names.map((n) => n.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|')})`,
        'gu',
    );

    return comment.body
        .split(pattern)
        .filter((part) => part !== '')
        .map((part) => ({ text: part, mention: names.includes(part) }));
}
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header class="flex items-center gap-2 border-b px-4 py-3">
            <MessageSquare class="size-4" aria-hidden="true" />
            <h2 class="font-semibold">{{ t('comments.title') }}</h2>
            <span class="text-sm text-muted-foreground">{{
                comments.length
            }}</span>
        </header>

        <ol v-if="comments.length" class="divide-y">
            <li
                v-for="comment in comments"
                :id="`comment-${comment.id}`"
                :key="comment.id"
                class="flex gap-3 px-4 py-3 target:bg-primary/5"
                :class="comment.is_internal ? 'bg-amber-500/5' : ''"
            >
                <span
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                    aria-hidden="true"
                    >{{ comment.author?.initials ?? '?' }}</span
                >
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="text-sm font-medium">{{
                            comment.author?.name ?? t('common.system')
                        }}</span>
                        <time
                            v-if="comment.created_at"
                            class="text-xs text-muted-foreground"
                            :datetime="comment.created_at"
                            :title="formatDateTime(comment.created_at)"
                            >{{ formatRelative(comment.created_at) }}</time
                        >
                        <span
                            v-if="comment.is_internal"
                            class="inline-flex items-center gap-1 rounded bg-amber-500/15 px-1.5 py-0.5 text-[11px] font-medium text-amber-700 dark:text-amber-400"
                        >
                            <Lock class="size-3" aria-hidden="true" />
                            {{ t('comments.internal_badge') }}
                        </span>
                        <ConfirmAction
                            v-if="comment.can.delete"
                            :action="destroyComment(comment.id)"
                            :title="t('comments.delete_title')"
                            :description="t('comments.delete_description')"
                            :confirm-label="t('common.delete')"
                        >
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                class="ml-auto"
                                :aria-label="t('comments.delete_title')"
                            >
                                <Trash2 class="text-muted-foreground" />
                            </Button>
                        </ConfirmAction>
                    </div>
                    <p
                        class="mt-1 text-sm leading-relaxed break-words whitespace-pre-wrap"
                    >
                        <template
                            v-for="(segment, i) in segments(comment)"
                            :key="i"
                        >
                            <span
                                v-if="segment.mention"
                                class="rounded bg-primary/10 px-0.5 font-medium text-primary"
                                >{{ segment.text }}</span
                            >
                            <template v-else>{{ segment.text }}</template>
                        </template>
                    </p>
                </div>
            </li>
        </ol>
        <p v-else class="px-4 py-4 text-sm text-muted-foreground">
            {{ t('comments.empty') }}
        </p>

        <form
            v-if="canComment"
            class="grid gap-3 border-t p-4"
            @submit.prevent="submit"
        >
            <div class="relative">
                <label for="comment-body" class="sr-only">{{
                    t('comments.placeholder')
                }}</label>
                <textarea
                    id="comment-body"
                    ref="textarea"
                    v-model="form.body"
                    rows="3"
                    maxlength="10000"
                    class="min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                    :placeholder="t('comments.placeholder')"
                    role="combobox"
                    aria-autocomplete="list"
                    :aria-expanded="suggestions.length > 0"
                    aria-controls="mention-list"
                    @input="detectMention"
                    @click="detectMention"
                    @keydown="onKeydown"
                    @blur="query = null"
                />
                <ul
                    v-if="suggestions.length"
                    id="mention-list"
                    role="listbox"
                    class="absolute bottom-full left-0 z-20 mb-1 w-64 overflow-hidden rounded-md border bg-popover py-1 text-sm shadow-md"
                >
                    <li
                        v-for="(user, i) in suggestions"
                        :key="user.id"
                        role="option"
                        :aria-selected="i === highlighted"
                        class="flex cursor-pointer items-center gap-2 px-3 py-1.5"
                        :class="i === highlighted ? 'bg-accent' : ''"
                        @mousedown.prevent="pick(user)"
                        @mouseenter="highlighted = i"
                    >
                        <span
                            class="inline-flex size-6 items-center justify-center rounded-full bg-primary/10 text-[10px] font-semibold text-primary"
                            >{{ user.initials }}</span
                        >
                        {{ user.name }}
                    </li>
                </ul>
                <InputError :message="form.errors.body" />
                <InputError
                    :message="
                        Object.entries(form.errors).find(([key]) =>
                            key.startsWith('mention_ids'),
                        )?.[1]
                    "
                />
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label
                    v-if="!isClient"
                    class="inline-flex items-center gap-2 text-sm"
                >
                    <input
                        v-model="form.is_internal"
                        type="checkbox"
                        class="size-4 rounded border-input accent-primary"
                    />
                    <Lock
                        class="size-3.5 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ t('comments.internal_label') }}
                </label>
                <span v-else class="text-xs text-muted-foreground">{{
                    t('comments.client_hint')
                }}</span>
                <Button
                    type="submit"
                    size="sm"
                    :disabled="form.processing || !form.body.trim()"
                >
                    <Spinner v-if="form.processing" />
                    <Send v-else />
                    {{ t('comments.submit') }}
                </Button>
            </div>
            <p class="text-xs text-muted-foreground">
                {{ t('comments.hint') }}
            </p>
        </form>
    </section>
</template>
