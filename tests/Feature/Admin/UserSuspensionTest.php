<?php

declare(strict_types=1);

use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;

it('suspends a user without deleting anything and ends their sessions', function (): void {
    $admin = admin();
    $client = client();
    $project = projectWith([$admin, $client]);
    $task = Task::factory()->for($project)->create();
    $task->assignees()->attach($client->id);
    $rememberToken = $client->remember_token;

    DB::table('sessions')->insert([
        'id' => 'session-of-client',
        'user_id' => $client->id,
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($admin)->post(route('admin.users.suspend', $client))->assertRedirect();

    $client->refresh();
    expect($client->is_active)->toBeFalse()
        ->and($client->trashed())->toBeFalse()
        ->and($client->remember_token)->not->toBe($rememberToken)
        ->and(DB::table('sessions')->where('user_id', $client->id)->exists())->toBeFalse()
        ->and($task->assignees()->whereKey($client->id)->exists())->toBeTrue()
        ->and($project->members()->whereKey($client->id)->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('event', 'user.suspended')->where('subject_id', $client->id)->exists())->toBeTrue();
});

it('logs out a suspended user on their next request', function (): void {
    $admin = admin();
    $client = client();

    $this->actingAs($admin)->post(route('admin.users.suspend', $client));

    $this->actingAs($client->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('rejects the login of a suspended user', function (): void {
    $client = client();
    $client->forceFill(['is_active' => false])->save();

    $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'] + honeypot())
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('restores a suspended user', function (): void {
    $admin = admin();
    $client = client();

    $this->actingAs($admin)->post(route('admin.users.suspend', $client));
    $this->actingAs($admin)->post(route('admin.users.unsuspend', $client))->assertRedirect();

    expect($client->fresh()->is_active)->toBeTrue()
        ->and(ActivityLog::query()->where('event', 'user.unsuspended')->where('subject_id', $client->id)->exists())->toBeTrue();
});

it('does not let anyone suspend the owner or themselves', function (): void {
    $owner = admin();
    $owner->forceFill(['is_owner' => true])->save();
    $admin = admin();

    $this->actingAs($admin)->post(route('admin.users.suspend', $owner))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.users.suspend', $admin))->assertForbidden();

    expect($owner->fresh()->is_active)->toBeTrue()->and($admin->fresh()->is_active)->toBeTrue();
});

it('only lets admins suspend users', function (string $role): void {
    $target = client();

    $this->actingAs(userWithRole($role))->post(route('admin.users.suspend', $target))->assertForbidden();

    expect($target->fresh()->is_active)->toBeTrue();
})->with(['staff', 'client']);

it('logs suspension when the status checkbox is switched off on the edit form', function (): void {
    $user = staff();

    $this->actingAs(admin())->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'role' => 'staff',
        'is_active' => false,
    ])->assertRedirect();

    expect($user->fresh()->is_active)->toBeFalse()
        ->and(ActivityLog::query()->where('event', 'user.suspended')->where('subject_id', $user->id)->exists())->toBeTrue();
});

it('shows the number of open tasks before deleting a user', function (): void {
    $admin = admin();
    $user = staff();
    $project = projectWith([$admin, $user]);
    Task::factory()->for($project)->count(2)->create()->each(fn (Task $task) => $task->assignees()->attach($user->id));

    $this->actingAs($admin)->get(route('admin.users.edit', $user))
        ->assertInertia(fn ($page) => $page->where('user.open_tasks_count', 2)->where('user.can_suspend', true));
});
