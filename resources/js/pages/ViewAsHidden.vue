<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { EyeOff } from '@lucide/vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { t } from '@/composables/useI18n';
</script>

<template>
    <Head :title="t('view_as.hidden_title')" />

    <div class="p-4 md:p-6">
        <EmptyState
            :icon="EyeOff"
            :title="t('view_as.hidden_title')"
            :description="t('view_as.hidden_description')"
        />
    </div>
</template>
