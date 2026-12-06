<?php

declare(strict_types=1);

namespace App\Modules\Workspaces\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Workspaces\Models\Workspace;

/**
 * Munkaterület létrehozása vagy módosítása.
 */
final readonly class SaveWorkspace
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array{name: string, description?: string|null, color: string}  $data
     */
    public function handle(array $data, ?Workspace $workspace = null): Workspace
    {
        $isNew = $workspace === null;
        $workspace ??= new Workspace;
        $workspace->fill($data)->save();

        $this->activity->log($isNew ? 'workspace.created' : 'workspace.updated', $workspace, ['name' => $workspace->name]);

        return $workspace;
    }
}
