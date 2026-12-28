<script setup lang="ts">
import { Bug } from '@lucide/vue';
import { t } from '@/composables/useI18n';
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800 dark:bg-rose-950 dark:text-rose-300"
    >
        <Bug class="size-3" aria-hidden="true" />
        {{ t('bug_report.badge') }}
    </span>
</template>
