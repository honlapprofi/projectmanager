<?php

declare(strict_types=1);

use App\Modules\Activity\Models\ActivityLog;

function logAt(string $event, string $ago): ActivityLog
{
    return ActivityLog::query()->create(['event' => $event, 'created_at' => now()->sub($ago)]);
}

it('lists the activity log for admins only', function (): void {
    $this->actingAs(admin())->get(route('admin.activity.index'))->assertOk();
    $this->actingAs(staff())->get(route('admin.activity.index'))->assertForbidden();
});

it('deletes entries older than the chosen period', function (string $period, int $remaining): void {
    ActivityLog::query()->delete();
    logAt('task.created', '2 days');
    logAt('task.created', '10 days');
    logAt('task.created', '20 days');
    logAt('task.created', '40 days');

    $this->actingAs(admin())->delete(route('admin.activity.destroy', ['period' => $period]))
        ->assertRedirect(route('admin.activity.index'));

    // A megmaradt bejegyzések + maga a törlés naplóbejegyzése.
    expect(ActivityLog::query()->where('event', 'task.created')->count())->toBe($remaining)
        ->and(ActivityLog::query()->where('event', 'activity.purged')->exists())->toBeTrue();
})->with([
    ['week', 1],
    ['two_weeks', 2],
    ['month', 3],
    ['all', 0],
]);

it('rejects unknown periods and non admins', function (): void {
    $this->actingAs(admin())->delete(route('admin.activity.destroy', ['period' => 'year']))->assertSessionHasErrors('period');
    $this->actingAs(staff())->delete(route('admin.activity.destroy', ['period' => 'all']))->assertForbidden();
});
