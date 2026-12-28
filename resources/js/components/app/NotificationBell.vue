<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed, ref } from 'vue';
import NotificationItem from '@/components/app/NotificationItem.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { getJson } from '@/composables/useQuickActions';
import {
    index as notificationsIndex,
    latest,
    readAll,
} from '@/routes/notifications';
import type { AppNotification } from '@/types';

/**
 * Harang a fejlecben: olvasatlanok szama es a legutobbi ertesitesek.
 */
const page = usePage();
const unread = computed(() => page.props.unreadNotifications);
const items = ref<AppNotification[]>([]);
const loading = ref(false);
const failed = ref(false);

async function load(open: boolean): Promise<void> {
    if (!open) {
        return;
    }

    loading.value = items.value.length === 0;
    failed.value = false;

    try {
        items.value = (
            await getJson<{ items: AppNotification[] }>(latest().url)
        ).items;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

function markAll(): void {
    router.post(
        readAll().url,
        {},
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <DropdownMenu @update:open="load">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative shrink-0"
                :title="t('notifications.bell')"
                :aria-label="
                    unread > 0
                        ? t('notifications.bell_unread', { count: unread })
                        : t('notifications.bell')
                "
            >
                <Bell />
                <span
                    v-if="unread > 0"
                    class="absolute -top-0.5 -right-0.5 inline-flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] leading-none font-semibold text-white tabular-nums"
                    aria-hidden="true"
                    >{{ unread > 99 ? '99+' : unread }}</span
                >
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="w-[min(24rem,calc(100vw-1.5rem))] p-0"
        >
            <div class="flex items-center justify-between border-b px-3 py-2">
                <p class="text-sm font-semibold">
                    {{ t('notifications.title') }}
                </p>
                <DropdownMenuItem
                    v-if="unread > 0"
                    class="cursor-pointer text-xs text-primary"
                    @select="markAll"
                >
                    {{ t('notifications.mark_all') }}
                </DropdownMenuItem>
            </div>
            <div class="max-h-96 divide-y overflow-y-auto">
                <div v-if="loading" class="flex justify-center py-8">
                    <Spinner />
                </div>
                <p
                    v-else-if="failed || items.length === 0"
                    class="px-3 py-8 text-center text-sm text-muted-foreground"
                >
                    {{
                        failed
                            ? t('notifications.load_error')
                            : t('notifications.empty')
                    }}
                </p>
                <template v-else>
                    <DropdownMenuItem
                        v-for="item in items"
                        :key="item.id"
                        as-child
                        class="cursor-pointer rounded-none px-3 py-2.5"
                    >
                        <NotificationItem :item="item" />
                    </DropdownMenuItem>
                </template>
            </div>
            <DropdownMenuItem
                as-child
                class="cursor-pointer justify-center rounded-none border-t py-2.5"
            >
                <Link :href="notificationsIndex()">{{
                    t('notifications.view_all')
                }}</Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
