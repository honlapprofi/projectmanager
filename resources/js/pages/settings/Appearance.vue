<script setup lang="ts">
import { t } from '@/composables/useI18n';
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('settings.nav.appearance'),
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="t('settings.nav.appearance')" />

    <h1 class="sr-only">{{ t('settings.nav.appearance') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="t('settings.nav.appearance')"
            :description="t('appearance.description')"
        />
        <AppearanceTabs />
    </div>
</template>
