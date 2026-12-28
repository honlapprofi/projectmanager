<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CloudUpload, ExternalLink, Unplug } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatBytes, formatDateTime } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    connect as connectDrive,
    destroy as disconnectDrive,
    sync as syncDrive,
    update as updateDrive,
} from '@/routes/admin/backups/drive';
import type { DriveBackup } from '@/types';

/**
 * Google Drive masolat: allapot, csatlakoztatas, kezi feltoltes.
 */
const props = defineProps<{ drive: DriveBackup }>();

const syncing = ref(false);
const form = useForm({
    client_id: props.drive.client_id,
    client_secret: '',
});

function save(): void {
    form.submit(updateDrive(), {
        preserveScroll: true,
        onSuccess: () => form.reset('client_secret'),
    });
}

function sync(): void {
    router.post(
        syncDrive().url,
        {},
        {
            preserveScroll: true,
            onStart: () => (syncing.value = true),
            onFinish: () => (syncing.value = false),
        },
    );
}
</script>

<template>
    <section class="grid max-w-3xl gap-4 rounded-xl border bg-card p-4 sm:p-6">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="flex flex-wrap items-center gap-2 font-semibold">
                    {{ t('backups.drive.title') }}
                    <span
                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="
                            drive.connected
                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{
                            drive.connected
                                ? t('backups.drive.connected')
                                : t('backups.drive.not_connected')
                        }}
                    </span>
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ t('backups.drive.description') }}
                </p>
            </div>
            <div v-if="drive.connected" class="flex gap-2">
                <Button size="sm" :disabled="syncing" @click="sync">
                    <Spinner v-if="syncing" /><CloudUpload v-else />
                    {{ t('backups.drive.sync') }}
                </Button>
                <ConfirmAction
                    :action="disconnectDrive()"
                    :title="t('backups.drive.disconnect_title')"
                    :description="t('backups.drive.disconnect_description')"
                    :confirm-label="t('backups.drive.disconnect')"
                >
                    <Button size="sm" variant="outline">
                        <Unplug /> {{ t('backups.drive.disconnect') }}
                    </Button>
                </ConfirmAction>
            </div>
        </header>

        <p
            v-if="drive.last_error"
            role="alert"
            class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm break-words text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
        >
            {{ t('backups.drive.error', { error: drive.last_error }) }}
        </p>

        <dl v-if="drive.connected" class="grid gap-3 text-sm sm:grid-cols-3">
            <div class="min-w-0">
                <dt class="text-muted-foreground">
                    {{ t('backups.drive.account') }}
                </dt>
                <dd class="truncate font-medium">{{ drive.account }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">
                    {{ t('backups.drive.last_success') }}
                </dt>
                <dd class="font-medium">
                    {{
                        formatDateTime(drive.last_success_at) ||
                        t('backups.drive.never')
                    }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">
                    {{ t('backups.drive.stored') }}
                </dt>
                <dd class="font-medium">
                    {{
                        t('backups.drive.stored_value', {
                            count: drive.files_count,
                            size: formatBytes(drive.files_size),
                        })
                    }}
                </dd>
            </div>
        </dl>
        <p
            v-if="drive.connected && drive.remaining > 0"
            class="text-sm text-muted-foreground"
        >
            {{ t('backups.drive.remaining', { count: drive.remaining }) }}
        </p>

        <details :open="!drive.connected" class="text-sm">
            <summary class="cursor-pointer font-medium">
                {{ t('backups.drive.setup_title') }}
            </summary>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-muted-foreground">
                <li>
                    {{ t('backups.drive.step_project') }}
                    <a
                        href="https://console.cloud.google.com/apis/library/drive.googleapis.com"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 text-primary hover:underline"
                        >{{ t('backups.drive.open_console') }}
                        <ExternalLink class="size-3.5" aria-hidden="true"
                    /></a>
                </li>
                <li>{{ t('backups.drive.step_consent') }}</li>
                <li>
                    {{ t('backups.drive.step_client') }}
                    <code
                        class="mt-1 block rounded bg-muted px-2 py-1 font-mono text-xs break-all text-foreground select-all"
                        >{{ drive.redirect_uri }}</code
                    >
                </li>
                <li>{{ t('backups.drive.step_save') }}</li>
            </ol>

            <form class="mt-4 grid gap-4" @submit.prevent="save">
                <div class="grid gap-2">
                    <Label for="drive-id">{{
                        t('backups.drive.client_id')
                    }}</Label>
                    <Input
                        id="drive-id"
                        v-model="form.client_id"
                        required
                        maxlength="255"
                        autocomplete="off"
                    />
                    <InputError :message="form.errors.client_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="drive-secret">{{
                        t('backups.drive.client_secret')
                    }}</Label>
                    <PasswordInput
                        id="drive-secret"
                        v-model="form.client_secret"
                        autocomplete="new-password"
                        :placeholder="
                            drive.has_secret
                                ? t('backups.drive.secret_kept')
                                : ''
                        "
                    />
                    <InputError :message="form.errors.client_secret" />
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button
                        type="submit"
                        variant="outline"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        {{ t('common.save') }}
                    </Button>
                    <Button v-if="drive.configured && !form.isDirty" as-child>
                        <a :href="connectDrive().url">{{
                            drive.connected
                                ? t('backups.drive.reconnect')
                                : t('backups.drive.connect')
                        }}</a>
                    </Button>
                </div>
            </form>
        </details>
    </section>
</template>
