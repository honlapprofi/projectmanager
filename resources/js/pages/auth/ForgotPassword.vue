<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import HoneypotFields from '@/components/app/HoneypotFields.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { login } from '@/routes';
import { email } from '@/routes/password';
import type { HoneypotData } from '@/types';

defineOptions({
    layout: {
        title: t('auth.forgot.title'),
        description: t('auth.forgot.description'),
    },
});

defineProps<{
    status?: string;
    honeypot?: HoneypotData;
}>();
</script>

<template>
    <Head :title="t('auth.forgot.title')" />

    <div
        v-if="status"
        class="mb-4 rounded-md bg-green-50 p-3 text-center text-sm font-medium text-green-700 dark:bg-green-950 dark:text-green-300"
    >
        {{ status }}
    </div>

    <div class="space-y-6">
        <Form
            v-bind="email.form()"
            v-slot="{ errors, processing }"
            class="relative"
        >
            <HoneypotFields :honeypot="honeypot" />
            <div class="grid gap-2">
                <Label for="email">{{ t('fields.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="username"
                    required
                    v-focus
                    placeholder="nev@ceg.hu"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="my-6">
                <Button
                    class="w-full"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.forgot.submit') }}
                </Button>
            </div>
        </Form>

        <div class="space-x-1 text-center text-sm text-muted-foreground">
            <TextLink :href="login()">{{ t('auth.back_to_login') }}</TextLink>
        </div>
    </div>
</template>
