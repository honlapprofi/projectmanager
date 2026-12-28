<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Services\TaskDependencies;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TaskDependencyController extends Controller
{
    public function __construct(private readonly TaskDependencies $dependencies) {}

    public function store(Request $request, Task $task, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate(['depends_on_id' => ['required', 'integer']]);
        $this->dependencies->add($task, Cast::int($validated['depends_on_id']), $user);

        return back();
    }

    public function destroy(Task $task, int $predecessor): RedirectResponse
    {
        $this->authorize('update', $task);

        $this->dependencies->remove($task, $predecessor);

        return back();
    }
}
