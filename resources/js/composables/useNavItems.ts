import { usePage } from '@inertiajs/vue3';
import {
    Activity,
    Bug,
    ChartColumn,
    CalendarDays,
    DatabaseBackup,
    FolderKanban,
    Gauge,
    LayoutGrid,
    LayoutTemplate,
    ListChecks,
    CodeXml,
    ListTodo,
    Mail,
    Search,
    Settings,
    Shapes,
    Tags,
    Trash2,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { t } from '@/composables/useI18n';
import { calendar, dashboard, search, workload } from '@/routes';
import { index as activityIndex } from '@/routes/admin/activity';
import { index as backupsIndex } from '@/routes/admin/backups';
import { index as labelsIndex } from '@/routes/admin/labels';
import { index as retainersIndex } from '@/routes/admin/retainers';
import { edit as mailSettings } from '@/routes/admin/settings/mail';
import { index as statusesIndex } from '@/routes/admin/task-statuses';
import { index as usersIndex } from '@/routes/admin/users';
import { edit as profileEdit } from '@/routes/profile';
import { create as bugReport } from '@/routes/bug-reports';
import { index as projectsIndex } from '@/routes/projects';
import { mine as myTasks } from '@/routes/tasks';
import { index as snippetsIndex } from '@/routes/snippets';
import { index as projectTemplatesIndex } from '@/routes/project-templates';
import { index as trashIndex } from '@/routes/trash';
import { index as workspacesIndex } from '@/routes/workspaces';
import type { NavItem } from '@/types';

/**
 * Az oldalsáv és a parancspaletta közös menüpontjai.
 */
export function useNavItems() {
    const page = usePage();
    const isAdmin = computed(() => Boolean(page.props.auth.can?.admin));
    const isClient = computed(() => page.props.auth.user.role === 'client');

    const mainNavItems = computed<NavItem[]>(() => [
        { title: t('nav.dashboard'), href: dashboard(), icon: LayoutGrid },
        { title: t('nav.my_tasks'), href: myTasks(), icon: ListTodo },
        { title: t('nav.projects'), href: projectsIndex(), icon: FolderKanban },
        { title: t('nav.workspaces'), href: workspacesIndex(), icon: Shapes },
        ...(isClient.value
            ? [{ title: t('nav.bug_report'), href: bugReport(), icon: Bug }]
            : [
                  {
                      title: t('nav.templates'),
                      href: projectTemplatesIndex(),
                      icon: LayoutTemplate,
                  },
                  {
                      title: t('nav.snippets'),
                      href: snippetsIndex(),
                      icon: CodeXml,
                  },
              ]),
        { title: t('nav.calendar'), href: calendar(), icon: CalendarDays },
        ...(isClient.value
            ? []
            : [
                  {
                      title: t('nav.workload'),
                      href: workload(),
                      icon: ChartColumn,
                  },
              ]),
        { title: t('nav.search'), href: search(), icon: Search },
        ...(isClient.value
            ? []
            : [{ title: t('nav.trash'), href: trashIndex(), icon: Trash2 }]),
    ]);

    const adminNavItems = computed<NavItem[]>(() =>
        isAdmin.value
            ? [
                  { title: t('nav.users'), href: usersIndex(), icon: Users },
                  {
                      title: t('nav.task_statuses'),
                      href: statusesIndex(),
                      icon: ListChecks,
                  },
                  {
                      title: t('nav.labels'),
                      href: labelsIndex(),
                      icon: Tags,
                  },
                  {
                      title: t('nav.retainers'),
                      href: retainersIndex(),
                      icon: Gauge,
                  },
                  {
                      title: t('nav.mail_settings'),
                      href: mailSettings(),
                      icon: Mail,
                  },
                  {
                      title: t('nav.backups'),
                      href: backupsIndex(),
                      icon: DatabaseBackup,
                  },
                  {
                      title: t('nav.activity'),
                      href: activityIndex(),
                      icon: Activity,
                  },
              ]
            : [],
    );

    const settingsItem = computed<NavItem>(() => ({
        title: t('nav.settings'),
        href: profileEdit(),
        icon: Settings,
    }));

    return { isAdmin, mainNavItems, adminNavItems, settingsItem };
}
