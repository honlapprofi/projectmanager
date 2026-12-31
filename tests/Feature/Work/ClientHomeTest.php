<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use Carbon\CarbonImmutable;

it('shows clients what waits for them, what is in progress and what was finished', function (): void {
    $client = client();
    $project = projectWith([staff(), $client], ['name' => 'Webshop']);
    $started = TaskStatus::query()->where('name', 'Folyamatban')->firstOrFail();
    $done = TaskStatus::query()->where('is_completed', true)->firstOrFail();
    $task = fn (string $title, array $attributes = []): Task => tap(
        Task::factory()->for($project)->create(['title' => $title, 'status_id' => TaskStatus::defaultStatus()->id, 'due_date' => null]),
        fn (Task $t) => $t->forceFill($attributes)->save(),
    );

    $task('Sorban all');
    $task('Keszul', ['status_id' => $started->id]);
    $task('Dontesre var', ['status_id' => $started->id, 'approval_state' => 'requested', 'approval_requested_at' => now()]);
    $task('Elkeszult', ['status_id' => $done->id, 'completed_at' => now()->subDays(3)]);
    $task('Regen kesz', ['status_id' => $done->id, 'completed_at' => now()->subDays(40)]);

    $this->actingAs($client)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('ClientHome')
            ->has('waiting', 1)->where('waiting.0.title', 'Dontesre var')
            // Amin mar dolgozunk, elorebb van, mint ami meg csak sorban all.
            ->has('inProgress', 2)->where('inProgress.0.title', 'Keszul')->where('inProgressCount', 2)
            ->has('completed', 1)->where('completed.0.title', 'Elkeszult')
            ->where('projects.0.name', 'Webshop')
            ->where('canReportBug', true));
});

it('sends only what a client may see', function (): void {
    $client = client();
    $task = Task::factory()->for(projectWith([staff(), $client]))->create(['description' => 'Belso leiras']);
    $task->assignees()->attach(staff()->id);

    $this->actingAs($client)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('inProgress.0', fn ($item): bool => collect($item)->keys()->sort()->values()->all()
            === ['completed_at', 'due_date', 'id', 'project', 'requested_at', 'status', 'title'])
        ->missing('stats'));
});

it('uses the column names of the project', function (): void {
    $client = client();
    $status = TaskStatus::defaultStatus();
    $project = projectWith([$client], ['status_names' => [$status->id => 'Beérkezett']]);
    Task::factory()->for($project)->create(['status_id' => $status->id]);

    $this->actingAs($client)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('inProgress.0.status.name', 'Beérkezett'));
});

it('leaves out other projects, archived projects and subtasks', function (): void {
    $client = client();
    $own = projectWith([$client]);
    $parent = Task::factory()->for($own)->create(['title' => 'Sajat']);
    Task::factory()->for($own)->create(['parent_id' => $parent->id]);
    Task::factory()->for(projectWith([staff()]))->create();
    Task::factory()->for(projectWith([$client], ['archived_at' => now()]))->create();

    $this->actingAs($client)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('inProgress', 1)->where('inProgress.0.title', 'Sajat')->has('projects', 1));
});

it('keeps the usual dashboard for the team', function (string $role): void {
    $this->actingAs(userWithRole($role))->get(route('dashboard'))->assertInertia(fn ($page) => $page->component('Dashboard'));
})->with(['admin', 'staff']);

it('shows the local day of completion', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-13 00:30', 'Europe/Budapest'));
    $client = client();
    Task::factory()->for(projectWith([$client]))->create()->forceFill(['completed_at' => now()])->save();

    $this->actingAs($client)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('completed.0.completed_at', '2027-01-13')->where('projects.0.done_count', 1));
});
