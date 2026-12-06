<?php

declare(strict_types=1);

use App\Modules\Workspaces\Models\Workspace;

it('lets admins create, update and delete empty workspaces', function (): void {
    $admin = admin();

    $this->actingAs($admin)->post(route('workspaces.store'), [
        'name' => 'Ügyfelek',
        'description' => 'Ügyfélprojektek',
        'color' => '#0ea5e9',
    ])->assertRedirect(route('workspaces.index'));

    $workspace = Workspace::query()->where('name', 'Ügyfelek')->firstOrFail();
    expect($workspace->created_by)->toBe($admin->id);

    $this->actingAs($admin)->put(route('workspaces.update', $workspace), [
        'name' => 'Ügyfélmunkák',
        'color' => '#22c55e',
    ])->assertRedirect();
    expect($workspace->fresh()->name)->toBe('Ügyfélmunkák');

    $this->actingAs($admin)->delete(route('workspaces.destroy', $workspace))->assertRedirect();
    $this->assertSoftDeleted($workspace);
});

it('refuses to delete a workspace that still has projects', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);

    $this->actingAs($admin)->delete(route('workspaces.destroy', $project->workspace))
        ->assertSessionHasErrors('workspace');

    $this->assertNotSoftDeleted($project->workspace);
});

it('does not let staff or clients manage workspaces', function (string $role): void {
    $user = userWithRole($role);
    $workspace = Workspace::factory()->create();

    $this->actingAs($user)->post(route('workspaces.store'), ['name' => 'X', 'color' => '#000000'])->assertForbidden();
    $this->actingAs($user)->put(route('workspaces.update', $workspace), ['name' => 'X', 'color' => '#000000'])->assertForbidden();
    $this->actingAs($user)->delete(route('workspaces.destroy', $workspace))->assertForbidden();
})->with(['staff', 'client']);

it('only shows workspaces that contain visible projects to non admins', function (): void {
    $user = staff();
    projectWith([$user]);
    Workspace::factory()->create();

    $this->actingAs($user)->get(route('workspaces.index'))
        ->assertInertia(fn ($page) => $page->component('workspaces/Index')->has('workspaces', 1));
});

it('validates the color format', function (): void {
    $this->actingAs(admin())->post(route('workspaces.store'), ['name' => 'X', 'color' => 'red'])
        ->assertSessionHasErrors('color');
});
