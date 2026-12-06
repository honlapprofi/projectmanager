<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { t } from '@/composables/useI18n';
import type { PaginationLink } from '@/types';

const props = defineProps<{
    links: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();

const pages = computed(() =>
    props.links.map((link, index) => ({
        ...link,
        label:
            index === 0
                ? '‹'
                : index === props.links.length - 1
                  ? '›'
                  : link.label,
    })),
);
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-col items-center justify-between gap-3 sm:flex-row"
        :aria-label="t('pagination.label')"
    >
        <p v-if="total !== undefined" class="text-sm text-muted-foreground">
            {{
                t('pagination.summary', { from: from ?? 0, to: to ?? 0, total })
            }}
        </p>
        <div class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in pages" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :class="[
                        'inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2 text-sm transition-colors',
                        link.active
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'hover:bg-accent',
                    ]"
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ link.label }}
                </Link>
                <span
                    v-else
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2 text-sm text-muted-foreground opacity-50"
                >
                    {{ link.label }}
                </span>
            </template>
        </div>
    </nav>
</template>
