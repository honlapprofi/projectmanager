<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/composables/useI18n';
import { edit, update } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('settings.nav.profile'), href: edit() }],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head :title="t('settings.nav.profile')" />

    <h1 class="sr-only">{{ t('settings.nav.profile') }}</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('profile.title')"
            :description="t('profile.description')"
        />

        <Form
            v-bind="update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">{{ t('fields.name') }}</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="user.name"
                    required
                    maxlength="120"
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ t('fields.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    :model-value="user.email"
                    readonly
                    disabled
                />
                <p class="text-xs text-muted-foreground">
                    {{ t('profile.email_hint') }}
                </p>
            </div>

            <div class="grid gap-1 text-sm">
                <span class="text-muted-foreground">{{
                    t('fields.role')
                }}</span>
                <span class="font-medium">{{ user.role_label }}</span>
            </div>

            <Button :disabled="processing" data-test="update-profile-button">{{
                t('common.save')
            }}</Button>
        </Form>
    </div>
</template>
