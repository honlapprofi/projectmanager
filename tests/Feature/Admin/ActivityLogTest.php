<?php

declare(strict_types=1);

use App\Modules\Activity\Models\ActivityLog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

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

it('has a Hungarian name and a filter group for every logged event', function (): void {
    $source = collect(File::allFiles(app_path()))->map(fn ($file): string => $file->getContents())->implode("\n");
    preg_match_all('/activity->log\((.*?)(?:,|\);)/s', $source, $calls);
    preg_match_all("/'([a-z_]+)\.([a-z_]+)'/", implode("\n", $calls[1]), $events, PREG_SET_ORDER);

    $dictionary = Str::between(File::get(resource_path('js/i18n/hu.ts')), "\n    activity: {", "\n    bug_report: {");
    [$groups, $names] = [Str::between($dictionary, 'groups: {', '},'), Str::after($dictionary, 'events: {')];
    $options = Str::between(File::get(resource_path('js/pages/admin/ActivityLog.vue')), 'const groups = [', '];');

    $missing = collect($events)->reject(fn (array $event): bool => str_contains($options, "'{$event[1]}'")
        && preg_match("/^ +{$event[1]}: '/m", $groups) === 1
        && preg_match("/^ {12}{$event[1]}: \{[^}]*\b{$event[2]}:/m", $names) === 1);

    expect($events)->not->toBeEmpty()
        ->and($missing->pluck(0)->unique()->values()->all())->toBe([]);
});

it('filters by event group', function (): void {
    logAt('label.created', '1 minute');
    logAt('retainer.updated', '1 minute');

    foreach (['label.' => 'label.created', 'retainer.' => 'retainer.updated'] as $filter => $event) {
        $this->actingAs(admin())->get(route('admin.activity.index', ['event' => $filter]))
            ->assertInertia(fn ($page) => $page->has('logs.data', 1)->where('logs.data.0.event', $event));
    }
});
