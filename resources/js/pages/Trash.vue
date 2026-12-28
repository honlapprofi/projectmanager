<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArchiveRestore, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    destroy as purgeItem,
    index as trashIndex,
    restore as restoreItem,
} from '@/routes/trash';
import type { PaginationLink } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: t('nav.trash'), href: trashIndex() }] },
});

const props = defineProps<{
    type: 'tasks' | 'projects' | 'workspaces' | 'users';
    tabs: { value: string; count: number }[];
    items: {
        data: {
            id: number;
            title: string;
            context: string | null;
            deleted_at: string | null;
        }[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    canPurge: boolean;
}>();

const restoring = ref<number | null>(null);

function restore(id: number): void {
    router.post(
        restoreItem({ type: props.type, id }).url,
        {},
        {
            preserveScroll: true,
            onStart: () => (restoring.value = id),
            onFinish: () => (restoring.value = null),
        },
    );
}
</script>

<template>
    <Head :title="t('nav.trash')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('trash.title')"
            :description="t('trash.description')"
        />

        <nav
            v-if="tabs.length > 1"
            class="flex w-fit max-w-full flex-wrap rounded-lg border bg-card p-1"
            :aria-label="t('nav.trash')"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.value"
                :href="trashIndex({ query: { type: tab.value } })"
                :aria-current="type === tab.value ? 'page' : undefined"
                class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition"
                :class="
                    type === tab.value
                        ? 'bg-primary text-primary-foreground shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'
                "
            >
                {{ t(`trash.tabs.${tab.value}`) }}
                <span class="tabular-nums opacity-75">{{ tab.count }}</span>
            </Link>
        </nav>

        <ul
            v-if="items.data.length"
            class="max-w-4xl divide-y rounded-xl border bg-card"
        >
            <li
                v-for="item in items.data"
                :key="item.id"
                class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ item.title }}</p>
                    <p class="truncate text-xs text-muted-foreground">
                        <template v-if="item.context"
                            >{{ item.context }} ·
                        </template>
                        {{
                            t('trash.deleted_at', {
                                date: formatDateTime(item.deleted_at),
                            })
                        }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="restoring !== null"
                        @click="restore(item.id)"
                    >
                        <ArchiveRestore /> {{ t('trash.restore') }}
                    </Button>
                    <ConfirmAction
                        v-if="canPurge"
                        :action="purgeItem({ type, id: item.id })"
                        :title="t('trash.purge_title', { name: item.title })"
                        :description="t('trash.purge_description')"
                        :confirm-label="t('trash.purge')"
                    >
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('trash.purge')"
                            ><Trash2
                        /></Button>
                    </ConfirmAction>
                </div>
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="Trash2"
            :title="t('trash.empty')"
            :description="t('trash.empty_hint')"
        />

        <Pagination
            class="max-w-4xl"
            :links="items.links"
            :from="items.from"
            :to="items.to"
            :total="items.total"
        />
    </div>
</template>
