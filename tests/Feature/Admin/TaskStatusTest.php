<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;

it('seeds the three default statuses', function (): void {
    expect(TaskStatus::query()->ordered()->pluck('name')->all())->toBe(['Új', 'Folyamatban', 'Kész'])
        ->and(TaskStatus::query()->where('is_default', true)->count())->toBe(1);
});

it('lets admins add a status and keeps exactly one default', function (): void {
    $this->actingAs(admin())->post(route('admin.task-statuses.store'), [
        'name' => 'Ellenőrzésre vár',
        'color' => '#f59e0b',
        'position' => 25,
        'is_default' => true,
        'is_completed' => false,
    ])->assertRedirect();

    expect(TaskStatus::query()->where('is_default', true)->pluck('name')->all())->toBe(['Ellenőrzésre vár']);
});

it('refuses to delete a status that is in use', function (): void {
    $admin = admin();
    $status = TaskStatus::query()->where('name', 'Folyamatban')->firstOrFail();
    Task::factory()->for(projectWith([$admin]))->create(['status_id' => $status->id]);

    $this->actingAs($admin)->delete(route('admin.task-statuses.destroy', $status))->assertSessionHasErrors();

    expect(TaskStatus::query()->whereKey($status->id)->exists())->toBeTrue();
});

it('deletes an unused, non default status', function (): void {
    $status = TaskStatus::query()->where('name', 'Folyamatban')->firstOrFail();

    $this->actingAs(admin())->delete(route('admin.task-statuses.destroy', $status))->assertSessionHasNoErrors();

    expect(TaskStatus::query()->whereKey($status->id)->exists())->toBeFalse();
});

it('is forbidden for non admins', function (): void {
    $this->actingAs(staff())->get(route('admin.task-statuses.index'))->assertForbidden();
});
