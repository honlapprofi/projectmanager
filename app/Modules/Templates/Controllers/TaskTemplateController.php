<?php

declare(strict_types=1);

namespace App\Modules\Templates\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Templates\Models\TaskTemplate;
use App\Modules\Templates\Requests\TaskTemplateRequest;
use App\Modules\Templates\Resources\TaskTemplateResource;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class TaskTemplateController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', TaskTemplate::class);

        return Inertia::render('templates/Index', [
            'templates' => TaskTemplateResource::collection(
                TaskTemplate::query()->with('creator')->orderBy('name')->get(),
            )->resolve(),
            'priorities' => TaskPriority::options(),
        ]);
    }

    public function store(TaskTemplateRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $template = TaskTemplate::query()->create($request->validated());
        $logger->log('template.created', $template, ['name' => $template->name]);

        $this->toast(__('templates.saved'));

        return back();
    }

    public function update(TaskTemplateRequest $request, TaskTemplate $template, ActivityLogger $logger): RedirectResponse
    {
        $template->update($request->validated());
        $logger->log('template.updated', $template, ['name' => $template->name]);

        $this->toast(__('templates.saved'));

        return back();
    }

    public function destroy(TaskTemplate $template, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $template);

        $template->delete();
        $logger->log('template.deleted', null, ['name' => $template->name]);

        $this->toast(__('templates.deleted'));

        return back();
    }
}
