<?php

declare(strict_types=1);

use App\Modules\Notifications\Notifications\TaskChangesDigest;
use App\Modules\Tasks\Models\Task;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('private');
    Notification::fake();
});

function bugPayload(int $projectId, array $overrides = []): array
{
    return $overrides + [
        'project_id' => $projectId,
        'title' => 'Nem megy az űrlap',
        'description' => 'A küldés gomb nem reagál.',
        'page_url' => 'https://pelda.hu/kapcsolat',
        'priority' => 'urgent',
    ];
}

it('turns a client bug report into a task for the project owner, with files the client can see', function (): void {
    [$owner, $client] = [staff(), client()];
    $project = projectWith([$owner, $client]);

    $this->actingAs($client)->post(route('bug-reports.store'), bugPayload($project->id, [
        'files' => [UploadedFile::fake()->image('kepernyo.png')],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('tasks.show', Task::query()->sole()));

    $task = Task::query()->sole();
    expect($task->isClientReport())->toBeTrue()
        ->and($task->status_id)->toBe($project->defaultStatus()->id)
        ->and($task->priority->value)->toBe('urgent')
        ->and($task->owner_id)->toBe($owner->id)
        ->and($task->created_by)->toBe($client->id)
        ->and($task->assignees->modelKeys())->toBe([$owner->id])
        ->and($task->description)->toBe("Érintett oldal: https://pelda.hu/kapcsolat\n\nA küldés gomb nem reagál.")
        ->and($task->attachments->sole()->is_internal)->toBeFalse();

    Notification::assertSentTo($owner, TaskChangesDigest::class, fn (TaskChangesDigest $mail): bool => str_contains($mail->describe($mail->entries[0]), 'új hibabejelentés'));
    Notification::assertNotSentTo($client, TaskChangesDigest::class);

    $this->actingAs($client)->get(route('bug-reports.create'))
        ->assertInertia(fn ($page) => $page->component('BugReport')->where('projectId', $project->id)->has('recent', 1));
});

it('leaves the task unassigned when the project owner is suspended', function (): void {
    [$owner, $client] = [staff(), client()];
    $project = projectWith([$owner, $client]);
    $owner->forceFill(['is_active' => false])->save();

    $this->actingAs($client)->post(route('bug-reports.store'), bugPayload($project->id))->assertSessionHasNoErrors();

    expect(Task::query()->sole()->assignees)->toBeEmpty();
});

it('accepts reports only from clients, for their own active projects', function (): void {
    [$owner, $client] = [staff(), client()];
    $foreign = projectWith([$owner]);
    $archived = projectWith([$owner, $client]);
    $archived->forceFill(['archived_at' => now()])->save();

    $this->actingAs($client)->post(route('bug-reports.store'), bugPayload($foreign->id))->assertForbidden();
    $this->actingAs($client)->post(route('bug-reports.store'), bugPayload($archived->id))->assertForbidden();
    $this->actingAs($owner)->post(route('bug-reports.store'), bugPayload($foreign->id))->assertForbidden();
    $this->actingAs($owner)->get(route('bug-reports.create'))->assertForbidden();
    expect(Task::query()->count())->toBe(0);
});

it('validates the form and refuses dangerous files', function (): void {
    [$owner, $client] = [staff(), client()];
    $project = projectWith([$owner, $client]);

    $this->actingAs($client)->post(route('bug-reports.store'), bugPayload($project->id, [
        'title' => '', 'page_url' => 'javascript:alert(1)', 'priority' => 'azonnal',
        'files' => [UploadedFile::fake()->createWithContent('rossz.php', '<?php echo 1;')],
    ]))->assertSessionHasErrors(['title', 'page_url', 'priority', 'files.0']);
    $this->actingAs($client)->post(route('bug-reports.store'), ['title' => 'x'])->assertSessionHasErrors('project_id');
});

it('does not let anyone set the source through the normal task form', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), taskPayload(['source' => 'client_report', 'owner_id' => 999]));

    expect(Task::query()->sole()->isClientReport())->toBeFalse()->and(Task::query()->sole()->owner_id)->toBe($staff->id);
});
