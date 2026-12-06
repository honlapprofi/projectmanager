<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;

it('lists only active projects where the user can create tasks', function (): void {
    $staff = staff();
    $mine = projectWith([$staff], ['name' => 'Saját projekt']);
    projectWith([$staff], ['name' => 'Archivált', 'archived_at' => now()]);
    projectWith([staff()], ['name' => 'Másé']);

    $this->actingAs($staff)->getJson(route('quick.projects'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id);

    $this->actingAs(client())->getJson(route('quick.projects'))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('returns task form options only for allowed projects', function (): void {
    $staff = staff();
    $colleague = staff();
    $project = projectWith([$staff, $colleague]);

    $this->actingAs($staff)->getJson(route('quick.task-options', $project))
        ->assertOk()
        ->assertJsonCount(2, 'members')
        ->assertJsonStructure(['members', 'statuses' => [['id', 'name']], 'priorities' => [['value', 'label']]]);

    $this->actingAs(staff())->getJson(route('quick.task-options', $project))->assertForbidden();
    $this->actingAs(client())->getJson(route('quick.task-options', $project))->assertForbidden();
});

it('searches only visible projects and tasks for the palette', function (): void {
    $staff = staff();
    $project = projectWith([$staff], ['name' => 'Webshop fejlesztés']);
    $visible = Task::factory()->for($project)->create(['title' => 'Webshop kosár']);
    Task::factory()->for(projectWith([staff()]))->create(['title' => 'Webshop titkos']);

    $this->actingAs($staff)->getJson(route('quick.search', ['q' => 'webshop']))
        ->assertOk()
        ->assertJsonCount(1, 'projects')
        ->assertJsonCount(1, 'tasks')
        ->assertJsonPath('tasks.0.id', $visible->id)
        ->assertJsonPath('tasks.0.project', 'Webshop fejlesztés');

    $this->actingAs($staff)->getJson(route('quick.search', ['q' => 'w']))
        ->assertJson(['projects' => [], 'tasks' => []]);
});

it('requires authentication for quick endpoints', function (): void {
    $this->getJson(route('quick.projects'))->assertUnauthorized();
});
