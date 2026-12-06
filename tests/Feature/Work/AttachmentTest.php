<?php

declare(strict_types=1);

use App\Modules\Attachments\Actions\StoreAttachments;
use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Tasks\Models\Task;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('private');
});

it('stores uploads privately under a random name', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->post(route('tasks.attachments.store', $task), [
        'files' => [UploadedFile::fake()->create('Árajánlat 2026.pdf', 120, 'application/pdf')],
        'is_internal' => '1',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $attachment = TaskAttachment::query()->sole();
    expect($attachment->original_name)->toBe('Árajánlat 2026.pdf')
        ->and($attachment->is_internal)->toBeTrue()
        ->and($attachment->path)->toStartWith("attachments/{$task->project_id}/{$task->id}/")
        ->and($attachment->path)->not->toContain('Árajánlat')
        ->and(strlen($attachment->checksum))->toBe(64);

    Storage::disk('private')->assertExists($attachment->path);
});

it('rejects disallowed and disguised file types', function (string $name, string $content): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    // Valódi ideiglenes fájl, hogy a tartalomtípust a fileinfo állapítsa meg.
    $path = tempnam(sys_get_temp_dir(), 'att');
    file_put_contents($path, $content);
    $file = new UploadedFile($path, $name, null, null, true);

    $this->actingAs($staff)->post(route('tasks.attachments.store', $task), ['files' => [$file]])
        ->assertSessionHasErrors('files.0');

    expect(TaskAttachment::query()->count())->toBe(0);
})->with([
    'php' => ['shell.php', '<?php echo 1;'],
    'html' => ['oldal.html', '<html><script>alert(1)</script></html>'],
    'svg' => ['kep.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'php as pdf' => ['szamla.pdf', "<?php\nsystem('id');"],
    'html as png' => ['kep.png', '<html><body>x</body></html>'],
]);

it('enforces the size limit', function (): void {
    config(['projectmanager.attachments.max_kb' => 100]);
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->post(route('tasks.attachments.store', $task), [
        'files' => [UploadedFile::fake()->create('nagy.pdf', 200, 'application/pdf')],
    ])->assertSessionHasErrors('files.0');
});

it('downloads only for allowed users, always as an attachment', function (): void {
    $staff = staff();
    $client = client();
    $task = Task::factory()->for(projectWith([$staff, $client]))->create();
    [$internal] = app(StoreAttachments::class)->handle($staff, $task, [UploadedFile::fake()->create('belso.pdf', 10, 'application/pdf')], true);
    [$public] = app(StoreAttachments::class)->handle($staff, $task, [UploadedFile::fake()->create('kozos.pdf', 10, 'application/pdf')], false);

    $this->actingAs($staff)->get(route('attachments.download', $internal))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertDownload('belso.pdf');

    $this->actingAs($client)->get(route('attachments.download', $internal))->assertForbidden();
    $this->actingAs($client)->get(route('attachments.download', $public))->assertOk();
    $this->actingAs(staff())->get(route('attachments.download', $public))->assertForbidden();

    $this->actingAs($client)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page->has('attachments', 1)->where('attachments.0.name', 'kozos.pdf'));
});

it('forces client uploads to be visible to the client', function (): void {
    $client = client();
    $task = Task::factory()->for(projectWith([staff(), $client]))->create();

    $this->actingAs($client)->post(route('tasks.attachments.store', $task), [
        'files' => [UploadedFile::fake()->image('logo.png')],
        'is_internal' => '1',
    ])->assertSessionHasNoErrors();

    expect(TaskAttachment::query()->sole()->is_internal)->toBeFalse();
});

it('lets the uploader, project owner or admin delete and removes the file', function (): void {
    $owner = staff();
    $uploader = staff();
    $other = staff();
    $task = Task::factory()->for(projectWith([$owner, $uploader, $other]))->create();
    $store = app(StoreAttachments::class);

    [$a] = $store->handle($uploader, $task, [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')], true);
    $this->actingAs($other)->delete(route('attachments.destroy', $a))->assertForbidden();
    $this->actingAs($uploader)->delete(route('attachments.destroy', $a))->assertRedirect();
    Storage::disk('private')->assertMissing($a->path);

    [$b] = $store->handle($uploader, $task, [UploadedFile::fake()->create('b.pdf', 5, 'application/pdf')], true);
    $this->actingAs($owner)->delete(route('attachments.destroy', $b))->assertRedirect();

    expect(TaskAttachment::withTrashed()->count())->toBe(0);
});

it('blocks uploads in archived projects and for non-members', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();
    $payload = ['files' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]];

    $this->actingAs(staff())->post(route('tasks.attachments.store', $task), $payload)->assertForbidden();

    $project->forceFill(['archived_at' => now()])->save();
    $this->actingAs($staff)->post(route('tasks.attachments.store', $task), $payload)->assertForbidden();
});

it('cleans display names', function (): void {
    expect(StoreAttachments::cleanName("../../etc/pass\x00wd"))->toBe('passwd')
        ->and(StoreAttachments::cleanName('C:\\Users\\x\\doc.pdf'))->toBe('doc.pdf')
        ->and(StoreAttachments::cleanName('   '))->toBe('fajl');
});
