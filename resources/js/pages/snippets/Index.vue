<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    ChevronRight,
    ChevronsDownUp,
    ChevronsUpDown,
    CodeXml,
    Folder,
    FolderOpen,
    Plus,
    Search,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TextArea from '@/components/app/TextArea.vue';
import InputError from '@/components/InputError.vue';
import SnippetItem from '@/components/snippets/SnippetItem.vue';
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
import { t } from '@/composables/useI18n';
import {
    index as snippetsIndex,
    store as storeSnippet,
    update as updateSnippet,
} from '@/routes/snippets';
import type { CodeSnippet, Option } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.snippets'), href: snippetsIndex() }],
    },
});

const props = defineProps<{
    snippets: CodeSnippet[];
    languages: Option<string>[];
}>();

/** Mappa szűrő: '' = minden mappa, NO_FOLDER = mappa nélküliek. */
const NO_FOLDER = '__none__';

const query = ref('');
const language = ref('');
const folder = ref('');

const folders = computed(() =>
    [
        ...new Set(
            props.snippets
                .map((s) => s.folder)
                .filter((f): f is string => Boolean(f)),
        ),
    ].sort((a, b) => a.localeCompare(b, 'hu')),
);

/** Csak a ténylegesen használt nyelvek a szűrőben, darabszámmal. */
const usedLanguages = computed(() =>
    props.languages
        .map((l) => ({
            ...l,
            count: props.snippets.filter((s) => s.language === l.value).length,
        }))
        .filter((l) => l.count > 0),
);

const filtered = computed(() => {
    const needle = query.value.trim().toLocaleLowerCase('hu');

    return props.snippets.filter((s) => {
        if (language.value && s.language !== language.value) {
            return false;
        }

        if (
            folder.value === NO_FOLDER
                ? s.folder
                : folder.value && s.folder !== folder.value
        ) {
            return false;
        }

        return (
            !needle ||
            [s.title, s.description ?? '', s.folder ?? '', s.code].some((v) =>
                v.toLocaleLowerCase('hu').includes(needle),
            )
        );
    });
});

/** Mappák szerint csoportosítva; a mappa nélküliek a végén. */
const groups = computed(() => {
    const map = new Map<string, CodeSnippet[]>();

    for (const snippet of filtered.value) {
        const key = snippet.folder ?? '';
        map.set(key, [...(map.get(key) ?? []), snippet]);
    }

    return [...map.entries()]
        .sort(([a], [b]) =>
            a === '' ? 1 : b === '' ? -1 : a.localeCompare(b, 'hu'),
        )
        .map(([name, items]) => ({ name, items }));
});

/**
 * Lenyitott mappák. Alapból minden mappa össze van csukva; kereséskor vagy
 * szűréskor a találatokat tartalmazó mappák automatikusan kinyílnak.
 */
const openFolders = ref(new Set<string>());
const filtering = computed(() =>
    Boolean(query.value.trim() || language.value || folder.value),
);

function groupKey(name: string): string {
    return name || NO_FOLDER;
}

function isFolderOpen(name: string): boolean {
    return filtering.value || openFolders.value.has(groupKey(name));
}

function toggleFolder(name: string): void {
    const next = new Set(openFolders.value);
    const key = groupKey(name);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    openFolders.value = next;
}

const allOpen = computed(() => groups.value.every((g) => isFolderOpen(g.name)));

function toggleAll(): void {
    openFolders.value = allOpen.value
        ? new Set()
        : new Set(groups.value.map((g) => groupKey(g.name)));
}

const open = ref(false);
const editing = ref<CodeSnippet | null>(null);

const form = useForm({
    title: '',
    language: 'text',
    folder: '',
    description: '',
    code: '',
    is_pinned: false,
});

function openDialog(snippet: CodeSnippet | null = null): void {
    editing.value = snippet;
    form.defaults({
        title: snippet?.title ?? '',
        language: snippet?.language ?? (language.value || 'text'),
        folder:
            snippet?.folder ??
            (folder.value && folder.value !== NO_FOLDER ? folder.value : ''),
        description: snippet?.description ?? '',
        code: snippet?.code ?? '',
        is_pinned: snippet?.is_pinned ?? false,
    });
    form.reset();
    form.clearErrors();
    open.value = true;
}

function submit(): void {
    form.submit(
        editing.value ? updateSnippet(editing.value.id) : storeSnippet(),
        {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        },
    );
}
</script>

<template>
    <Head :title="t('nav.snippets')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('snippets.title')"
            :description="t('snippets.description')"
        >
            <template #actions>
                <Button @click="openDialog()"
                    ><Plus /> {{ t('snippets.create') }}</Button
                >
            </template>
        </PageHeader>

        <EmptyState
            v-if="!snippets.length"
            :icon="CodeXml"
            :title="t('snippets.empty')"
            :description="t('snippets.empty_hint')"
        />

        <template v-else>
            <div class="grid gap-2 sm:grid-cols-[1fr_12rem_12rem]">
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="query"
                        type="search"
                        class="pl-9"
                        :placeholder="t('snippets.search')"
                        :aria-label="t('snippets.search')"
                    />
                </div>
                <NativeSelect
                    v-model="language"
                    :aria-label="t('snippets.language')"
                >
                    <option value="">{{ t('snippets.all_languages') }}</option>
                    <option
                        v-for="l in usedLanguages"
                        :key="l.value"
                        :value="l.value"
                    >
                        {{ l.label }} ({{ l.count }})
                    </option>
                </NativeSelect>
                <NativeSelect
                    v-model="folder"
                    :aria-label="t('snippets.folder')"
                >
                    <option value="">{{ t('snippets.all_folders') }}</option>
                    <option v-for="f in folders" :key="f" :value="f">
                        {{ f }}
                    </option>
                    <option :value="NO_FOLDER">
                        {{ t('snippets.no_folder') }}
                    </option>
                </NativeSelect>
            </div>

            <div
                v-if="filtered.length && !filtering"
                class="-mb-2 flex justify-end"
            >
                <Button variant="ghost" size="sm" @click="toggleAll">
                    <ChevronsDownUp v-if="allOpen" />
                    <ChevronsUpDown v-else />
                    {{
                        allOpen
                            ? t('snippets.collapse_all')
                            : t('snippets.expand_all')
                    }}
                </Button>
            </div>

            <p v-if="!filtered.length" class="text-sm text-muted-foreground">
                {{ t('snippets.no_match') }}
            </p>

            <section
                v-for="(group, gi) in groups"
                :key="group.name || NO_FOLDER"
                class="grid gap-2"
            >
                <h2>
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-lg border bg-muted/40 px-3 py-2.5 text-left text-sm font-semibold hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :aria-expanded="isFolderOpen(group.name)"
                        :aria-controls="`snippet-folder-${gi}`"
                        @click="toggleFolder(group.name)"
                    >
                        <ChevronRight
                            class="size-4 shrink-0 text-muted-foreground transition-transform"
                            :class="{ 'rotate-90': isFolderOpen(group.name) }"
                            aria-hidden="true"
                        />
                        <FolderOpen
                            v-if="isFolderOpen(group.name)"
                            class="size-4 shrink-0 text-[#00a3bc]"
                            aria-hidden="true"
                        />
                        <Folder
                            v-else
                            class="size-4 shrink-0 text-[#00a3bc]"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            group.name || t('snippets.no_folder')
                        }}</span>
                        <span
                            class="shrink-0 text-xs font-normal text-muted-foreground"
                        >
                            {{
                                t('snippets.count', {
                                    count: group.items.length,
                                })
                            }}
                        </span>
                    </button>
                </h2>
                <div
                    v-if="isFolderOpen(group.name)"
                    :id="`snippet-folder-${gi}`"
                    class="grid gap-2 pl-3 sm:pl-5"
                >
                    <SnippetItem
                        v-for="snippet in group.items"
                        :key="snippet.id"
                        :snippet="snippet"
                        @edit="openDialog"
                    />
                </div>
            </section>
        </template>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="max-h-[92dvh] overflow-y-auto sm:max-w-3xl">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? t('snippets.edit') : t('snippets.create')
                }}</DialogTitle>
                <DialogDescription>{{
                    t('snippets.form_description')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="snip-title">{{ t('snippets.name') }}</Label>
                    <Input
                        id="snip-title"
                        v-model="form.title"
                        required
                        maxlength="160"
                        :placeholder="t('snippets.name_placeholder')"
                    />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="snip-language">{{
                            t('snippets.language')
                        }}</Label>
                        <NativeSelect
                            id="snip-language"
                            v-model="form.language"
                            required
                        >
                            <option
                                v-for="l in languages"
                                :key="l.value"
                                :value="l.value"
                            >
                                {{ l.label }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.language" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="snip-folder">{{
                            t('snippets.folder')
                        }}</Label>
                        <Input
                            id="snip-folder"
                            v-model="form.folder"
                            list="snip-folders"
                            maxlength="80"
                            :placeholder="t('snippets.folder_placeholder')"
                        />
                        <datalist id="snip-folders">
                            <option v-for="f in folders" :key="f" :value="f" />
                        </datalist>
                        <p class="text-xs text-muted-foreground">
                            {{ t('snippets.folder_hint') }}
                        </p>
                        <InputError :message="form.errors.folder" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="snip-code">{{ t('snippets.code') }}</Label>
                    <TextArea
                        id="snip-code"
                        v-model="form.code"
                        required
                        rows="14"
                        spellcheck="false"
                        autocapitalize="off"
                        autocomplete="off"
                        wrap="off"
                        class="font-mono text-[13px] leading-relaxed"
                        :placeholder="t('snippets.code_placeholder')"
                    />
                    <InputError :message="form.errors.code" />
                </div>
                <div class="grid gap-2">
                    <Label for="snip-description">{{
                        t('fields.description')
                    }}</Label>
                    <TextArea
                        id="snip-description"
                        v-model="form.description"
                        rows="2"
                        maxlength="5000"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_pinned"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    {{ t('snippets.pin') }}
                </label>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >{{ t('common.cancel') }}</Button
                    >
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ t('common.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
