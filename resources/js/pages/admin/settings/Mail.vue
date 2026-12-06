<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { ref } from 'vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import {
    edit as mailEdit,
    test as mailTest,
    update as mailUpdate,
} from '@/routes/admin/settings/mail';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.mail_settings'), href: mailEdit() }],
    },
});

const props = defineProps<{
    settings: {
        host: string;
        port: number;
        encryption: string;
        username: string;
        from_address: string;
        from_name: string;
        has_password: boolean;
        configured: boolean;
    };
}>();

const form = useForm({
    host: props.settings.host,
    port: props.settings.port,
    encryption: props.settings.encryption,
    username: props.settings.username,
    password: '',
    from_address: props.settings.from_address,
    from_name: props.settings.from_name,
});

const testing = ref(false);

function submit(): void {
    form.submit(mailUpdate(), {
        preserveScroll: true,
        onSuccess: () => form.reset('password'),
    });
}

function sendTest(): void {
    router.post(
        mailTest().url,
        {},
        {
            preserveScroll: true,
            onStart: () => (testing.value = true),
            onFinish: () => (testing.value = false),
        },
    );
}
</script>

<template>
    <Head :title="t('nav.mail_settings')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('mail_settings.title')"
            :description="t('mail_settings.description')"
        />

        <p
            v-if="!settings.configured"
            class="max-w-2xl rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
        >
            {{ t('mail_settings.not_configured') }}
        </p>

        <form class="grid max-w-2xl gap-6" @submit.prevent="submit">
            <div class="grid gap-4 rounded-xl border bg-card p-4 sm:p-6">
                <div class="grid gap-4 sm:grid-cols-[1fr_8rem]">
                    <div class="grid gap-2">
                        <Label for="m-host">{{ t('fields.host') }}</Label>
                        <Input
                            id="m-host"
                            v-model="form.host"
                            required
                            placeholder="mail.domain.hu"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.host" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="m-port">{{ t('fields.port') }}</Label>
                        <Input
                            id="m-port"
                            v-model.number="form.port"
                            type="number"
                            min="1"
                            max="65535"
                            required
                        />
                        <InputError :message="form.errors.port" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="m-enc">{{ t('fields.encryption') }}</Label>
                    <NativeSelect id="m-enc" v-model="form.encryption">
                        <option value="ssl">
                            {{ t('mail_settings.encryption.ssl') }}
                        </option>
                        <option value="tls">
                            {{ t('mail_settings.encryption.tls') }}
                        </option>
                        <option value="none">
                            {{ t('mail_settings.encryption.none') }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.encryption" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="m-user">{{ t('fields.username') }}</Label>
                        <Input
                            id="m-user"
                            v-model="form.username"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.username" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="m-pass">{{ t('fields.password') }}</Label>
                        <PasswordInput
                            id="m-pass"
                            v-model="form.password"
                            autocomplete="new-password"
                            :placeholder="
                                settings.has_password
                                    ? t('mail_settings.password_kept')
                                    : ''
                            "
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="m-from">{{
                            t('fields.from_address')
                        }}</Label>
                        <Input
                            id="m-from"
                            v-model="form.from_address"
                            type="email"
                            required
                        />
                        <InputError :message="form.errors.from_address" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="m-from-name">{{
                            t('fields.from_name')
                        }}</Label>
                        <Input
                            id="m-from-name"
                            v-model="form.from_name"
                            required
                        />
                        <InputError :message="form.errors.from_name" />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" /> {{ t('common.save') }}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="testing || form.isDirty"
                    @click="sendTest"
                >
                    <Spinner v-if="testing" /><Send v-else />
                    {{ t('mail_settings.send_test') }}
                </Button>
            </div>
            <p v-if="form.isDirty" class="-mt-3 text-xs text-muted-foreground">
                {{ t('mail_settings.save_first') }}
            </p>
        </form>
    </div>
</template>
