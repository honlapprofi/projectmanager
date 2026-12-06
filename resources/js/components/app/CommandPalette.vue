<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    CircleCheck,
    FolderKanban,
    ListTodo,
    Plus,
    Search,
    SunMoon,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, nextTick, ref, watch } from 'vue';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { useAppearance } from '@/composables/useAppearance';
import { t } from '@/composables/useI18n';
import { useNavItems } from '@/composables/useNavItems';
import {
    getJson,
    paletteOpen,
    quickTaskOpen,
} from '@/composables/useQuickActions';
import { search as searchPage } from '@/routes';
import { show as showProject } from '@/routes/projects';
import { search as quickSearch } from '@/routes/quick';
import { show as showTask } from '@/routes/tasks';

/**
 * Parancspaletta (Ctrl+K / ⌘K): menüpontok, gyorsműveletek és élő keresés
 * a felhasználó által látható projektek és feladatok között.
 */
type Item = {
    id: string;
    group: 'actions' | 'navigation' | 'projects' | 'tasks';
    label: string;
    hint?: string;
    icon: Component;
    muted?: boolean;
    run: () => void;
};

type QuickResults = {
    projects: { id: number; name: string; archived: boolean }[];
    tasks: {
        id: number;
        title: string;
        project: string | null;
        completed: boolean;
    }[];
};

const page = usePage();
const { mainNavItems, adminNavItems, settingsItem } = useNavItems();
const { resolvedAppearance, updateAppearance } = useAppearance();

const term = ref('');
const results = ref<QuickResults>({ projects: [], tasks: [] });
const active = ref(0);
const input = ref<HTMLInputElement | null>(null);
const list = ref<HTMLElement | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;
let requestId = 0;

const canCreate = computed(() => page.props.auth.user.role !== 'client');

function normalize(value: string): string {
    return value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

function go(href: string | { url: string }): void {
    paletteOpen.value = false;
    router.visit(typeof href === 'string' ? href : href.url);
}

const staticItems = computed<Item[]>(() => {
    const items: Item[] = [];

    if (canCreate.value) {
        items.push({
            id: 'action:new-task',
            group: 'actions',
            label: t('quick.new_task'),
            hint: 'N',
            icon: Plus,
            run: () => {
                paletteOpen.value = false;
                quickTaskOpen.value = true;
            },
        });
    }

    items.push({
        id: 'action:theme',
        group: 'actions',
        label: t('quick.toggle_theme'),
        icon: SunMoon,
        run: () => {
            updateAppearance(
                resolvedAppearance.value === 'dark' ? 'light' : 'dark',
            );
            paletteOpen.value = false;
        },
    });

    for (const nav of [
        ...mainNavItems.value,
        ...adminNavItems.value,
        settingsItem.value,
    ]) {
        items.push({
            id: `nav:${nav.title}`,
            group: 'navigation',
            label: nav.title,
            icon: nav.icon ?? Search,
            run: () => go(nav.href as string | { url: string }),
        });
    }

    return items;
});

const items = computed<Item[]>(() => {
    const q = normalize(term.value.trim());
    const filtered = q
        ? staticItems.value.filter((item) => normalize(item.label).includes(q))
        : staticItems.value;

    const found: Item[] = [
        ...results.value.projects.map((p): Item => ({
            id: `project:${p.id}`,
            group: 'projects',
            label: p.name,
            hint: p.archived ? t('quick.archived') : undefined,
            icon: FolderKanban,
            muted: p.archived,
            run: () => go(showProject(p.id)),
        })),
        ...results.value.tasks.map((task): Item => ({
            id: `task:${task.id}`,
            group: 'tasks',
            label: task.title,
            hint: task.project ?? undefined,
            icon: task.completed ? CircleCheck : ListTodo,
            muted: task.completed,
            run: () => go(showTask(task.id)),
        })),
    ];

    if (q.length >= 2) {
        found.push({
            id: 'search:all',
            group: 'tasks',
            label: t('quick.search_all', { term: term.value.trim() }),
            icon: Search,
            run: () => go(searchPage({ query: { q: term.value.trim() } }).url),
        });
    }

    return [...filtered, ...found];
});

const groups = computed(() => {
    const order: Item['group'][] = [
        'actions',
        'navigation',
        'projects',
        'tasks',
    ];

    return order
        .map((group) => ({
            group,
            items: items.value.filter((item) => item.group === group),
        }))
        .filter((g) => g.items.length);
});

watch(term, (value) => {
    active.value = 0;
    clearTimeout(timer);
    const q = value.trim();

    if (q.length < 2) {
        results.value = { projects: [], tasks: [] };

        return;
    }

    timer = setTimeout(async () => {
        const id = ++requestId;

        try {
            const data = await getJson<QuickResults>(
                quickSearch({ query: { q } }).url,
            );

            if (id === requestId) {
                results.value = data;
            }
        } catch {
            // Hálózati hiba: a statikus parancsok továbbra is működnek.
        }
    }, 200);
});

watch(paletteOpen, async (open) => {
    if (open) {
        term.value = '';
        results.value = { projects: [], tasks: [] };
        active.value = 0;
        await nextTick();
        input.value?.focus();
    }
});

async function move(step: number): Promise<void> {
    const count = items.value.length;

    if (!count) {
        return;
    }

    active.value = (active.value + step + count) % count;
    await nextTick();
    list.value
        ?.querySelector(`[data-index="${active.value}"]`)
        ?.scrollIntoView({ block: 'nearest' });
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        void move(1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        void move(-1);
    } else if (event.key === 'Enter') {
        event.preventDefault();
        items.value[active.value]?.run();
    }
}

function indexOf(item: Item): number {
    return items.value.indexOf(item);
}
</script>

<template>
    <Dialog v-model:open="paletteOpen">
        <DialogContent
            class="top-[15%] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-xl"
            :show-close-button="false"
        >
            <DialogTitle class="sr-only">{{
                t('quick.palette_hint')
            }}</DialogTitle>
            <div class="flex items-center gap-2 border-b px-3">
                <Search
                    class="size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    ref="input"
                    v-model="term"
                    type="text"
                    maxlength="100"
                    autocomplete="off"
                    class="h-12 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    :placeholder="t('quick.palette_placeholder')"
                    role="combobox"
                    aria-expanded="true"
                    aria-controls="command-list"
                    :aria-activedescendant="
                        items[active] ? `cmd-${active}` : undefined
                    "
                    @keydown="onKeydown"
                />
                <kbd
                    class="hidden rounded border bg-muted px-1.5 py-0.5 text-[10px] text-muted-foreground sm:inline"
                    >Esc</kbd
                >
            </div>
            <div
                id="command-list"
                ref="list"
                role="listbox"
                class="max-h-[60dvh] overflow-y-auto p-1.5"
            >
                <template v-if="groups.length">
                    <div v-for="g in groups" :key="g.group" class="mb-1">
                        <p
                            class="px-2 pt-2 pb-1 text-xs font-medium text-muted-foreground"
                        >
                            {{ t(`quick.groups.${g.group}`) }}
                        </p>
                        <div
                            v-for="item in g.items"
                            :id="`cmd-${indexOf(item)}`"
                            :key="item.id"
                            role="option"
                            :data-index="indexOf(item)"
                            :aria-selected="indexOf(item) === active"
                            class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-2 text-sm"
                            :class="[
                                indexOf(item) === active ? 'bg-accent' : '',
                                item.muted ? 'text-muted-foreground' : '',
                            ]"
                            @mousemove="active = indexOf(item)"
                            @click="item.run()"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1 truncate">{{
                                item.label
                            }}</span>
                            <span
                                v-if="item.hint"
                                class="max-w-[40%] shrink-0 truncate text-xs text-muted-foreground"
                                >{{ item.hint }}</span
                            >
                        </div>
                    </div>
                </template>
                <p
                    v-else
                    class="px-2 py-6 text-center text-sm text-muted-foreground"
                >
                    {{ t('quick.palette_empty') }}
                </p>
            </div>
            <p
                class="hidden border-t px-3 py-2 text-xs text-muted-foreground sm:block"
            >
                {{ t('quick.keys') }}
            </p>
        </DialogContent>
    </Dialog>
</template>
