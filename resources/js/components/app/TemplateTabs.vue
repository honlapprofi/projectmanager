<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FolderKanban, LayoutTemplate } from '@lucide/vue';
import { t } from '@/composables/useI18n';
import { index as projectTemplatesIndex } from '@/routes/project-templates';
import { index as templatesIndex } from '@/routes/templates';

defineProps<{ active: 'tasks' | 'projects' }>();

const tabs = [
    {
        value: 'projects',
        label: () => t('templates.tab_projects'),
        href: projectTemplatesIndex(),
        icon: FolderKanban,
    },
    {
        value: 'tasks',
        label: () => t('templates.tab_tasks'),
        href: templatesIndex(),
        icon: LayoutTemplate,
    },
] as const;
</script>

<template>
    <nav
        class="inline-flex w-fit rounded-lg border bg-card p-1"
        :aria-label="t('nav.templates')"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.value"
            :href="tab.href"
            :aria-current="active === tab.value ? 'page' : undefined"
            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition"
            :class="
                active === tab.value
                    ? 'bg-primary text-primary-foreground shadow-xs'
                    : 'text-muted-foreground hover:text-foreground'
            "
        >
            <component :is="tab.icon" class="size-4" aria-hidden="true" />
            {{ tab.label() }}
        </Link>
    </nav>
</template>
