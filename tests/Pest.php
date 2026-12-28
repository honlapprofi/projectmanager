<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Felhasználó a megadott szerepkörrel, beállított kétlépcsős azonosítással
 * (a 2FA-kötelezettség így nem irányítja át a kéréseket).
 */
function userWithRole(string $role = 'staff', array $attributes = []): User
{
    return User::factory()->{$role}()->withTwoFactor()->create($attributes);
}

function admin(array $attributes = []): User
{
    return userWithRole('admin', $attributes);
}

function staff(array $attributes = []): User
{
    return userWithRole('staff', $attributes);
}

function client(array $attributes = []): User
{
    return userWithRole('client', $attributes);
}

/**
 * Projekt a megadott tagokkal (az első tag a felelős, ha nincs más megadva).
 *
 * @param  list<User>  $members
 */
function projectWith(array $members, array $attributes = []): Project
{
    $project = Project::factory()->create($attributes + ['owner_id' => $members[0]->id ?? null]);
    $project->members()->sync(collect($members)->pluck('id')->all());

    return $project;
}

/**
 * Érvényes honeypot mezők (üres csapda + régebben kiadott időbélyeg).
 *
 * @return array<string, string>
 */
function honeypot(int $secondsAgo = 10): array
{
    return [
        (string) config('projectmanager.honeypot.field') => '',
        (string) config('projectmanager.honeypot.time_field') => Crypt::encryptString((string) (microtime(true) - $secondsAgo)),
    ];
}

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

function taskPayload(array $overrides = []): array
{
    return $overrides + [
        'title' => 'Arculati kézikönyv átnézése',
        'description' => 'Színek, betűtípusok',
        'status_id' => TaskStatus::defaultStatus()->id,
        'priority' => 'high',
        'start_date' => null,
        'due_date' => '2026-12-20',
        'assignee_ids' => [],
        'parent_id' => null,
    ];
}
