<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Workspaces\Models\Workspace;
use Database\Seeders\ProjectTemplateSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function statusAt(int $index): TaskStatus
{
    return TaskStatus::query()->ordered()->get()[$index];
}

/**
 * @return array<string, mixed>
 */
function templatePayload(array $overrides = []): array
{
    return $overrides + [
        'name' => 'Landing oldal',
        'description' => 'Egyoldalas weboldal',
        'color' => '#ff8800',
        'status_names' => [statusAt(0)->id => 'Teendő', statusAt(1)->id => ' '],
        'tasks' => [
            [
                'title' => ' Egyeztetés ',
                'priority' => 'high',
                'status_id' => null,
                'start_offset_days' => 0,
                'due_offset_days' => 2,
                'subtasks' => ['Brief', ' ', 'Anyagok'],
            ],
            [
                'title' => 'Fejlesztés',
                'priority' => 'normal',
                'status_id' => statusAt(1)->id,
                'due_offset_days' => 10,
                'description' => 'Elementor',
            ],
            [
                'title' => 'Havi riport',
                'priority' => 'low',
                'recurrence' => 'monthly',
                'due_offset_days' => 30,
            ],
        ],
    ];
}

it('seeds the two starter templates idempotently', function (): void {
    expect(ProjectTemplate::query()->orderBy('name')->pluck('name')->all())
        ->toBe(['Havi karbantartás', 'Új WordPress oldal']);

    $this->seed(ProjectTemplateSeeder::class);

    $wordpress = ProjectTemplate::query()->where('name', 'Új WordPress oldal')->sole();
    expect(ProjectTemplate::query()->count())->toBe(2)
        ->and($wordpress->tasks()->count())->toBe(10)
        ->and($wordpress->statusNames()[TaskStatus::defaultStatus()->id])->toBe('Teendő');
});

it('lets staff create and update a project template with its task list', function (): void {
    $staff = staff();

    $this->actingAs($staff)->post(route('project-templates.store'), templatePayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('project-templates.index'));

    $template = ProjectTemplate::query()->where('name', 'Landing oldal')->sole();
    $tasks = $template->tasks()->get();

    expect($template->created_by)->toBe($staff->id)
        ->and($template->statusNames())->toBe([statusAt(0)->id => 'Teendő'])
        ->and($tasks->pluck('title')->all())->toBe(['Egyeztetés', 'Fejlesztés', 'Havi riport'])
        ->and($tasks[0]->subtaskTitles())->toBe(['Brief', 'Anyagok'])
        ->and($tasks[2]->recurrence)->toBe(TaskRecurrence::Monthly);

    // Módosításkor a feladatlista cserélődik, a sorrend az űrlapé.
    $this->actingAs($staff)->put(route('project-templates.update', $template), templatePayload([
        'name' => 'Landing oldal v2',
        'tasks' => [['title' => 'Egyetlen', 'priority' => 'normal']],
    ]))->assertSessionHasNoErrors();

    expect($template->fresh()?->name)->toBe('Landing oldal v2')
        ->and($template->tasks()->pluck('title')->all())->toBe(['Egyetlen']);

    $this->actingAs($staff)->get(route('project-templates.edit', $template))
        ->assertInertia(fn (Assert $page) => $page
            ->component('templates/projects/Form')
            ->where('template.tasks.0.title', 'Egyetlen')
            // Azonosító szerinti objektum, nem lista.
            ->where('template.status_names.'.statusAt(0)->id, 'Teendő'));
});

it('validates template tasks', function (): void {
    $this->actingAs(staff())->post(route('project-templates.store'), templatePayload([
        'tasks' => [
            ['title' => '', 'priority' => 'normal'],
            ['title' => 'Ismétlődő', 'priority' => 'normal', 'recurrence' => 'weekly'],
            ['title' => 'Fordított', 'priority' => 'normal', 'start_offset_days' => 5, 'due_offset_days' => 2],
            ['title' => 'Rossz oszlop', 'priority' => 'normal', 'status_id' => 999999],
        ],
    ]))->assertSessionHasErrors([
        'tasks.0.title', 'tasks.1.due_offset_days', 'tasks.2.due_offset_days', 'tasks.3.status_id',
    ]);
});

it('keeps templates away from clients and other staff', function (): void {
    $template = ProjectTemplate::query()->firstOrFail();

    $this->actingAs(client())->get(route('project-templates.index'))->assertForbidden();
    $this->actingAs(client())->post(route('project-templates.store'), templatePayload())->assertForbidden();

    // A seedelt sablont (nincs létrehozója) csak admin módosíthatja.
    $this->actingAs(staff())->put(route('project-templates.update', $template), templatePayload())->assertForbidden();
    $this->actingAs(staff())->delete(route('project-templates.destroy', $template))->assertForbidden();

    $this->actingAs(admin())->delete(route('project-templates.destroy', $template))->assertRedirect();
    expect(ProjectTemplate::query()->find($template->id))->toBeNull();
});

it('creates a project from a template in one step', function (): void {
    Notification::fake();
    Mail::fake();

    $staff = staff();
    $this->actingAs($staff)->post(route('project-templates.store'), templatePayload())->assertSessionHasNoErrors();
    $template = ProjectTemplate::query()->where('name', 'Landing oldal')->sole();

    $this->actingAs($staff)->get(route('projects.create', ['template' => $template->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('defaultTemplateId', $template->id)
            ->where('templates', fn ($templates) => collect($templates)->contains('id', $template->id)));

    $this->actingAs($staff)->post(route('projects.store'), [
        'workspace_id' => Workspace::factory()->create()->id,
        'name' => 'Kovács Kft. landing',
        'color' => '#ff8800',
        'start_date' => '2027-03-01',
        'member_ids' => [],
        'status_names' => [statusAt(0)->id => 'Teendő'],
        'template_id' => $template->id,
    ])->assertSessionHasNoErrors();

    $project = Project::query()->where('name', 'Kovács Kft. landing')->sole();
    $tasks = $project->tasks()->whereNull('parent_id')->orderBy('id')->get();

    expect($tasks->pluck('title')->all())->toBe(['Egyeztetés', 'Fejlesztés', 'Havi riport'])
        ->and($tasks[0]->status_id)->toBe(TaskStatus::defaultStatus()->id)
        ->and($tasks[0]->start_date?->toDateString())->toBe('2027-03-01')
        ->and($tasks[0]->due_date?->toDateString())->toBe('2027-03-03')
        ->and($tasks[0]->priority->value)->toBe('high')
        ->and($tasks[0]->owner_id)->toBe($staff->id)
        ->and($tasks[0]->subtasks()->orderBy('position')->pluck('title')->all())->toBe(['Brief', 'Anyagok'])
        ->and($tasks[1]->status_id)->toBe(statusAt(1)->id)
        ->and($tasks[1]->description)->toBe('Elementor')
        ->and($tasks[2]->recurrence)->toBe(TaskRecurrence::Monthly)
        ->and($tasks[2]->due_date?->toDateString())->toBe('2027-03-31')
        ->and($project->status_names)->toEqual([statusAt(0)->id => 'Teendő']);

    // Tömeges létrehozás: nem megy feladatonkénti értesítő.
    Notification::assertNothingSent();
    Mail::assertNothingQueued();
});

it('counts relative dates from today when the project has no start date', function (): void {
    $this->travelTo('2027-05-10 09:00:00');
    $admin = admin();
    $template = ProjectTemplate::query()->where('name', 'Havi karbantartás')->sole();

    $this->actingAs($admin)->post(route('projects.store'), [
        'workspace_id' => Workspace::factory()->create()->id,
        'name' => 'Karbantartás',
        'color' => '#22c55e',
        'member_ids' => [],
        'template_id' => $template->id,
    ])->assertSessionHasNoErrors();

    $first = Task::query()->whereNull('parent_id')->orderBy('id')->firstOrFail();
    expect($first->due_date?->toDateString())->toBe('2027-05-11')
        ->and($first->recurrence)->toBe(TaskRecurrence::Monthly);
});

it('does not apply a template when an existing project is updated', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    $template = ProjectTemplate::query()->firstOrFail();

    $this->actingAs($admin)->put(route('projects.update', $project), [
        'workspace_id' => $project->workspace_id,
        'name' => $project->name,
        'color' => $project->color,
        'member_ids' => [$admin->id],
        'template_id' => $template->id,
    ])->assertSessionHasErrors('template_id');

    expect($project->tasks()->count())->toBe(0);
});

it('saves an existing project as a new template', function (): void {
    $staff = staff();
    $project = projectWith([$staff], ['start_date' => '2027-01-10', 'color' => '#123456', 'status_names' => [statusAt(1)->id => 'Munkában']]);
    $parent = Task::factory()->for($project)->create([
        'title' => 'Tervezés', 'status_id' => statusAt(1)->id, 'priority' => 'urgent',
        'start_date' => '2027-01-11', 'due_date' => '2027-01-15', 'position' => 1,
    ]);
    Task::factory()->for($project)->create(['parent_id' => $parent->id, 'title' => 'Vázlat', 'position' => 1]);
    Task::factory()->for($project)->create(['title' => 'Régi határidő', 'due_date' => '2026-12-01', 'recurrence' => 'weekly', 'position' => 2]);

    $response = $this->actingAs($staff)->post(route('projects.save-as-template', $project));

    $template = ProjectTemplate::query()->where('name', $project->name.' (sablon)')->sole();
    $response->assertRedirect(route('project-templates.edit', $template));

    $tasks = $template->tasks()->get()->keyBy('title');
    expect($template->color)->toBe('#123456')
        ->and($template->created_by)->toBe($staff->id)
        ->and($template->statusNames())->toBe([statusAt(1)->id => 'Munkában'])
        ->and($tasks->keys()->sort()->values()->all())->toBe(['Régi határidő', 'Tervezés'])
        ->and($tasks['Tervezés']->status_id)->toBe(statusAt(1)->id)
        ->and($tasks['Tervezés']->start_offset_days)->toBe(1)
        ->and($tasks['Tervezés']->due_offset_days)->toBe(5)
        ->and($tasks['Tervezés']->subtaskTitles())->toBe(['Vázlat'])
        // A projekt kezdete előtti dátum elmarad, így az ismétlődés is.
        ->and($tasks['Régi határidő']->due_offset_days)->toBeNull()
        ->and($tasks['Régi határidő']->recurrence)->toBeNull();
});

it('only lets project managers save a project as template', function (): void {
    $owner = staff();
    $colleague = staff();
    $project = projectWith([$owner, $colleague]);

    $this->actingAs($colleague)->post(route('projects.save-as-template', $project))->assertForbidden();
    $this->actingAs(client())->post(route('projects.save-as-template', $project))->assertForbidden();
});
