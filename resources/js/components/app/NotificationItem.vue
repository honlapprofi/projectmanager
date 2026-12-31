<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    AlarmClock,
    AtSign,
    BadgeCheck,
    Columns3,
    Gauge,
    ListTodo,
    MessageSquare,
} from '@lucide/vue';
import type { Component } from 'vue';
import { formatDateTime, formatRelative } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import { read as readNotification } from '@/routes/notifications';
import type { AppNotification, NotificationCategory } from '@/types';

/**
 * Egy ertesites sora. Kattintasra olvasottra all, es megnyitja, amirol szol.
 */
const props = defineProps<{ item: AppNotification }>();

const icons: Record<NotificationCategory, Component> = {
    mention: AtSign,
    comment: MessageSquare,
    approval: BadgeCheck,
    status: Columns3,
    task: ListTodo,
    deadline: AlarmClock,
    retainer: Gauge,
};

function open(): void {
    const { url, id, is_read } = props.item;
    const visit = (): void => {
        if (url) {
            router.visit(url);
        }
    };

    if (is_read) {
        visit();

        return;
    }

    router.post(
        readNotification(id).url,
        {},
        { preserveScroll: true, preserveState: true, onSuccess: visit },
    );
}
</script>

<template>
    <component
        :is="item.url ? 'a' : 'button'"
        :href="item.url ?? undefined"
        :type="item.url ? undefined : 'button'"
        class="flex w-full items-start gap-3 px-3 py-2.5 text-left text-sm transition-colors outline-none hover:bg-accent focus-visible:bg-accent"
        @click.exact.prevent="open"
    >
        <component
            :is="icons[item.category]"
            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
            aria-hidden="true"
        />
        <span class="min-w-0 flex-1">
            <span
                class="block truncate"
                :class="item.is_read ? 'text-foreground/80' : 'font-semibold'"
                >{{ item.title }}</span
            >
            <span
                class="line-clamp-2 break-words whitespace-normal text-muted-foreground"
                >{{ item.text }}</span
            >
            <span class="mt-0.5 block truncate text-xs text-muted-foreground">
                <template v-if="item.context">{{ item.context }} · </template
                ><time
                    :datetime="item.created_at ?? undefined"
                    :title="formatDateTime(item.created_at)"
                    >{{ formatRelative(item.created_at) }}</time
                >
            </span>
        </span>
        <span
            v-if="!item.is_read"
            class="mt-1.5 size-2 shrink-0 rounded-full bg-primary"
            role="img"
            :aria-label="t('notifications.unread')"
        />
    </component>
</template>
