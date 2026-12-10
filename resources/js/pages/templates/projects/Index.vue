<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    FolderKanban,
    ListChecks,
    Pencil,
    Plus,
    Rocket,
    Trash2,
} from '@lucide/vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TemplateTabs from '@/components/app/TemplateTabs.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/composables/useI18n';
import {
    create as createTemplate,
    destroy as destroyTemplate,
    edit as editTemplate,
    index as projectTemplatesIndex,
} from '@/routes/project-templates';
import { create as createProject } from '@/routes/projects';
import type { ProjectTemplate } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('nav.templates'), href: projectTemplatesIndex() },
        ],
    },
});

defineProps<{
    templates: ProjectTemplate[];
    canCreateProject: boolean;
}>();
</script>

<template>
    <Head :title="t('project_templates.title')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <TemplateTabs active="projects" />

        <PageHeader
            :title="t('project_templates.title')"
            :description="t('project_templates.description')"
        >
            <template #actions>
                <Button as-child>
                    <Link :href="createTemplate()"
                        ><Plus /> {{ t('project_templates.create') }}</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="!templates.length"
            :icon="FolderKanban"
            :title="t('project_templates.empty')"
            :description="t('project_templates.empty_hint')"
        />

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="template in templates"
                :key="template.id"
                class="flex flex-col gap-3 rounded-xl border bg-card p-4"
            >
                <header class="flex items-start gap-2">
                    <span
                        class="mt-1.5 size-3 shrink-0 rounded-full"
                        :style="{ backgroundColor: template.color }"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-semibold">
                            {{ template.name }}
                        </h2>
                        <p
                            class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <ListChecks class="size-3.5" aria-hidden="true" />
                            {{
                                t('project_templates.tasks_count', {
                                    count: template.tasks_count ?? 0,
                                })
                            }}
                        </p>
                    </div>
                    <Button
                        v-if="template.can.update"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('common.edit')"
                        as-child
                    >
                        <Link :href="editTemplate(template.id)"
                            ><Pencil
                        /></Link>
                    </Button>
                    <ConfirmAction
                        v-if="template.can.delete"
                        :action="destroyTemplate(template.id)"
                        :title="t('project_templates.delete_title')"
                        :description="t('project_templates.delete_description')"
                        :confirm-label="t('common.delete')"
                    >
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('common.delete')"
                            ><Trash2
                        /></Button>
                    </ConfirmAction>
                </header>
                <p
                    v-if="template.description"
                    class="line-clamp-3 text-sm text-muted-foreground"
                >
                    {{ template.description }}
                </p>
                <div class="mt-auto flex items-center justify-between gap-2">
                    <p
                        v-if="template.creator"
                        class="truncate text-xs text-muted-foreground"
                    >
                        {{
                            t('project_templates.by', {
                                name: template.creator,
                            })
                        }}
                    </p>
                    <Button
                        v-if="canCreateProject"
                        size="sm"
                        variant="outline"
                        class="ml-auto"
                        as-child
                    >
                        <Link
                            :href="
                                createProject({
                                    query: { template: template.id },
                                })
                            "
                            ><Rocket />
                            {{ t('project_templates.start_project') }}</Link
                        >
                    </Button>
                </div>
            </article>
        </div>
    </div>
</template>
