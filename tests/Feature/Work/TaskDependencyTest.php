<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Services\ProjectTimeline;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->travelTo('2026-12-15 10:00:00'));

function planned(Project $project, string $title, ?string $start, ?string $due, array $waitsFor = [], array $attributes = []): Task
{
    $task = Task::factory()->for($project)->create(['title' => $title, 'start_date' => $start, 'due_date' => $due] + $attributes);
    foreach ($waitsFor as $predecessor) {
        $task->predecessors()->attach($predecessor->id);
    }

    return $task;
}

function timelineOf(Project $project): array
{
    $timeline = app(ProjectTimeline::class)->build($project, Task::query()->pluck('id')->all());

    return ['rows' => collect($timeline['items'])->keyBy('title')->all()] + $timeline;
}

it('adds and removes a dependency and shows it on the task page and the board', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    [$design, $build] = [planned($project, 'Terv', null, null), planned($project, 'Építés', null, null)];

    $this->actingAs($staff)->post(route('tasks.dependencies.store', $build), ['depends_on_id' => $design->id])->assertSessionHasNoErrors();
    $this->post(route('tasks.dependencies.store', $build), ['depends_on_id' => $design->id])->assertSessionHasNoErrors();
    expect(DB::table('task_dependencies')->count())->toBe(1);

    $this->get(route('tasks.show', $build))->assertInertia(fn ($page) => $page
        ->where('dependencies.predecessors.0.id', $design->id)->has('dependencies.candidates', 0));
    $this->get(route('tasks.show', $design))->assertInertia(fn ($page) => $page->where('dependencies.successors.0.id', $build->id));
    $this->get(route('projects.show', $project))->assertInertia(fn ($page) => $page
        ->where('items', fn ($items) => collect($items)->firstWhere('id', $build->id)['waiting_for_count'] === 1
            && collect($items)->firstWhere('id', $design->id)['waiting_for_count'] === 0));

    $this->delete(route('tasks.dependencies.destroy', [$build, $design->id]))->assertRedirect();
    expect(DB::table('task_dependencies')->count())->toBe(0);
});

it('rejects cycles, even through a trashed task', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $a = planned($project, 'A', null, null);
    $b = planned($project, 'B', null, null, [$a]);
    $c = planned($project, 'C', null, null, [$b]);
    $b->delete();

    $this->actingAs($staff)->post(route('tasks.dependencies.store', $a), ['depends_on_id' => $c->id])->assertSessionHasErrors('depends_on_id');
    $this->post(route('tasks.dependencies.store', $a), ['depends_on_id' => $a->id])->assertSessionHasErrors('depends_on_id');
});

it('allows only main tasks of the same project', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = planned($project, 'A', null, null);
    $sub = planned($project, 'Alfeladat', null, null, [], ['parent_id' => $task->id]);
    $other = planned(projectWith([$staff]), 'Másik', null, null);
    $main = planned($project, 'B', null, null);

    foreach ([$sub, $other] as $wrong) {
        $this->actingAs($staff)->post(route('tasks.dependencies.store', $main), ['depends_on_id' => $wrong->id])->assertSessionHasErrors('depends_on_id');
    }
    $this->post(route('tasks.dependencies.store', $sub), ['depends_on_id' => $main->id])->assertSessionHasErrors('depends_on_id');
    $this->get(route('tasks.show', $sub))->assertInertia(fn ($page) => $page->where('dependencies', null));
});

it('lets clients see but not change dependencies', function (): void {
    [$staff, $client] = [staff(), client()];
    $project = projectWith([$staff, $client]);
    $a = planned($project, 'A', null, null);
    $b = planned($project, 'B', null, null, [$a]);

    $this->actingAs($client)->get(route('tasks.show', $b))->assertInertia(fn ($page) => $page
        ->where('dependencies.can_manage', false)->has('dependencies.predecessors', 1)->has('dependencies.candidates', 0));
    $this->post(route('tasks.dependencies.store', $a), ['depends_on_id' => $b->id])->assertForbidden();
    $this->delete(route('tasks.dependencies.destroy', [$b, $a->id]))->assertForbidden();
});

it('drops the dependencies of a task that becomes a subtask', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $a = planned($project, 'A', null, null);
    $b = planned($project, 'B', null, null, [$a]);
    $parent = planned($project, 'Szülő', null, null);

    $this->actingAs($staff)->put(route('tasks.update', $b), taskPayload(['parent_id' => $parent->id]))->assertSessionHasNoErrors();
    expect(DB::table('task_dependencies')->count())->toBe($b->fresh()->parent_id === null ? 1 : 0);
});

it('calculates what an overdue task pushes, without changing any date', function (): void {
    $project = projectWith([admin()]);
    $late = planned($project, 'Terv', '2026-12-08', '2026-12-10');
    $build = planned($project, 'Építés', '2026-12-11', '2026-12-16', [$late]);
    $launch = planned($project, 'Élesítés', '2026-12-17', '2026-12-17', [$build]);
    planned($project, 'Független', '2026-12-20', '2026-12-22');

    $timeline = timelineOf($project);
    $rows = $timeline['rows'];

    // Ma 15-e: a terv 5 nap kesesben van, az epites 15-en indulhat es 20-an keszul el.
    expect($rows['Terv'])->toMatchArray(['end' => '2026-12-15', 'delay_days' => 5, 'pushed_by' => null])
        ->and($rows['Építés'])->toMatchArray(['start' => '2026-12-15', 'end' => '2026-12-20', 'delay_days' => 4, 'pushed_by' => $late->id])
        ->and($rows['Élesítés'])->toMatchArray(['start' => '2026-12-20', 'end' => '2026-12-20', 'delay_days' => 3, 'pushed_by' => $build->id])
        ->and($rows['Független'])->toMatchArray(['delay_days' => 0, 'pushed_by' => null])
        ->and($timeline['delays'])->toHaveCount(1)
        ->and($timeline['delays'][0]['id'])->toBe($late->id)
        ->and(array_column($timeline['delays'][0]['affected'], 'days', 'title'))->toBe(['Építés' => 4, 'Élesítés' => 3])
        ->and($launch->fresh()->due_date->toDateString())->toBe('2026-12-17');
});

it('no longer pushes anything once the predecessor is done, and handles missing dates', function (): void {
    $project = projectWith([admin()]);
    $done = TaskStatus::query()->where('is_completed', true)->firstOrFail();
    $finished = planned($project, 'Kész', '2026-12-01', '2026-12-05', [], ['status_id' => $done->id]);
    $finished->forceFill(['completed_at' => '2026-12-14 09:00:00'])->save();
    planned($project, 'Következő', '2026-12-16', '2026-12-18', [$finished]);
    $old = planned($project, 'Régi', null, '2026-10-01', [], ['status_id' => $done->id]);
    $old->forceFill(['completed_at' => '2026-10-01 09:00:00'])->save();
    planned($project, 'Dátum nélkül', null, null);
    $open = planned($project, 'Nyitott', '2026-12-18', '2026-12-19');
    planned($project, 'Várakozó', null, null, [$open]);

    $timeline = timelineOf($project);

    expect($timeline['rows']['Következő'])->toMatchArray(['start' => '2026-12-16', 'end' => '2026-12-18', 'delay_days' => 0])
        ->and($timeline['rows']['Kész'])->toMatchArray(['start' => '2026-12-01', 'end' => '2026-12-14'])
        ->and($timeline['rows']['Várakozó'])->toMatchArray(['start' => '2026-12-19', 'end' => '2026-12-19', 'delay_days' => 0])
        ->and($timeline['rows'])->not->toHaveKey('Régi')
        ->and(array_column($timeline['unscheduled'], 'title'))->toBe(['Dátum nélkül'])
        ->and($timeline['delays'])->toBe([]);
});

it('shows the timeline view and applies the filters to it', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    planned($project, 'Logó', null, '2026-12-20');
    planned($project, 'Szöveg', null, '2026-12-21');

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'timeline', 'search' => 'Log']))
        ->assertInertia(fn ($page) => $page->where('view', 'timeline')->where('items', null)
            ->has('timeline.items', 1)->where('timeline.items.0.title', 'Logó')->where('timeline.today', '2026-12-15'));
});
