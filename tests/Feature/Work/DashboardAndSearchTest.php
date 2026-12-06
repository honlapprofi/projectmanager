<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;

it('redirects guests to the login page', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows personal stats on the dashboard', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $overdue = Task::factory()->for($project)->create(['due_date' => now()->subDay()->toDateString()]);
    $overdue->assignees()->sync([$staff->id]);

    $this->actingAs($staff)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard')
            ->where('stats.open_tasks', 1)
            ->where('stats.overdue_tasks', 1)
            ->where('stats.active_projects', 1));
});

it('finds only visible projects and tasks', function (): void {
    $user = staff();
    $project = projectWith([$user], ['name' => 'Arculat projekt']);
    Task::factory()->for($project)->create(['title' => 'Arculat logó']);
    Task::factory()->for(projectWith([staff()], ['name' => 'Arculat titkos']))->create(['title' => 'Arculat titok']);

    $this->actingAs($user)->get(route('search', ['q' => 'Arculat']))
        ->assertInertia(fn ($page) => $page->component('Search')
            ->has('projects', 1)
            ->has('tasks', 1));
});

it('treats LIKE wildcards literally', function (): void {
    $user = staff();
    Task::factory()->for(projectWith([$user]))->create(['title' => 'Valami']);

    $this->actingAs($user)->get(route('search', ['q' => '%%']))
        ->assertInertia(fn ($page) => $page->has('tasks', 0));
});

it('requires a minimum search length', function (): void {
    $this->actingAs(staff())->get(route('search', ['q' => 'a']))
        ->assertInertia(fn ($page) => $page->has('tasks', 0)->has('projects', 0));
});
