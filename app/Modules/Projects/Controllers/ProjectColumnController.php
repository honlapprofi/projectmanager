<?php

declare(strict_types=1);

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Actions\HideProjectColumn;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Projektenkénti oszlopok: oszlop törlése (elrejtése) a projekt táblájáról.
 * Visszakapcsolni a projekt szerkesztésénél lehet.
 */
final class ProjectColumnController extends Controller
{
    public function destroy(Request $request, Project $project, TaskStatus $taskStatus, HideProjectColumn $hide): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'move_to_status_id' => ['nullable', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $moveTo = isset($validated['move_to_status_id']) ? Cast::int($validated['move_to_status_id']) : null;
        $moved = $hide->handle($user, $project, $taskStatus, $moveTo);

        $target = $moved > 0 && $moveTo !== null ? TaskStatus::query()->find($moveTo) : null;

        $this->toast($target !== null
            ? __('projects.columns.moved', ['count' => $moved, 'target' => $project->statusName($target)])
            : __('projects.columns.hidden'));

        return back();
    }
}
