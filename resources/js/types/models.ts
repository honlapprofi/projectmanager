export type RoleSlug = 'admin' | 'staff' | 'client';
export type Priority = 'low' | 'normal' | 'high' | 'urgent';
export type Recurrence = 'daily' | 'weekly' | 'monthly' | 'yearly';

export type Option<T = string> = { value: T; label: string };

export type UserSummary = {
    id: number;
    name: string;
    initials: string;
    email?: string;
    role: RoleSlug;
};

export type AdminUser = UserSummary & {
    email: string;
    role_label: string;
    is_active: boolean;
    is_owner: boolean;
    can_update: boolean;
    two_factor_enabled: boolean;
    last_login_at: string | null;
    created_at: string | null;
    projects_count?: number;
    open_tasks_count?: number;
    can_suspend: boolean;
    can_view_as: boolean;
};

export type Workspace = {
    id: number;
    name: string;
    description: string | null;
    color: string;
    projects_count?: number;
    created_at: string | null;
};

export type Project = {
    id: number;
    workspace_id: number;
    workspace?: Workspace;
    name: string;
    description: string | null;
    color: string;
    /** Projektenkénti egyedi státusznevek, státusz azonosító szerint. */
    status_names?: Record<number, string>;
    hidden_status_ids?: number[];
    start_date: string | null;
    due_date: string | null;
    is_archived: boolean;
    archived_at: string | null;
    owner?: UserSummary | null;
    members?: UserSummary[];
    members_count?: number;
    tasks_count?: number;
    open_tasks_count?: number;
    created_at: string | null;
    updated_at: string | null;
    can?: { update: boolean; delete: boolean; create_task: boolean };
};

export type TaskStatus = {
    id: number;
    name: string;
    color: string;
    position: number;
    is_default: boolean;
    is_completed: boolean;
    /** A globális név, ha a projekt egyedi nevet ad a státusznak. */
    global_name?: string;
    tasks_count?: number;
};

export type TaskLabel = { id: number; name: string; color: string };

export type Task = {
    id: number;
    project_id: number;
    project?: Project;
    parent_id: number | null;
    title: string;
    description: string | null;
    status?: TaskStatus;
    status_id: number;
    priority: Priority;
    priority_label: string;
    recurrence: Recurrence | null;
    is_client_report: boolean;
    /** Ennyi nyitott feladatra var meg. */
    waiting_for_count?: number;
    start_date: string | null;
    due_date: string | null;
    is_completed: boolean;
    is_overdue: boolean;
    completed_at: string | null;
    approval_state: ApprovalState | null;
    approval_label: string | null;
    position: number;
    assignees?: UserSummary[];
    /** Csak a csapat kapja meg, ugyfel nem. */
    labels?: TaskLabel[];
    creator?: UserSummary | null;
    editor?: UserSummary | null;
    subtasks_count?: number;
    created_at: string | null;
    updated_at: string | null;
    can?: { update: boolean; delete: boolean };
};

export type TaskComment = {
    id: number;
    body: string;
    is_internal: boolean;
    mentions: number[];
    author: UserSummary | null;
    created_at: string | null;
    can: { delete: boolean };
};

export type TaskAttachment = {
    id: number;
    name: string;
    mime_type: string;
    size: number;
    is_internal: boolean;
    is_image: boolean;
    uploader: string | null;
    created_at: string | null;
    can: { delete: boolean };
};

export type AttachmentRules = {
    max_kb: number;
    max_files: number;
    extensions: string[];
};

export type TimeEntry = {
    id: number;
    user: string;
    user_id: number;
    started_at: string;
    ended_at: string | null;
    seconds: number;
    note: string | null;
    is_running: boolean;
    can: { delete: boolean };
};

export type TaskTime = {
    total_seconds: number;
    mine_seconds: number;
    entries: TimeEntry[];
    can_track: boolean;
};

export type RunningTimer = {
    id: number;
    task_id: number;
    task_title: string;
    started_at: string;
};

export type TemplateOption = {
    id: number;
    name: string;
    title: string;
    description: string | null;
    priority: Priority;
    due_in_days: number | null;
    subtasks: string[];
};

export type TaskTemplate = TemplateOption & {
    priority_label: string;
    creator: string | null;
    updated_at: string | null;
    can: { update: boolean; delete: boolean };
};

export type ApprovalState = 'requested' | 'approved' | 'changes_requested';

export type TaskApproval = {
    requested_at: string | null;
    decided_at: string | null;
    can_request: boolean;
    can_decide: boolean;
};

export type ProjectTemplateTask = {
    id?: number;
    title: string;
    description: string | null;
    status_id: number | null;
    priority: Priority;
    recurrence: Recurrence | null;
    start_offset_days: number | null;
    due_offset_days: number | null;
    subtasks: string[];
};

export type ProjectTemplateOption = {
    id: number;
    name: string;
    description: string | null;
    color: string;
    status_names: Record<number, string>;
    hidden_status_ids: number[];
    tasks_count: number;
};

export type ProjectTemplate = {
    id: number;
    name: string;
    description: string | null;
    color: string;
    status_names: Record<number, string>;
    hidden_status_ids: number[];
    tasks_count?: number;
    tasks?: ProjectTemplateTask[];
    creator: string | null;
    updated_at: string | null;
    can: { update: boolean; delete: boolean };
};

export type CodeSnippet = {
    id: number;
    title: string;
    language: string;
    language_label: string;
    folder: string | null;
    description: string | null;
    code: string;
    is_pinned: boolean;
    updated_at: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/** Laravel ResourceCollection lapozott válasza. */
export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
        links: PaginationLink[];
    };
};

/** Sima Laravel paginator (nem resource). */
export type SimplePaginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
};

export type HoneypotData = {
    enabled: boolean;
    field: string;
    timeField: string;
    token: string;
};

export type DriveBackup = {
    client_id: string;
    has_secret: boolean;
    configured: boolean;
    connected: boolean;
    account: string | null;
    last_success_at: string | null;
    last_error: string | null;
    remaining: number;
    redirect_uri: string;
    files_count: number;
    files_size: number;
};

export type NotificationCategory =
    | 'mention'
    | 'comment'
    | 'approval'
    | 'status'
    | 'task'
    | 'deadline'
    | 'retainer';

export type AppNotification = {
    id: string;
    category: NotificationCategory;
    title: string;
    text: string;
    context: string | null;
    url: string | null;
    is_read: boolean;
    created_at: string | null;
};

export type RetainerStatus = {
    name: string;
    used_seconds: number;
    monthly_minutes: number;
    percent: number;
    warning_percent: number;
};

export type Retainer = RetainerStatus & {
    id: number;
    is_active: boolean;
    note: string | null;
    months: { month: string; seconds: number; percent: number }[];
    projects: { id: number; name: string }[];
};

export type DependencyTask = {
    id: number;
    title: string;
    is_completed: boolean;
    due_date: string | null;
};

export type TaskDependencies = {
    predecessors: DependencyTask[];
    successors: DependencyTask[];
    candidates: { id: number; title: string }[];
    can_manage: boolean;
};

export type TimelineItem = {
    id: number;
    title: string;
    color: string;
    is_completed: boolean;
    start: string;
    end: string;
    planned_start: string | null;
    planned_end: string | null;
    delay_days: number;
    pushed_by: number | null;
    depends_on: number[];
};

export type Timeline = {
    today: string;
    items: TimelineItem[];
    unscheduled: { id: number; title: string }[];
    delays: {
        id: number;
        title: string;
        days: number;
        affected: { id: number; title: string; days: number }[];
    }[];
};

/** A kozos naptar egy bejegyzese; a datumok mindket vege beleszamit. */
export type CalendarEvent = {
    key: string;
    type: 'project' | 'task';
    id: number;
    title: string;
    project: { id: number; name: string; color: string };
    start: string;
    end: string;
    is_completed: boolean;
    is_overdue: boolean;
};

/** A havi racs egy eleme, a hasznalo oldal adja a szinet es a feliratat. */
export type CalendarItem = Omit<CalendarEvent, 'project'> & {
    color: string;
    caption: string;
};
