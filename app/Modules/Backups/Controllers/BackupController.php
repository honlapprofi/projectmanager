<?php

declare(strict_types=1);

namespace App\Modules\Backups\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Backups\Models\RemoteBackupFile;
use App\Modules\Backups\Services\DatabaseBackupService;
use App\Modules\Backups\Services\DriveSettings;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class BackupController extends Controller
{
    public function __construct(
        private readonly DatabaseBackupService $backups,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(DriveSettings $drive): Response
    {
        return Inertia::render('admin/Backups', [
            'backups' => $this->backups->list(),
            'keep' => config()->integer('projectmanager.backup.keep'),
            'scheduleTime' => config()->string('projectmanager.backup.schedule_time'),
            'drive' => [
                ...$drive->forPage(),
                'redirect_uri' => route('admin.backups.drive.callback'),
                'files_count' => RemoteBackupFile::query()->count(),
                'files_size' => Cast::int(RemoteBackupFile::query()->sum('size')),
            ],
        ]);
    }

    public function store(): RedirectResponse
    {
        try {
            $name = $this->backups->create();
        } catch (Throwable $exception) {
            report($exception);
            $this->toast(__('backups.failed', ['error' => mb_substr($exception->getMessage(), 0, 300)]), 'error');

            return back();
        }

        $this->activity->log('backup.created', properties: ['name' => $name, 'trigger' => 'manual']);
        $this->toast(__('backups.created'));

        return back();
    }

    public function download(string $backup): BinaryFileResponse
    {
        $path = $this->backups->path($backup);

        $this->activity->log('backup.downloaded', properties: ['name' => $backup]);

        return response()->download($path, $backup, [
            'Content-Type' => 'application/gzip',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function destroy(string $backup): RedirectResponse
    {
        $this->backups->delete($backup);

        $this->activity->log('backup.deleted', properties: ['name' => $backup]);
        $this->toast(__('backups.deleted'));

        return back();
    }
}
