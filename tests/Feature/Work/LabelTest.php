<?php

declare(strict_types=1);

use App\Modules\Labels\Models\Label;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;

function label(string $name = 'hiba', string $color = '#ef4444'): Label
{
    return Label::query()->create(['name' => $name, 'color' => $color]);
}

it('lets admins create, rename and delete labels', function (): void {
    $admin = admin();

    $this->actingAs($admin)->post(route('admin.labels.store'), ['name' => ' hiba ', 'color' => '#ef4444'])
        ->assertSessionHasNoErrors();

    $label = Label::query()->sole();
    expect($label->name)->toBe('hiba')->and($label->created_by)->toBe($admin->id);

    $this->actingAs($admin)->put(route('admin.labels.update', $label), ['name' => 'Hiba', 'color' => '#22c55e'])
        ->assertSessionHasNoErrors();
    expect($label->fresh()->only(['name', 'color']))->toBe(['name' => 'Hiba', 'color' => '#22c55e']);

    $this->actingAs($admin)->delete(route('admin.labels.destroy', $label))->assertSessionHasNoErrors();
    expect(Label::query()->count())->toBe(0);
});

it('lists the labels with their usage for admins', function (): void {
    $admin = admin();
    Task::factory()->for(projectWith([$admin]))->create()->labels()->attach(label());

    $this->actingAs($admin)->get(route('admin.labels.index'))
        ->assertInertia(fn ($page) => $page->component('admin/Labels')
            ->where('labels.0.name', 'hiba')
            ->where('labels.0.tasks_count', 1));
});

it('refuses a duplicate name and an invalid color', function (): void {
    label('hiba');

    $this->actingAs(admin())->post(route('admin.labels.store'), ['name' => 'HIBA', 'color' => 'piros'])
        ->assertSessionHasErrors(['name', 'color']);

    expect(Label::query()->count())->toBe(1);
});

it('keeps label management away from staff and clients', function (string $role): void {
    $user = userWithRole($role);

    $this->actingAs($user)->get(route('admin.labels.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.labels.store'), ['name' => 'x', 'color' => '#ef4444'])->assertForbidden();
})->with(['staff', 'client']);

it('saves labels with a task and leaves them alone when they are not sent', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    [$bug, $content] = [label('hiba'), label('tartalom')];

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), taskPayload(['label_ids' => [$bug->id, $content->id]]))
        ->assertSessionHasNoErrors();
    $task = Task::query()->sole();
    expect($task->labels()->pluck('name')->sort()->values()->all())->toBe(['hiba', 'tartalom']);

    $this->actingAs($staff)->put(route('tasks.update', $task), taskPayload(['title' => 'Más cím']));
    expect($task->labels()->count())->toBe(2);

    $this->actingAs($staff)->put(route('tasks.update', $task), taskPayload(['label_ids' => []]));
    expect($task->labels()->count())->toBe(0);
});

it('refuses an unknown label', function (): void {
    $staff = staff();

    $this->actingAs($staff)->post(route('projects.tasks.store', projectWith([$staff])), taskPayload(['label_ids' => [999]]))
        ->assertSessionHasErrors('label_ids.0');
});

it('filters every project view by label', function (string $view, string $path): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $bug = label();
    $tagged = Task::factory()->for($project)->create(['title' => 'Címkés', 'due_date' => now()]);
    $tagged->labels()->attach($bug);
    Task::factory()->for($project)->create(['title' => 'Címke nélkül', 'due_date' => now()]);

    $this->actingAs($staff)->get(route('projects.show', [$project, 'view' => $view, 'label' => $bug->id]))
        ->assertInertia(fn ($page) => $page
            ->has($path, 1)
            ->where($path.'.0.title', 'Címkés')
            ->where('filters.label', $bug->id)
            ->where('labels.0.name', 'hiba'));
})->with([
    ['list', 'tasks.data'],
    ['board', 'items'],
    ['calendar', 'items'],
    ['timeline', 'timeline.items'],
]);

it('shows the labels on the task page and in the quick task form', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();
    $task->labels()->attach(label());

    $this->actingAs($staff)->get(route('tasks.show', $task))
        ->assertInertia(fn ($page) => $page->where('task.labels.0.name', 'hiba')->has('labels', 1));
    $this->actingAs($staff)->getJson(route('quick.task-options', $project))->assertJsonPath('labels.0.name', 'hiba');
});

it('hides labels from clients', function (): void {
    $client = client();
    $project = projectWith([staff(), $client]);
    $bug = label();
    $task = Task::factory()->for($project)->create();
    $task->labels()->attach($bug);
    Task::factory()->for($project)->create();

    $this->actingAs($client)->get(route('tasks.show', $task))
        ->assertInertia(fn ($page) => $page->missing('task.labels')->where('labels', []));
    // A szuro sem arulhatja el, melyik feladaton van cimke.
    $this->actingAs($client)->get(route('projects.show', [$project, 'label' => $bug->id]))
        ->assertInertia(fn ($page) => $page->has('items', 2)->missing('items.0.labels')->where('labels', [])->where('filters.label', null));
});

it('copies the labels to the next occurrence of a recurring task', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create(['recurrence' => 'weekly', 'due_date' => '2026-12-20']);
    $task->labels()->attach(label());
    $done = TaskStatus::query()->where('is_completed', true)->firstOrFail();

    $this->actingAs($staff)->patch(route('tasks.status', $task), ['status_id' => $done->id]);

    $next = Task::query()->findOrFail($task->fresh()->recurred_task_id);
    expect($next->labels()->pluck('name')->all())->toBe(['hiba']);
});
