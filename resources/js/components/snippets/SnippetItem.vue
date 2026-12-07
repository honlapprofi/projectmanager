<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Check,
    ChevronRight,
    Copy,
    Pencil,
    Pin,
    PinOff,
    Trash2,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import { Button } from '@/components/ui/button';
import { highlightCode } from '@/composables/useHighlight';
import { t } from '@/composables/useI18n';
import {
    destroy as destroySnippet,
    pin as pinSnippet,
} from '@/routes/snippets';
import type { CodeSnippet } from '@/types';

/**
 * Egy kódrészlet: alapból összecsukva (név, nyelv, mappa), kattintásra
 * lenyílik a kiemelt kód. A másolás összecsukott állapotban is működik.
 */
const props = defineProps<{ snippet: CodeSnippet }>();
const emit = defineEmits<{ edit: [snippet: CodeSnippet] }>();

const open = ref(false);
const copied = ref(false);
const highlighted = ref<string | null>(null);
const lineCount = computed(() => props.snippet.code.split('\n').length);
const panelId = computed(() => `snippet-code-${props.snippet.id}`);

watch(
    () => [open.value, props.snippet.code, props.snippet.language] as const,
    async ([isOpen, code, language]) => {
        if (!isOpen) {
            return;
        }

        try {
            highlighted.value = await highlightCode(code, language);
        } catch {
            highlighted.value = null;
        }
    },
);

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.snippet.code);
        copied.value = true;
        toast.success(t('snippets.copied'));
        window.setTimeout(() => (copied.value = false), 2000);
    } catch {
        toast.error(t('snippets.copy_failed'));
    }
}

function togglePin(): void {
    router.patch(
        pinSnippet(props.snippet.id).url,
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <article class="rounded-xl border bg-card">
        <div class="flex items-center gap-1 p-1.5 pr-2">
            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-2 rounded-lg px-2 py-2 text-left hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :aria-expanded="open"
                :aria-controls="panelId"
                :aria-label="
                    open ? t('snippets.collapse') : t('snippets.expand')
                "
                @click="open = !open"
            >
                <ChevronRight
                    class="size-4 shrink-0 text-muted-foreground transition-transform"
                    :class="{ 'rotate-90': open }"
                    aria-hidden="true"
                />
                <Pin
                    v-if="snippet.is_pinned"
                    class="size-3.5 shrink-0 text-primary"
                    :aria-label="t('snippets.pinned')"
                />
                <span class="min-w-0 flex-1 truncate font-medium">{{
                    snippet.title
                }}</span>
                <span
                    class="hidden shrink-0 text-xs text-muted-foreground sm:inline"
                    >{{ t('snippets.lines', { count: lineCount }) }}</span
                >
                <span
                    class="shrink-0 rounded-md bg-primary/10 px-2 py-0.5 font-mono text-xs text-primary"
                    >{{ snippet.language_label }}</span
                >
            </button>
            <Button
                variant="ghost"
                size="icon-sm"
                :aria-label="t('snippets.copy')"
                :title="t('snippets.copy')"
                @click="copy"
            >
                <Check v-if="copied" class="text-emerald-500" />
                <Copy v-else />
            </Button>
        </div>

        <div
            v-if="open"
            :id="panelId"
            class="grid gap-3 border-t px-3 pt-3 pb-3 sm:px-4"
        >
            <p
                v-if="snippet.description"
                class="text-sm whitespace-pre-line text-muted-foreground"
            >
                {{ snippet.description }}
            </p>
            <div class="flex flex-wrap items-center gap-1">
                <Button variant="secondary" size="sm" @click="copy">
                    <Check v-if="copied" class="text-emerald-500" />
                    <Copy v-else />
                    {{ t('snippets.copy') }}
                </Button>
                <Button variant="ghost" size="sm" @click="togglePin">
                    <PinOff v-if="snippet.is_pinned" />
                    <Pin v-else />
                    {{
                        snippet.is_pinned
                            ? t('snippets.unpin')
                            : t('snippets.pin')
                    }}
                </Button>
                <Button variant="ghost" size="sm" @click="emit('edit', snippet)"
                    ><Pencil /> {{ t('common.edit') }}</Button
                >
                <ConfirmAction
                    :action="destroySnippet(snippet.id)"
                    :title="t('snippets.delete_title')"
                    :description="t('snippets.delete_description')"
                    :confirm-label="t('common.delete')"
                >
                    <Button variant="ghost" size="sm" class="text-destructive"
                        ><Trash2 /> {{ t('common.delete') }}</Button
                    >
                </ConfirmAction>
            </div>
            <pre
                class="snippet-code max-h-[60vh] overflow-auto rounded-lg border p-3 font-mono text-[13px] leading-relaxed"
            ><code v-if="highlighted !== null" class="hljs" v-html="highlighted" /><code v-else>{{ snippet.code }}</code></pre>
        </div>
    </article>
</template>
