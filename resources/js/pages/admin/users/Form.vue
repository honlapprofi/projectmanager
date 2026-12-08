<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Ban, KeyRound, MailPlus, Trash2, UserCheck } from '@lucide/vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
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
    destroy as destroyUser,
    index as usersIndex,
    invitation as sendInvitation,
    resetTwoFactor,
    store as storeUser,
    suspend as suspendUser,
    unsuspend as unsuspendUser,
    update as updateUser,
} from '@/routes/admin/users';
import type { AdminUser, Option } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.users'), href: usersIndex() }],
    },
});

const props = defineProps<{
    user: AdminUser | null;
    roles: Option[];
    canChangeRoleOrStatus?: boolean;
}>();

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    role: props.user?.role ?? 'staff',
    is_active: props.user?.is_active ?? true,
    password: '',
    password_confirmation: '',
    send_invitation: true,
});

function submit(): void {
    if (props.user) {
        form.submit(updateUser(props.user.id));
    } else {
        form.submit(storeUser());
    }
}
</script>

<template>
    <Head :title="user ? t('users.edit') : t('users.create')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="user ? t('users.edit') : t('users.create')"
            :description="user ? user.email : t('users.create_description')"
        />

        <form class="grid max-w-2xl gap-6" @submit.prevent="submit">
            <div class="grid gap-4 rounded-xl border bg-card p-4 sm:p-6">
                <div class="grid gap-2">
                    <Label for="u-name">{{ t('fields.name') }}</Label>
                    <Input
                        id="u-name"
                        v-model="form.name"
                        required
                        maxlength="120"
                        autocomplete="off"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="u-email">{{ t('fields.email') }}</Label>
                    <Input
                        id="u-email"
                        v-model="form.email"
                        type="email"
                        required
                        maxlength="191"
                        autocomplete="off"
                    />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="u-role">{{ t('fields.role') }}</Label>
                        <NativeSelect
                            id="u-role"
                            v-model="form.role"
                            :disabled="user !== null && !canChangeRoleOrStatus"
                        >
                            <option
                                v-for="r in roles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.role" />
                    </div>
                    <div v-if="user" class="grid content-end gap-2">
                        <label
                            class="inline-flex h-9 items-center gap-2 text-sm"
                        >
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="size-4 accent-primary"
                                :disabled="!canChangeRoleOrStatus"
                            />
                            {{ t('users.active') }}
                        </label>
                    </div>
                </div>
                <p
                    v-if="user && !canChangeRoleOrStatus"
                    class="text-xs text-muted-foreground"
                >
                    {{
                        user.is_owner
                            ? t('users.owner_hint')
                            : t('users.self_hint')
                    }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ t(`users.role_hint.${form.role}`) }}
                </p>
            </div>

            <div class="grid gap-4 rounded-xl border bg-card p-4 sm:p-6">
                <div>
                    <h2 class="font-semibold">{{ t('fields.password') }}</h2>
                    <p class="text-sm text-muted-foreground">
                        {{
                            user
                                ? t('users.password_hint_edit')
                                : t('users.password_hint_create')
                        }}
                    </p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="u-password">{{
                            t('fields.new_password')
                        }}</Label>
                        <PasswordInput
                            id="u-password"
                            v-model="form.password"
                            autocomplete="new-password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="u-password2">{{
                            t('fields.password_confirmation')
                        }}</Label>
                        <PasswordInput
                            id="u-password2"
                            v-model="form.password_confirmation"
                            autocomplete="new-password"
                        />
                    </div>
                </div>
                <label
                    v-if="!user"
                    class="inline-flex items-center gap-2 text-sm"
                >
                    <input
                        v-model="form.send_invitation"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    {{ t('users.send_invitation') }}
                </label>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    {{ user ? t('common.save') : t('users.create') }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="usersIndex()">{{ t('common.cancel') }}</Link>
                </Button>
            </div>
        </form>

        <section
            v-if="user"
            class="grid max-w-2xl gap-3 rounded-xl border bg-card p-4 sm:p-6"
        >
            <h2 class="font-semibold">{{ t('users.actions_title') }}</h2>
            <div class="flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    @click="
                        router.post(
                            sendInvitation(user.id).url,
                            {},
                            { preserveScroll: true },
                        )
                    "
                >
                    <MailPlus /> {{ t('users.resend_invitation') }}
                </Button>
                <ConfirmAction
                    v-if="canChangeRoleOrStatus && user.two_factor_enabled"
                    :action="resetTwoFactor(user.id)"
                    :title="t('users.reset_two_factor')"
                    :description="t('users.reset_two_factor_description')"
                    :confirm-label="t('users.reset_two_factor')"
                >
                    <Button variant="outline"
                        ><KeyRound /> {{ t('users.reset_two_factor') }}</Button
                    >
                </ConfirmAction>
                <ConfirmAction
                    v-if="user.can_suspend && user.is_active"
                    :action="suspendUser(user.id)"
                    :title="t('users.suspend_title')"
                    :description="t('users.suspend_description')"
                    :confirm-label="t('users.suspend')"
                >
                    <Button variant="outline"
                        ><Ban /> {{ t('users.suspend') }}</Button
                    >
                </ConfirmAction>
                <ConfirmAction
                    v-if="user.can_suspend && !user.is_active"
                    :action="unsuspendUser(user.id)"
                    :title="t('users.unsuspend_title')"
                    :description="t('users.unsuspend_description')"
                    :confirm-label="t('users.unsuspend')"
                    :destructive="false"
                >
                    <Button variant="outline"
                        ><UserCheck /> {{ t('users.unsuspend') }}</Button
                    >
                </ConfirmAction>
                <ConfirmAction
                    v-if="canChangeRoleOrStatus"
                    :action="destroyUser(user.id)"
                    :title="t('users.delete_title')"
                    :description="
                        (user.open_tasks_count ?? 0) > 0
                            ? t('users.delete_description_tasks', {
                                  count: String(user.open_tasks_count),
                              })
                            : t('users.delete_description')
                    "
                    :confirm-label="t('common.delete')"
                >
                    <Button variant="outline" class="text-destructive"
                        ><Trash2 /> {{ t('users.delete_title') }}</Button
                    >
                </ConfirmAction>
            </div>
        </section>
    </div>
</template>
