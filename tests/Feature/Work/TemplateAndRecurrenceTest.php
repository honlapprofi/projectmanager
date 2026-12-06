<?php

declare(strict_types=1);

use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Models\TaskTemplate;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function doneStatus(): TaskStatus
{
    return TaskStatus::query()->where('is_completed', true)->firstOrFail();
}

it('lets staff manage their own templates', function (): void {
    $staff = staff();

    $this->actingAs($staff)->post(route('templates.store'), [
        'name' => 'Új weboldal',
        'title' => 'Weboldal indítása',
        'priority' => 'high',
        'due_in_days' => 14,
        'subtasks' => ['Domain', ' ', 'Tárhely', 'Arculat'],
    ])->assertSessionHasNoErrors();

    $template = TaskTemplate::query()->sole();
    expect($template->subtasks)->toBe(['Domain', 'Tárhely', 'Arculat'])
        ->and($template->created_by)->toBe($staff->id);

    $this->actingAs(staff())->put(route('templates.update', $template), ['name' => 'x', 'title' => 'y', 'priority' => 'low'])
        ->assertForbidden();
    $this->actingAs(admin())->delete(route('templates.destroy', $template))->assertRedirect();
    expect(TaskTemplate::query()->count())->toBe(0);
});

it('hides templates from clients', function (): void {
    $this->actingAs(client())->get(route('templates.index'))->assertForbidden();
    $this->actingAs(client())->post(route('templates.store'), ['name' => 'x', 'title' => 'y', 'priority' => 'low'])->assertForbidden();
});

it('creates template subtasks when a task is created from a template', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $template = TaskTemplate::query()->create([
        'name' => 'Havi riport', 'title' => 'Riport', 'priority' => 'normal', 'subtasks' => ['Adatgyűjtés', 'Összesítés'],
    ]);

    $this->actingAs($staff)->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page->where('templates.0.id', $template->id));

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), [
        'title' => 'Riport', 'status_id' => TaskStatus::defaultStatus()->id, 'priority' => 'normal',
        'assignee_ids' => [], 'template_id' => $template->id,
    ])->assertSessionHasNoErrors();

    $parent = Task::query()->whereNull('parent_id')->sole();
    expect($parent->subtasks()->orderBy('position')->pluck('title')->all())->toBe(['Adatgyűjtés', 'Összesítés']);
});

it('creates the next occurrence once when a recurring task is completed', function (): void {
    $staff = staff();
    $colleague = staff();
    $project = projectWith([$staff, $colleague]);

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), [
        'title' => 'Havi számlázás', 'status_id' => TaskStatus::defaultStatus()->id, 'priority' => 'high',
        'recurrence' => 'monthly', 'start_date' => '2026-01-25', 'due_date' => '2026-01-31',
        'assignee_ids' => [$colleague->id],
    ])->assertSessionHasNoErrors();

    $task = Task::query()->sole();
    expect($task->recurrence)->toBe(TaskRecurrence::Monthly);

    $this->actingAs($staff)->patch(route('tasks.status', $task), ['status_id' => doneStatus()->id]);

    $next = Task::query()->whereKeyNot($task->id)->sole();
    expect($next->due_date?->toDateString())->toBe('2026-02-28')
        ->and($next->start_date?->toDateString())->toBe('2026-02-25')
        ->and($next->completed_at)->toBeNull()
        ->and($next->status_id)->toBe(TaskStatus::defaultStatus()->id)
        ->and($next->recurrence)->toBe(TaskRecurrence::Monthly)
        ->and($next->assignees->pluck('id')->all())->toBe([$colleague->id])
        ->and($task->fresh()?->recurred_task_id)->toBe($next->id);

    // Újranyitás és ismételt befejezés: nincs újabb példány.
    $this->actingAs($staff)->patch(route('tasks.status', $task), ['status_id' => TaskStatus::defaultStatus()->id]);
    $this->actingAs($staff)->patch(route('tasks.move', $task), ['status_id' => doneStatus()->id, 'index' => 0]);

    expect(Task::query()->count())->toBe(2);
});

it('also recurs when completed on the board', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create([
        'recurrence' => 'weekly', 'due_date' => '2026-03-02',
    ]);

    $this->actingAs($staff)->patch(route('tasks.move', $task), ['status_id' => doneStatus()->id, 'index' => 0]);

    expect(Task::query()->whereKeyNot($task->id)->sole()->due_date?->toDateString())->toBe('2026-03-09');
});

it('requires a due date for recurring tasks and forbids recurring subtasks', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $parent = Task::factory()->for($project)->create();
    $base = ['title' => 'x', 'status_id' => TaskStatus::defaultStatus()->id, 'priority' => 'normal', 'assignee_ids' => []];

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), $base + ['recurrence' => 'daily'])
        ->assertSessionHasErrors('due_date');

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), $base + [
        'recurrence' => 'daily', 'due_date' => '2026-05-01', 'parent_id' => $parent->id,
    ])->assertSessionHasErrors('recurrence');
});

it('shifts dates without month overflow', function (): void {
    expect(TaskRecurrence::Monthly->next(CarbonImmutable::parse('2026-01-31'))->toDateString())->toBe('2026-02-28')
        ->and(TaskRecurrence::Yearly->next(CarbonImmutable::parse('2028-02-29'))->toDateString())->toBe('2029-02-28')
        ->and(TaskRecurrence::Daily->next(CarbonImmutable::parse('2026-12-31'))->toDateString())->toBe('2027-01-01');
});
