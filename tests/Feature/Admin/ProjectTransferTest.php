<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Egy projekt minden kapcsolódó adattal, egy export csomagba mentve.
 *
 * @return array{path: string, project: Project, staff: User, owner: User}
 */
function exportedProject(): array
{
    Storage::fake('private');

    $owner = admin(['is_owner' => true]);
    $staff = staff();
    $status = TaskStatus::defaultStatus();
    $project = projectWith([$owner, $staff], ['name' => 'Átvitt projekt']);
    $project->forceFill(['status_names' => [$status->id => 'Beérkezett']])->save();

    $parent = Task::factory()->for($project)->create(['title' => 'Szülő', 'status_id' => $status->id, 'recurrence' => 'weekly']);
    $child = Task::factory()->for($project)->create(['title' => 'Gyerek', 'parent_id' => $parent->id, 'status_id' => $status->id]);
    $child->assignees()->attach($staff->id);

    $commentId = DB::table('task_comments')->insertGetId([
        'task_id' => $parent->id, 'user_id' => $staff->id, 'body' => 'Szia @Owner',
        'is_internal' => false, 'mentions' => json_encode([$owner->id]), 'created_at' => now(), 'updated_at' => now(),
    ]);
    Storage::disk('private')->put('attachments/eredeti.pdf', 'PDF-TARTALOM');
    DB::table('task_attachments')->insert([
        'task_id' => $parent->id, 'comment_id' => $commentId, 'user_id' => $staff->id, 'disk' => 'private',
        'path' => 'attachments/eredeti.pdf', 'original_name' => 'ajanlat.pdf', 'mime_type' => 'application/pdf',
        'size' => 12, 'checksum' => str_repeat('a', 64), 'is_internal' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('time_entries')->insert([
        ['task_id' => $parent->id, 'user_id' => $staff->id, 'started_at' => now()->subHour(), 'ended_at' => now(), 'duration_seconds' => 3600, 'created_at' => now(), 'updated_at' => now()],
        ['task_id' => $parent->id, 'user_id' => $staff->id, 'started_at' => now(), 'ended_at' => null, 'duration_seconds' => null, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $path = sys_get_temp_dir().'/pm-export-'.uniqid().'.zip';

    test()->artisan('app:export-projects', ['path' => $path, '--project' => [$project->id]])->assertSuccessful();

    return ['path' => $path, 'project' => $project, 'staff' => $staff, 'owner' => $owner];
}

it('exports a project without secrets and imports it as new rows', function (): void {
    ['path' => $path, 'project' => $source, 'staff' => $staff] = exportedProject();

    $zip = new ZipArchive;
    $zip->open($path);
    $manifest = (string) $zip->getFromName('manifest.json');
    $zip->close();

    expect($manifest)->not->toContain('password')
        ->and($manifest)->not->toContain('two_factor')
        ->and($manifest)->toContain($staff->email);

    $this->artisan('app:import-projects', ['path' => $path, '--force' => true])->assertSuccessful();

    $copy = Project::query()->where('name', 'Átvitt projekt')->whereKeyNot($source->id)->sole();
    $status = TaskStatus::defaultStatus();
    $parent = Task::query()->where('project_id', $copy->id)->where('title', 'Szülő')->sole();
    $child = Task::query()->where('project_id', $copy->id)->where('title', 'Gyerek')->sole();

    expect($copy->status_names)->toBe([$status->id => 'Beérkezett'])
        ->and($child->parent_id)->toBe($parent->id)
        ->and($child->assignees()->pluck('users.id')->all())->toBe([$staff->id])
        ->and($copy->members()->count())->toBe(2)
        ->and(DB::table('time_entries')->where('task_id', $parent->id)->count())->toBe(1);

    $comment = DB::table('task_comments')->where('task_id', $parent->id)->sole();
    $attachment = DB::table('task_attachments')->where('task_id', $parent->id)->sole();

    expect($attachment->comment_id)->toBe($comment->id)
        ->and($attachment->path)->not->toBe('attachments/eredeti.pdf')
        ->and(Storage::disk('private')->get($attachment->path))->toBe('PDF-TARTALOM');

    // Az eredeti projekt változatlan.
    expect(Task::query()->where('project_id', $source->id)->count())->toBe(2);

    @unlink($path);
});

it('changes nothing in dry-run mode', function (): void {
    ['path' => $path] = exportedProject();
    $before = [Project::query()->count(), Task::query()->count(), count(Storage::disk('private')->allFiles())];

    $this->artisan('app:import-projects', ['path' => $path, '--dry-run' => true])
        ->expectsOutputToContain('PRÓBAFUTTATÁS')
        ->assertSuccessful();

    expect([Project::query()->count(), Task::query()->count(), count(Storage::disk('private')->allFiles())])->toBe($before);

    @unlink($path);
});

it('maps unknown users to the fallback, a --map target or new accounts', function (): void {
    ['path' => $path, 'staff' => $staff, 'owner' => $owner] = exportedProject();
    $sourceEmail = $staff->email;
    $staff->forceFill(['email' => 'mas-cim@example.com'])->save();

    // Alapból a főadminhoz kerül.
    $this->artisan('app:import-projects', ['path' => $path, '--force' => true])->assertSuccessful();
    $latest = Project::query()->latest('id')->firstOrFail();
    $child = Task::query()->where('project_id', $latest->id)->where('title', 'Gyerek')->sole();
    expect($child->assignees()->pluck('users.id')->all())->toBe([$owner->id]);

    // --map: a megadott fiókhoz.
    $this->artisan('app:import-projects', ['path' => $path, '--force' => true, '--map' => [$sourceEmail.'=mas-cim@example.com']])->assertSuccessful();
    $latest = Project::query()->latest('id')->firstOrFail();
    $child = Task::query()->where('project_id', $latest->id)->where('title', 'Gyerek')->sole();
    expect($child->assignees()->pluck('users.id')->all())->toBe([$staff->id]);

    // --create-users: új fiók jön létre.
    $this->artisan('app:import-projects', ['path' => $path, '--force' => true, '--create-users' => true])->assertSuccessful();
    $created = User::query()->where('email', $sourceEmail)->sole();
    expect($created->isAdmin())->toBeFalse()
        ->and($created->email_verified_at)->toBeNull();

    @unlink($path);
});

it('refuses to import when the target has no users or the file is not an export', function (): void {
    ['path' => $path] = exportedProject();
    $bogus = sys_get_temp_dir().'/pm-bogus-'.uniqid().'.zip';
    $zip = new ZipArchive;
    $zip->open($bogus, ZipArchive::CREATE);
    $zip->addFromString('manifest.json', '{"format":"valami-mas"}');
    $zip->close();

    $this->artisan('app:import-projects', ['path' => $bogus, '--force' => true])->assertFailed();
    $this->artisan('app:import-projects', ['path' => $path, '--force' => true, '--fallback' => 'nincs@example.com'])->assertFailed();

    @unlink($path);
    @unlink($bogus);
});

it('never grants admin rights or unknown columns from a tampered package', function (): void {
    ['path' => $path] = exportedProject();

    $zip = new ZipArchive;
    $zip->open($path);
    $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
    $manifest['users'][] = ['id' => 999999, 'name' => 'Betolakodo', 'email' => 'betolakodo@example.com', 'role' => 'admin'];
    $manifest['tables']['task_user'][] = ['id' => 999999, 'task_id' => $manifest['tables']['tasks'][0]['id'], 'user_id' => 999999];
    $manifest['tables']['projects'][0]['deleted_at'] = null;
    $manifest['tables']['projects'][0]['id_hack'] = 1;
    $manifest['tables']['tasks'][0]['deleted_at'] = '2026-01-01 00:00:00';
    $zip->addFromString('manifest.json', json_encode($manifest));
    $zip->close();

    $this->artisan('app:import-projects', ['path' => $path, '--force' => true, '--create-users' => true])->assertSuccessful();

    $intruder = User::query()->where('email', 'betolakodo@example.com')->sole();
    expect($intruder->isAdmin())->toBeFalse()
        ->and(Task::withTrashed()->whereNotNull('deleted_at')->count())->toBe(0);

    @unlink($path);
});
