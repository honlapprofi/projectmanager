<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import HoneypotFields from '@/components/app/HoneypotFields.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { update } from '@/routes/password';
import type { HoneypotData } from '@/types';

defineOptions({
    layout: {
        title: t('auth.reset.title'),
        description: t('auth.reset.description'),
    },
});

defineProps<{
    token: string;
    email: string;
    passwordRules: string;
    honeypot?: HoneypotData;
}>();
</script>

<template>
    <Head :title="t('auth.reset.title')" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="relative"
    >
        <HoneypotFields :honeypot="honeypot" />
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">{{ t('fields.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="username"
                    :model-value="email"
                    readonly
                />
                <InputError :message="errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="password">{{ t('fields.new_password') }}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    autofocus
                    :passwordrules="passwordRules"
                />
                <p class="text-xs text-muted-foreground">
                    {{ t('auth.password_policy') }}
                </p>
                <InputError :message="errors.password" />
            </div>
            <div class="grid gap-2">
                <Label for="password_confirmation">{{
                    t('fields.password_confirmation')
                }}</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>
            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="processing"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />
                {{ t('auth.reset.submit') }}
            </Button>
        </div>
    </Form>
</template>
