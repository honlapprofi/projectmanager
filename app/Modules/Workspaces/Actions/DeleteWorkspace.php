<?php

declare(strict_types=1);

namespace App\Modules\Workspaces\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Validation\ValidationException;

/**
 * Munkaterület törlése. Csak üres munkaterület törölhető, így projekt nem
 * kerülhet „gazdátlan” állapotba.
 */
final readonly class DeleteWorkspace
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Workspace $workspace): void
    {
        if ($workspace->projects()->exists()) {
            throw ValidationException::withMessages([
                'workspace' => __('workspaces.not_empty'),
            ]);
        }

        $workspace->delete();

        $this->activity->log('workspace.deleted', $workspace, ['name' => $workspace->name]);
    }
}
