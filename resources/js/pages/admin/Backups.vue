<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { DatabaseBackup, Download, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DriveBackupCard from '@/components/app/DriveBackupCard.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatBytes, formatDateTime } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    destroy as destroyBackup,
    download as downloadBackup,
    index as backupsIndex,
    store as storeBackup,
} from '@/routes/admin/backups';
import type { DriveBackup } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.backups'), href: backupsIndex() }],
    },
});

defineProps<{
    backups: { name: string; size: number; created_at: string }[];
    keep: number;
    scheduleTime: string;
    drive: DriveBackup;
}>();

const creating = ref(false);

function create(): void {
    router.post(
        storeBackup().url,
        {},
        {
            preserveScroll: true,
            onStart: () => (creating.value = true),
            onFinish: () => (creating.value = false),
        },
    );
}
</script>

<template>
    <Head :title="t('nav.backups')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('backups.title')"
            :description="
                t('backups.description', { time: scheduleTime, keep })
            "
        >
            <template #actions>
                <Button :disabled="creating" @click="create">
                    <Spinner v-if="creating" /><Plus v-else />
                    {{ t('backups.create') }}
                </Button>
            </template>
        </PageHeader>

        <DriveBackupCard :drive="drive" />

        <ul
            v-if="backups.length"
            class="max-w-3xl divide-y rounded-xl border bg-card"
        >
            <li
                v-for="backup in backups"
                :key="backup.name"
                class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate font-mono text-sm">{{ backup.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatDateTime(backup.created_at) }} ·
                        {{ formatBytes(backup.size) }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <a :href="downloadBackup(backup.name).url"
                            ><Download /> {{ t('backups.download') }}</a
                        >
                    </Button>
                    <ConfirmAction
                        :action="destroyBackup(backup.name)"
                        :title="t('backups.delete_title')"
                        :description="t('backups.delete_description')"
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
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="DatabaseBackup"
            :title="t('backups.empty')"
            :description="t('backups.empty_hint')"
        />

        <p class="max-w-3xl text-xs text-muted-foreground">
            {{ t('backups.security_note') }}
        </p>
    </div>
</template>
