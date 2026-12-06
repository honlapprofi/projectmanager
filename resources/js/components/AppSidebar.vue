<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    DatabaseBackup,
    FolderKanban,
    LayoutGrid,
    ListChecks,
    ListTodo,
    Mail,
    Search,
    Shapes,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { t } from '@/composables/useI18n';
import { dashboard, search } from '@/routes';
import { index as activityIndex } from '@/routes/admin/activity';
import { index as backupsIndex } from '@/routes/admin/backups';
import { edit as mailSettings } from '@/routes/admin/settings/mail';
import { index as statusesIndex } from '@/routes/admin/task-statuses';
import { index as usersIndex } from '@/routes/admin/users';
import { index as projectsIndex } from '@/routes/projects';
import { mine as myTasks } from '@/routes/tasks';
import { index as workspacesIndex } from '@/routes/workspaces';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => Boolean(page.props.auth.can?.admin));

const mainNavItems = computed<NavItem[]>(() => [
    { title: t('nav.dashboard'), href: dashboard(), icon: LayoutGrid },
    { title: t('nav.my_tasks'), href: myTasks(), icon: ListTodo },
    { title: t('nav.projects'), href: projectsIndex(), icon: FolderKanban },
    { title: t('nav.workspaces'), href: workspacesIndex(), icon: Shapes },
    { title: t('nav.search'), href: search(), icon: Search },
]);

const adminNavItems = computed<NavItem[]>(() => [
    { title: t('nav.users'), href: usersIndex(), icon: Users },
    { title: t('nav.task_statuses'), href: statusesIndex(), icon: ListChecks },
    { title: t('nav.mail_settings'), href: mailSettings(), icon: Mail },
    { title: t('nav.backups'), href: backupsIndex(), icon: DatabaseBackup },
    { title: t('nav.activity'), href: activityIndex(), icon: Activity },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" :label="t('nav.group_main')" />
            <NavMain
                v-if="isAdmin"
                :items="adminNavItems"
                :label="t('nav.group_admin')"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
