<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Resources\TaskResource;
use App\Modules\Tasks\Resources\TaskStatusResource;
use App\Modules\Tasks\Services\MyTasks;
use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

final class MyTasksController extends Controller
{
    public function __invoke(Request $request, MyTasks $myTasks): Response
    {
        /** @var User $user */
        $user = $request->user();

        $groups = (new Collection($myTasks->grouped($user)))
            ->map(static fn ($tasks): array => TaskResource::collection($tasks)->resolve($request))
            ->all();

        return Inertia::render('tasks/MyTasks', [
            'groups' => $groups,
            'statuses' => TaskStatusResource::collection(TaskStatus::query()->ordered()->get())->resolve(),
            'scope' => $user->isClient() ? 'projects' : 'assigned',
        ]);
    }
}
