<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import HoneypotFields from '@/components/app/HoneypotFields.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import type { HoneypotData } from '@/types';

defineOptions({
    layout: {
        title: t('auth.login.title'),
        description: t('auth.login.description'),
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    honeypot?: HoneypotData;
}>();
</script>

<template>
    <Head :title="t('auth.login.head')" />

    <div
        v-if="status"
        class="mb-4 rounded-md bg-green-50 p-3 text-center text-sm font-medium text-green-700 dark:bg-green-950 dark:text-green-300"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="relative flex flex-col gap-6"
    >
        <HoneypotFields :honeypot="honeypot" />

        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">{{ t('fields.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="username"
                    placeholder="nev@ceg.hu"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">{{ t('fields.password') }}</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                    >
                        {{ t('auth.login.forgot') }}
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                />
                <InputError :message="errors.password" />
            </div>

            <Label for="remember" class="flex items-center space-x-3">
                <Checkbox id="remember" name="remember" :tabindex="3" />
                <span>{{ t('auth.login.remember') }}</span>
            </Label>

            <Button
                type="submit"
                class="mt-2 w-full"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ t('auth.login.submit') }}
            </Button>
        </div>
    </Form>

    <p class="mt-6 text-center text-xs text-muted-foreground">
        {{ t('auth.login.no_registration') }}
    </p>
</template>
