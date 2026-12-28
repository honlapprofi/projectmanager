<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, Settings } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NotificationItem from '@/components/app/NotificationItem.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/composables/useI18n';
import { edit as editPreferences } from '@/routes/notification-preferences';
import { index as notificationsIndex, readAll } from '@/routes/notifications';
import type { AppNotification, PaginationLink } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('notifications.title'), href: notificationsIndex() },
        ],
    },
});

defineProps<{
    items: AppNotification[];
    pagination: {
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    unreadOnly: boolean;
}>();

const page = usePage();
const unread = computed(() => page.props.unreadNotifications);
const tabs = [
    { unread: false, label: t('notifications.filter_all') },
    { unread: true, label: t('notifications.filter_unread') },
];
</script>

<template>
    <Head :title="t('notifications.title')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('notifications.title')"
            :description="t('notifications.description')"
        >
            <template #actions>
                <Button
                    v-if="unread > 0"
                    variant="outline"
                    @click="
                        router.post(readAll().url, {}, { preserveScroll: true })
                    "
                >
                    <CheckCheck /> {{ t('notifications.mark_all') }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="editPreferences()"
                        ><Settings /> {{ t('notifications.preferences') }}</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <nav
            class="flex w-fit rounded-lg border bg-card p-1"
            :aria-label="t('notifications.title')"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.label"
                :href="
                    notificationsIndex(
                        tab.unread ? { query: { unread: 1 } } : undefined,
                    )
                "
                :aria-current="unreadOnly === tab.unread ? 'page' : undefined"
                class="rounded-md px-3 py-1.5 text-sm font-medium transition"
                :class="
                    unreadOnly === tab.unread
                        ? 'bg-primary text-primary-foreground shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'
                "
                >{{ tab.label }}</Link
            >
        </nav>

        <ul
            v-if="items.length"
            class="max-w-3xl divide-y overflow-hidden rounded-xl border bg-card"
        >
            <li v-for="item in items" :key="item.id">
                <NotificationItem :item="item" />
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="Bell"
            :title="t('notifications.empty')"
            :description="t('notifications.empty_hint')"
        />

        <Pagination class="max-w-3xl" v-bind="pagination" />
    </div>
</template>
