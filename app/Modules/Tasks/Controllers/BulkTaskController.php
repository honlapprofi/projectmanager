<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\BulkUpdateTasks;
use App\Modules\Tasks\Requests\BulkTaskRequest;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

final class BulkTaskController extends Controller
{
    public function __invoke(BulkTaskRequest $request, Project $project, BulkUpdateTasks $bulk, #[CurrentUser] User $user): RedirectResponse
    {
        $count = $bulk->handle($user, $project, Cast::idList($request->validated('task_ids')), $request->changes());
        $this->toast($count > 0 ? __('tasks.bulk.done', ['count' => $count]) : __('tasks.bulk.unchanged'));

        return back();
    }
}
