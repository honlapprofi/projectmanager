<?php

declare(strict_types=1);

use App\Modules\Activity\Controllers\ActivityLogController;
use App\Modules\Attachments\Controllers\AttachmentController;
use App\Modules\Auth\Controllers\AccountSetupController;
use App\Modules\Backups\Controllers\BackupController;
use App\Modules\Backups\Controllers\DriveBackupController;
use App\Modules\BugReports\Controllers\BugReportController;
use App\Modules\Calendar\Controllers\CalendarController;
use App\Modules\Comments\Controllers\CommentController;
use App\Modules\Dashboard\Controllers\DashboardController;
use App\Modules\Labels\Controllers\LabelController;
use App\Modules\Notifications\Controllers\NotificationController;
use App\Modules\Projects\Controllers\ProjectColumnController;
use App\Modules\Projects\Controllers\ProjectController;
use App\Modules\Retainers\Controllers\RetainerController;
use App\Modules\Search\Controllers\QuickController;
use App\Modules\Search\Controllers\SearchController;
use App\Modules\Settings\Controllers\MailSettingsController;
use App\Modules\Snippets\Controllers\CodeSnippetController;
use App\Modules\Tasks\Controllers\BulkTaskController;
use App\Modules\Tasks\Controllers\MyTasksController;
use App\Modules\Tasks\Controllers\TaskApprovalController;
use App\Modules\Tasks\Controllers\TaskController;
use App\Modules\Tasks\Controllers\TaskDependencyController;
use App\Modules\Tasks\Controllers\TaskStatusController;
use App\Modules\Templates\Controllers\ProjectTemplateController;
use App\Modules\Templates\Controllers\TaskTemplateController;
use App\Modules\TimeTracking\Controllers\TimeEntryController;
use App\Modules\Trash\Controllers\TrashController;
use App\Modules\Users\Controllers\UserController;
use App\Modules\Users\Controllers\ViewAsController;
use App\Modules\Workload\Controllers\WorkloadController;
use App\Modules\Workspaces\Controllers\WorkspaceController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

/*
| Meghívó link: az admin által létrehozott fiók első jelszavának beállítása.
*/
Route::middleware(['guest', 'honeypot'])->group(function (): void {
    Route::get('account/setup/{token}', [AccountSetupController::class, 'show'])->name('account-setup.show');
    Route::post('account/setup', [AccountSetupController::class, 'store'])
        ->middleware('throttle:sensitive')
        ->name('account-setup.store');
});

Route::middleware(['auth', 'active', 'two-factor.required'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::get('search', SearchController::class)->name('search');
    Route::get('workload', WorkloadController::class)->name('workload');

    // Munkaterületek
    Route::resource('workspaces', WorkspaceController::class)->only(['index', 'store', 'update', 'destroy']);

    // Projektek
    Route::resource('projects', ProjectController::class);
    Route::post('projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::post('projects/{project}/restore', [ProjectController::class, 'restore'])->name('projects.restore');
    Route::delete('projects/{project}/columns/{taskStatus}', [ProjectColumnController::class, 'destroy'])->name('projects.columns.destroy');

    // Feladatok
    Route::post('projects/{project}/tasks', [TaskController::class, 'store'])->name('projects.tasks.store');
    Route::patch('projects/{project}/tasks/bulk', BulkTaskController::class)->name('projects.tasks.bulk');
    Route::get('my-tasks', MyTasksController::class)->name('tasks.mine');

    // Gyors műveletek (N: új feladat, Ctrl+K: parancspaletta) JSON végpontjai
    Route::prefix('quick')->name('quick.')->group(function (): void {
        Route::get('projects', [QuickController::class, 'projects'])->name('projects');
        Route::get('projects/{project}/task-options', [QuickController::class, 'taskOptions'])->name('task-options');
        Route::get('search', [QuickController::class, 'search'])->name('search');
    });
    Route::get('tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::patch('tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Ügyfél jóváhagyás
    Route::post('tasks/{task}/approval', [TaskApprovalController::class, 'store'])->name('tasks.approval.store');
    Route::delete('tasks/{task}/approval', [TaskApprovalController::class, 'destroy'])->name('tasks.approval.destroy');
    Route::post('tasks/{task}/approval/decision', [TaskApprovalController::class, 'decide'])
        ->middleware('throttle:comments')->name('tasks.approval.decide');

    // Ugyfel hibabejelentes
    Route::get('bug-report', [BugReportController::class, 'create'])->name('bug-reports.create');
    Route::post('bug-report', [BugReportController::class, 'store'])->middleware('throttle:uploads')->name('bug-reports.store');

    // Feladatfuggosegek
    Route::post('tasks/{task}/dependencies', [TaskDependencyController::class, 'store'])->name('tasks.dependencies.store');
    Route::delete('tasks/{task}/dependencies/{predecessor}', [TaskDependencyController::class, 'destroy'])
        ->whereNumber('predecessor')->name('tasks.dependencies.destroy');

    // Ertesitesek
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');

    // Lomtar
    Route::get('trash', [TrashController::class, 'index'])->name('trash.index');
    Route::post('trash/{type}/{id}/restore', [TrashController::class, 'restore'])->whereNumber('id')->name('trash.restore');
    Route::delete('trash/{type}/{id}', [TrashController::class, 'destroy'])->whereNumber('id')->name('trash.destroy');

    // Hozzászólások
    Route::post('tasks/{task}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:comments')->name('tasks.comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // Feladatsablonok
    Route::get('templates', [TaskTemplateController::class, 'index'])->name('templates.index');
    Route::post('templates', [TaskTemplateController::class, 'store'])->name('templates.store');
    Route::put('templates/{template}', [TaskTemplateController::class, 'update'])->name('templates.update');
    Route::delete('templates/{template}', [TaskTemplateController::class, 'destroy'])->name('templates.destroy');

    // Projekt sablonok
    Route::resource('project-templates', ProjectTemplateController::class)
        ->except('show')
        ->parameters(['project-templates' => 'projectTemplate']);
    Route::post('projects/{project}/save-as-template', [ProjectTemplateController::class, 'fromProject'])
        ->name('projects.save-as-template');

    // Saját kódjaim (személyes kódrészletek)
    Route::get('snippets', [CodeSnippetController::class, 'index'])->name('snippets.index');
    Route::post('snippets', [CodeSnippetController::class, 'store'])->name('snippets.store');
    Route::put('snippets/{snippet}', [CodeSnippetController::class, 'update'])->name('snippets.update');
    Route::patch('snippets/{snippet}/pin', [CodeSnippetController::class, 'pin'])->name('snippets.pin');
    Route::delete('snippets/{snippet}', [CodeSnippetController::class, 'destroy'])->name('snippets.destroy');

    // Időmérés
    Route::post('tasks/{task}/timer', [TimeEntryController::class, 'start'])->name('tasks.timer.start');
    Route::post('timer/stop', [TimeEntryController::class, 'stop'])->name('timer.stop');
    Route::post('tasks/{task}/time-entries', [TimeEntryController::class, 'store'])->name('tasks.time-entries.store');
    Route::delete('time-entries/{entry}', [TimeEntryController::class, 'destroy'])->name('time-entries.destroy');

    // Csatolmányok
    Route::post('tasks/{task}/attachments', [AttachmentController::class, 'store'])
        ->middleware('throttle:uploads')->name('tasks.attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Visszalepes a foadmin sajat nezetebe
    Route::post('view-as/stop', [ViewAsController::class, 'stop'])->name('view-as.stop');

    // Adminisztráció
    Route::prefix('admin')->name('admin.')->middleware('can:admin')->group(function (): void {
        Route::resource('users', UserController::class)->except('show');
        Route::post('users/{user}/invitation', [UserController::class, 'sendInvitation'])
            ->middleware('throttle:sensitive')
            ->name('users.invitation');
        Route::post('users/{user}/suspend', [UserController::class, 'suspend'])
            ->middleware('throttle:sensitive')
            ->name('users.suspend');
        Route::post('users/{user}/unsuspend', [UserController::class, 'unsuspend'])
            ->middleware('throttle:sensitive')
            ->name('users.unsuspend');
        // Megtekintes a felhasznalo szemevel (csak foadmin, lasd UserPolicy::viewAs)
        Route::post('users/{user}/view-as', [ViewAsController::class, 'start'])->name('users.view-as');
        Route::post('users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])
            ->middleware(RequirePassword::class)
            ->name('users.reset-two-factor');

        Route::put('task-statuses/approval-targets', [TaskStatusController::class, 'updateApprovalTargets'])
            ->name('task-statuses.approval-targets');
        Route::resource('task-statuses', TaskStatusController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['task-statuses' => 'taskStatus']);

        // Feladatcimkek
        Route::resource('labels', LabelController::class)->only(['index', 'store', 'update', 'destroy']);

        // Karbantartasi keretek
        Route::resource('retainers', RetainerController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('settings/mail', [MailSettingsController::class, 'edit'])->name('settings.mail.edit');
        Route::put('settings/mail', [MailSettingsController::class, 'update'])->name('settings.mail.update');
        Route::post('settings/mail/test', [MailSettingsController::class, 'test'])
            ->middleware('throttle:sensitive')
            ->name('settings.mail.test');

        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])
            ->middleware('throttle:sensitive')
            ->name('backups.store');
        // Kulso masolat (Google Drive); a {backup} utvonalak elott kell allnia.
        Route::prefix('backups/drive')->name('backups.drive.')->middleware('throttle:sensitive')->group(function (): void {
            Route::put('/', [DriveBackupController::class, 'update'])->name('update');
            Route::get('connect', [DriveBackupController::class, 'connect'])
                ->middleware(RequirePassword::class)->name('connect');
            Route::get('callback', [DriveBackupController::class, 'callback'])->name('callback');
            Route::post('sync', [DriveBackupController::class, 'sync'])->name('sync');
            Route::delete('/', [DriveBackupController::class, 'destroy'])->name('destroy');
        });
        Route::get('backups/{backup}/download', [BackupController::class, 'download'])
            ->middleware(RequirePassword::class)
            ->where('backup', '[A-Za-z0-9_.\-]+')
            ->name('backups.download');
        Route::delete('backups/{backup}', [BackupController::class, 'destroy'])
            ->where('backup', '[A-Za-z0-9_.\-]+')
            ->name('backups.destroy');

        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::delete('activity', [ActivityLogController::class, 'destroy'])
            ->middleware('throttle:sensitive')
            ->name('activity.destroy');
    });
});

require __DIR__.'/settings.php';
