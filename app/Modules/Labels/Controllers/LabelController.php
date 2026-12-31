<?php

declare(strict_types=1);

namespace App\Modules\Labels\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Labels\Models\Label;
use App\Modules\Labels\Requests\LabelRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Feladatcimkek kezelese (admin). A cimkek minden projektben hasznalhatok.
 */
final class LabelController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(): Response
    {
        return Inertia::render('admin/Labels', [
            'labels' => Label::query()->withCount('tasks')->orderBy('name')->get()
                ->map(static fn (Label $label): array => [...$label->summary(), 'tasks_count' => $label->tasks_count ?? 0])
                ->all(),
        ]);
    }

    public function store(LabelRequest $request): RedirectResponse
    {
        $label = Label::query()->create([...$request->labelAttributes(), 'created_by' => $request->user()?->id]);
        $this->activity->log('label.created', properties: ['name' => $label->name]);
        $this->toast(__('labels.saved'));

        return back();
    }

    public function update(LabelRequest $request, Label $label): RedirectResponse
    {
        $label->update($request->labelAttributes());
        $this->activity->log('label.updated', properties: ['name' => $label->name]);
        $this->toast(__('labels.saved'));

        return back();
    }

    public function destroy(Label $label): RedirectResponse
    {
        $label->delete();
        $this->activity->log('label.deleted', properties: ['name' => $label->name]);
        $this->toast(__('labels.deleted'));

        return back();
    }
}
