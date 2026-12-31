<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Ban,
    Eye,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    ShieldOff,
    UserCheck,
} from '@lucide/vue';
import { reactive, watch } from 'vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatRelative } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import {
    create as createUser,
    edit as editUser,
    index as usersIndex,
    suspend as suspendUser,
    unsuspend as unsuspendUser,
    viewAs as viewAsUser,
} from '@/routes/admin/users';
import type { AdminUser, Option, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.users'), href: usersIndex() }],
    },
});

const props = defineProps<{
    users: Paginated<AdminUser>;
    filters: { search: string; role: string | null };
    roles: Option[];
}>();

const filters = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;

watch(filters, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            usersIndex({
                query: {
                    search: filters.search || undefined,
                    role: filters.role || undefined,
                },
            }).url,
            {},
            { preserveState: true, replace: true },
        );
    }, 300);
});
</script>

<template>
    <Head :title="t('nav.users')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('users.title')"
            :description="t('users.description')"
        >
            <template #actions>
                <Button as-child>
                    <Link :href="createUser()"
                        ><Plus /> {{ t('users.create') }}</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-3 sm:grid-cols-[1fr_14rem]">
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    v-model="filters.search"
                    type="search"
                    class="pl-8"
                    :placeholder="t('users.search_placeholder')"
                    :aria-label="t('users.search_placeholder')"
                />
            </div>
            <NativeSelect v-model="filters.role" :aria-label="t('fields.role')">
                <option :value="null">{{ t('users.all_roles') }}</option>
                <option v-for="r in roles" :key="r.value" :value="r.value">
                    {{ r.label }}
                </option>
            </NativeSelect>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full min-w-[40rem] text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">
                            {{ t('fields.name') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('fields.role') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('users.two_factor') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('users.last_login') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            <span class="sr-only">{{
                                t('common.actions')
                            }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        :class="user.is_active ? '' : 'opacity-60'"
                    >
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                    >{{ user.initials }}</span
                                >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ user.name }}
                                        <span
                                            v-if="user.is_owner"
                                            class="ml-1 rounded bg-primary/10 px-1.5 py-0.5 text-xs font-medium text-primary"
                                            >{{ t('users.owner') }}</span
                                        >
                                        <span
                                            v-if="!user.is_active"
                                            class="ml-1 rounded bg-muted px-1.5 py-0.5 text-xs font-normal"
                                            >{{ t('users.inactive') }}</span
                                        >
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        {{ user.email }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-2.5">{{ user.role_label }}</td>
                        <td class="px-4 py-2.5">
                            <span
                                v-if="user.two_factor_enabled"
                                class="inline-flex items-center gap-1 text-green-700 dark:text-green-400"
                            >
                                <ShieldCheck class="size-4" />
                                {{ t('users.two_factor_on') }}
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 text-muted-foreground"
                            >
                                <ShieldOff class="size-4" />
                                {{ t('users.two_factor_off') }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-muted-foreground">
                            {{
                                user.last_login_at
                                    ? formatRelative(user.last_login_at)
                                    : t('users.never')
                            }}
                        </td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            <Button
                                v-if="user.can_view_as"
                                variant="ghost"
                                size="icon-sm"
                                :aria-label="t('view_as.start')"
                                :title="t('view_as.start')"
                                @click="router.post(viewAsUser(user.id).url)"
                                ><Eye
                            /></Button>
                            <template v-if="user.can_suspend">
                                <ConfirmAction
                                    v-if="user.is_active"
                                    :action="suspendUser(user.id)"
                                    :title="t('users.suspend_title')"
                                    :description="
                                        t('users.suspend_description')
                                    "
                                    :confirm-label="t('users.suspend')"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="t('users.suspend')"
                                        :title="t('users.suspend')"
                                        ><Ban
                                    /></Button>
                                </ConfirmAction>
                                <ConfirmAction
                                    v-else
                                    :action="unsuspendUser(user.id)"
                                    :title="t('users.unsuspend_title')"
                                    :description="
                                        t('users.unsuspend_description')
                                    "
                                    :confirm-label="t('users.unsuspend')"
                                    :destructive="false"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="t('users.unsuspend')"
                                        :title="t('users.unsuspend')"
                                        ><UserCheck
                                    /></Button>
                                </ConfirmAction>
                            </template>
                            <Button
                                v-if="user.can_update"
                                variant="ghost"
                                size="icon-sm"
                                as-child
                            >
                                <Link
                                    :href="editUser(user.id)"
                                    :aria-label="t('common.edit')"
                                    ><Pencil
                                /></Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination
            :links="users.meta.links"
            :from="users.meta.from"
            :to="users.meta.to"
            :total="users.meta.total"
        />
    </div>
</template>
