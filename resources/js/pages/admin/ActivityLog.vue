<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import { Button } from '@/components/ui/button';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import { formatDateTime } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    destroy as purgeActivity,
    index as activityIndex,
} from '@/routes/admin/activity';
import type { SimplePaginated } from '@/types';

type Log = {
    id: number;
    event: string;
    user: string | null;
    subject_type: string | null;
    subject_id: number | null;
    properties: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.activity'), href: activityIndex() }],
    },
});

const props = defineProps<{
    logs: SimplePaginated<Log>;
    filters: { event: string; user: number | null };
}>();

const filters = reactive({ ...props.filters });

watch(filters, () => {
    router.get(
        activityIndex({ query: { event: filters.event || undefined } }).url,
        {},
        { preserveState: true, replace: true },
    );
});

const periods = ['week', 'two_weeks', 'month', 'all'] as const;
const purgePeriod = ref<(typeof periods)[number]>('month');

const groups = [
    'activity',
    'auth',
    'security',
    'user',
    'workspace',
    'project',
    'task',
    'task_status',
    'label',
    'retainer',
    'template',
    'settings',
    'backup',
    'notification',
    'projects',
];

function details(log: Log): string {
    if (!log.properties) {
        return '';
    }

    return Object.entries(log.properties)
        .map(
            ([key, value]) =>
                `${key}: ${Array.isArray(value) ? value.join(', ') : String(value)}`,
        )
        .join(' · ');
}
</script>

<template>
    <Head :title="t('nav.activity')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('activity.title')"
            :description="t('activity.description')"
        >
            <template #actions>
                <NativeSelect
                    v-model="purgePeriod"
                    class="w-56"
                    :aria-label="t('activity.purge_period')"
                >
                    <option
                        v-for="period in periods"
                        :key="period"
                        :value="period"
                    >
                        {{ t(`activity.periods.${period}`) }}
                    </option>
                </NativeSelect>
                <ConfirmAction
                    :action="purgeActivity({ query: { period: purgePeriod } })"
                    :title="t('activity.purge_title')"
                    :description="
                        t('activity.purge_description', {
                            period: t(
                                `activity.periods.${purgePeriod}`,
                            ).toLowerCase(),
                        })
                    "
                    :confirm-label="t('activity.purge')"
                >
                    <Button variant="destructive">{{
                        t('activity.purge')
                    }}</Button>
                </ConfirmAction>
            </template>
        </PageHeader>

        <NativeSelect
            v-model="filters.event"
            class="max-w-xs"
            :aria-label="t('activity.filter')"
        >
            <option value="">{{ t('activity.all') }}</option>
            <option v-for="group in groups" :key="group" :value="`${group}.`">
                {{ t(`activity.groups.${group}`) }}
            </option>
        </NativeSelect>

        <div class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full min-w-[44rem] text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">
                            {{ t('activity.time') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('activity.user') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('activity.event') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('activity.details') }}
                        </th>
                        <th class="px-4 py-2 font-medium">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="log in logs.data" :key="log.id">
                        <td
                            class="px-4 py-2 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDateTime(log.created_at) }}
                        </td>
                        <td class="px-4 py-2">
                            {{ log.user ?? t('common.system') }}
                        </td>
                        <td class="px-4 py-2">
                            {{ t(`activity.events.${log.event}`) }}
                        </td>
                        <td
                            class="max-w-xs truncate px-4 py-2 text-xs text-muted-foreground"
                            :title="details(log)"
                        >
                            <span v-if="log.subject_type"
                                >{{ log.subject_type }} #{{
                                    log.subject_id
                                }}</span
                            >
                            {{ details(log) }}
                        </td>
                        <td
                            class="px-4 py-2 font-mono text-xs text-muted-foreground"
                        >
                            {{ log.ip_address }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination
            :links="logs.links"
            :from="logs.from"
            :to="logs.to"
            :total="logs.total"
        />
    </div>
</template>
