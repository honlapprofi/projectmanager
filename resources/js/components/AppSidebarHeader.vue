<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Command, Plus, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NotificationBell from '@/components/app/NotificationBell.vue';
import RunningTimer from '@/components/app/RunningTimer.vue';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { t } from '@/composables/useI18n';
import { paletteOpen, quickTaskOpen } from '@/composables/useQuickActions';
import { search } from '@/routes';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const canCreate = computed(() => page.props.auth.user.role !== 'client');
const term = ref(
    new URLSearchParams(page.url.split('?')[1] ?? '').get('q') ?? '',
);

function submit(): void {
    if (term.value.trim().length === 0) {
        return;
    }

    router.get(search({ query: { q: term.value.trim() } }).url);
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <div
                v-if="breadcrumbs && breadcrumbs.length > 0"
                class="hidden min-w-0 sm:block"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>
        <RunningTimer />
        <form
            role="search"
            class="relative w-full max-w-56 sm:max-w-xs"
            @submit.prevent="submit"
        >
            <Search
                class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                v-model="term"
                type="search"
                enterkeyhint="search"
                maxlength="100"
                class="h-9 w-full rounded-md border border-input bg-transparent pr-3 pl-8 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                :placeholder="t('search.placeholder')"
                :aria-label="t('search.placeholder')"
            />
        </form>
        <Button
            variant="outline"
            size="icon"
            class="hidden shrink-0 sm:inline-flex"
            :title="t('quick.palette_hint')"
            :aria-label="t('quick.palette_hint')"
            @click="paletteOpen = true"
        >
            <Command />
        </Button>
        <Button
            v-if="canCreate"
            size="icon"
            class="shrink-0"
            :title="t('quick.new_task_hint')"
            :aria-label="t('quick.new_task_hint')"
            @click="quickTaskOpen = true"
        >
            <Plus />
        </Button>
        <NotificationBell />
    </header>
</template>
