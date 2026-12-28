<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { edit, update } from '@/routes/notification-preferences';
import type { NotificationCategory } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('settings.nav.notifications'), href: edit() }],
    },
});

const props = defineProps<{
    categories: { value: NotificationCategory; enabled: boolean }[];
}>();

const form = useForm({
    enabled: props.categories.filter((c) => c.enabled).map((c) => c.value),
});

function toggle(value: NotificationCategory, on: boolean): void {
    form.enabled = on
        ? [...form.enabled, value]
        : form.enabled.filter((item) => item !== value);
}

function save(): void {
    form.submit(update(), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('settings.nav.notifications')" />

    <h1 class="sr-only">{{ t('settings.nav.notifications') }}</h1>

    <form class="space-y-6" @submit.prevent="save">
        <Heading
            variant="small"
            :title="t('notifications.mail_title')"
            :description="t('notifications.mail_description')"
        />

        <ul class="divide-y rounded-xl border bg-card">
            <li
                v-for="category in categories"
                :key="category.value"
                class="flex items-start gap-3 px-4 py-3"
            >
                <Checkbox
                    :id="`mail-${category.value}`"
                    class="mt-0.5"
                    :model-value="form.enabled.includes(category.value)"
                    :aria-describedby="`mail-${category.value}-hint`"
                    @update:model-value="
                        toggle(category.value, $event === true)
                    "
                />
                <div class="grid gap-1">
                    <Label :for="`mail-${category.value}`">{{
                        t(`notifications.categories.${category.value}`)
                    }}</Label>
                    <p
                        :id="`mail-${category.value}-hint`"
                        class="text-sm text-muted-foreground"
                    >
                        {{
                            t(`notifications.category_hints.${category.value}`)
                        }}
                    </p>
                </div>
            </li>
        </ul>

        <Button type="submit" :disabled="form.processing">
            <Spinner v-if="form.processing" />{{ t('common.save') }}
        </Button>
    </form>
</template>
