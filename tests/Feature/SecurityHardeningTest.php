<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('rate limits the forgot password form per IP', function (): void {
    Notification::fake();

    foreach (range(1, 10) as $i) {
        $this->post(route('password.email'), ['email' => "nobody{$i}@example.com"] + honeypot())
            ->assertStatus(302);
    }

    $this->post(route('password.email'), ['email' => 'nobody@example.com'] + honeypot())
        ->assertStatus(429);
});

it('rate limits the password reset form per IP', function (): void {
    foreach (range(1, 10) as $i) {
        $this->post(route('password.update'), [
            'token' => 'rossz-token', 'email' => 'nobody@example.com',
            'password' => 'x', 'password_confirmation' => 'x',
        ] + honeypot())->assertStatus(302);
    }

    $this->post(route('password.update'), ['token' => 'x', 'email' => 'nobody@example.com'] + honeypot())
        ->assertStatus(429);
});

it('rate limits password confirmation attempts', function (): void {
    $user = staff();

    foreach (range(1, 10) as $i) {
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'rossz-jelszo'])
            ->assertStatus(302);
    }

    $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'rossz-jelszo'])
        ->assertStatus(429);
});

it('applies the general web rate limit', function (): void {
    $user = staff();

    foreach (range(1, 240) as $i) {
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    $this->actingAs($user)->get(route('dashboard'))->assertStatus(429);
});

it('does not let a task be its own parent', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($staff)->put(route('tasks.update', $task), taskPayload(['parent_id' => $task->id]))
        ->assertSessionHasErrors('parent_id');

    expect($task->fresh()?->parent_id)->toBeNull();
});

it('does not allow a subtask as parent (no cycles, one level only)', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $parent = Task::factory()->for($project)->create();
    $child = Task::factory()->for($project)->create(['parent_id' => $parent->id]);

    // A szülőt a saját alfeladata alá tenni körkörös hivatkozás lenne.
    $this->actingAs($staff)->put(route('tasks.update', $parent), taskPayload(['parent_id' => $child->id]))
        ->assertSessionHasErrors('parent_id');

    expect($parent->fresh()?->parent_id)->toBeNull();
});

it('writes the export package readable only by its owner', function (): void {
    ['path' => $path] = exportedProject();

    expect(fileperms($path) & 0777)->toBe(0600);
});

it('cleans attachment names and drops unknown extensions on import', function (): void {
    ['path' => $path] = exportedProject();

    $zip = new ZipArchive;
    $zip->open($path);
    $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
    $manifest['tables']['task_attachments'][0]['original_name'] = "../../public/evil\x01.php";
    $zip->addFromString('manifest.json', json_encode($manifest));
    $zip->close();

    $this->artisan('app:import-projects', ['path' => $path, '--force' => true])->assertSuccessful();

    $attachment = DB::table('task_attachments')->orderByDesc('id')->first();

    expect($attachment?->original_name)->toBe('evil.php')
        ->and((string) $attachment?->path)->not->toEndWith('.php')
        ->and((string) $attachment?->path)->toStartWith('attachments/')
        ->and((string) $attachment?->path)->not->toContain('..');
});
