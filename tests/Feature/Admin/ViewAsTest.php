<?php

declare(strict_types=1);

use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Snippets\Models\CodeSnippet;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

function owner(): User
{
    $owner = admin();
    $owner->forceFill(['is_owner' => true])->save();

    return $owner;
}

function viewAs(User $owner, User $target): void
{
    test()->actingAs($owner)->post(route('admin.users.view-as', $target))->assertRedirect(route('dashboard'));
}

it('shows the pages exactly as the other user sees them', function (): void {
    $owner = owner();
    $client = client();
    $own = projectWith([$owner, $client]);
    $foreign = projectWith([$owner]);

    viewAs($owner, $client);

    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ClientHome')
        ->where('auth.user.id', $client->id)
        ->where('auth.can.admin', false)
        ->where('viewAs.name', $client->name));
    $this->get(route('projects.show', $own))->assertOk();
    $this->get(route('projects.show', $foreign))->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('workload'))->assertForbidden();

    // A keres vegen a munkamenet a foadmine.
    expect(Auth::id())->toBe($owner->id);
});

it('is available only to the owner', function (): void {
    $owner = owner();
    $staff = staff();
    $otherAdmin = admin()->fresh();

    foreach ([$otherAdmin, $staff->fresh(), client()->fresh()] as $actor) {
        $this->actingAs($actor)->post(route('admin.users.view-as', $staff))->assertForbidden();
        expect(session('view_as_user_id'))->toBeNull();
    }

    $this->actingAs($otherAdmin)->get(route('admin.users.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('users.data', fn ($users): bool => collect($users)->every(fn ($user): bool => $user['can_view_as'] === false)));

    // Beirt munkamenet-ertek sem eleg hozza.
    $this->actingAs($otherAdmin)->withSession(['view_as_user_id' => $staff->id])->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.id', $otherAdmin->id)->where('viewAs', null));

    $this->actingAs($owner)->post(route('admin.users.view-as', $owner))->assertForbidden();
    $staff->forceFill(['is_active' => false])->save();
    $this->actingAs($owner)->post(route('admin.users.view-as', $staff))->assertForbidden();
});

it('refuses every change while viewing as someone else', function (): void {
    $owner = owner();
    $staff = staff(['name' => 'Eredeti Név']);
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create(['title' => 'Eredeti']);

    viewAs($owner, $staff);

    $this->from(route('tasks.show', $task))->post(route('projects.tasks.store', $project), taskPayload())
        ->assertStatus(303)->assertRedirect(route('tasks.show', $task));
    $this->put(route('tasks.update', $task), taskPayload())->assertStatus(303);
    $this->delete(route('tasks.destroy', $task))->assertStatus(303);
    $this->post(route('tasks.timer.start', $task))->assertStatus(303);
    $this->patch(route('profile.update'), ['name' => 'Más Név'])->assertStatus(303);
    $this->postJson(route('tasks.comments.store', $task), ['body' => 'Szia'])->assertForbidden();

    expect(Task::query()->pluck('title')->all())->toBe(['Eredeti'])
        ->and($staff->fresh()?->name)->toBe('Eredeti Név')
        ->and(DB::table('time_entries')->count())->toBe(0)
        ->and(DB::table('task_comments')->count())->toBe(0);
});

it('leaves no trace on the viewed user', function (): void {
    $owner = owner();
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();
    $id = (string) Str::uuid();
    DB::table('notifications')->insert([
        'id' => $id, 'type' => 'test', 'notifiable_type' => 'user', 'notifiable_id' => $staff->id,
        'data' => json_encode(['type' => 'task', 'task_id' => $task->id]), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $before = DB::table('users')->find($staff->id);

    viewAs($owner, $staff);
    $this->get(route('tasks.show', $task))->assertOk();
    $this->get(route('notifications.index'))->assertOk();

    expect(DB::table('notifications')->where('id', $id)->value('read_at'))->toBeNull()
        ->and(DB::table('users')->find($staff->id))->toEqual($before);

    // Ellenproba: a felhasznalo sajat megnyitasa olvasottra allitja.
    session()->flush();
    $this->actingAs($staff)->get(route('tasks.show', $task))->assertOk();
    expect(DB::table('notifications')->where('id', $id)->value('read_at'))->not->toBeNull();
});

it('keeps private snippets and security data hidden', function (): void {
    $owner = owner();
    $staff = staff();
    $snippet = new CodeSnippet(['title' => 'Titkos kód', 'code' => 'x', 'language' => 'php']);
    $snippet->user_id = $staff->id;
    $snippet->save();

    viewAs($owner, $staff);

    foreach (['snippets.index', 'security.edit'] as $route) {
        $this->withSession(['auth.password_confirmed_at' => time()])->get(route($route))
            ->assertDontSee('Titkos')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('ViewAsHidden')->where('viewAs.name', $staff->name));
    }

    foreach (['two-factor.qr-code', 'two-factor.secret-key', 'two-factor.recovery-codes'] as $route) {
        $this->getJson(route($route))->assertForbidden();
    }
});

it('blocks backup downloads and the Drive connection in another admin view', function (): void {
    $owner = owner();
    viewAs($owner, admin());

    $this->get(route('admin.backups.index'))->assertOk();
    $this->get(route('admin.backups.download', 'mentes.sql.gz'))->assertRedirect(route('dashboard'));
    $this->get(route('admin.backups.drive.connect'))->assertRedirect(route('dashboard'));
});

it('works for a user who has not set up two-factor authentication yet', function (): void {
    $owner = owner();
    $client = User::factory()->client()->create();

    viewAs($owner, $client);

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('ClientHome'));
});

it('returns to the own view with one request and logs only the start', function (): void {
    $owner = owner();
    $staff = staff();

    viewAs($owner, $staff);
    $this->get(route('dashboard'))->assertOk();
    $this->post(route('view-as.stop'))->assertRedirect(route('admin.users.index'));

    $this->get(route('admin.users.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('auth.user.id', $owner->id)->where('viewAs', null));

    $log = ActivityLog::query()->where('event', 'user.view_as')->sole();
    expect($log->user_id)->toBe($owner->id)->and($log->subject_id)->toBe($staff->id);
});

it('ends when the viewed user is suspended meanwhile', function (): void {
    $owner = owner();
    $staff = staff();

    viewAs($owner, $staff);
    $staff->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))->assertRedirect(route('admin.users.index'));
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.id', $owner->id));
});

it('keeps the session row on the owner and logs out only the owner', function (): void {
    config()->set('session.driver', 'database');
    $owner = owner();
    $staff = staff();
    $token = $staff->remember_token;

    viewAs($owner, $staff);
    $this->get(route('dashboard'))->assertOk();
    expect(DB::table('sessions')->where('user_id', $staff->id)->exists())->toBeFalse();

    $this->post(route('logout'));
    $this->assertGuest();
    expect($staff->fresh()?->remember_token)->toBe($token)
        ->and(ActivityLog::query()->where('event', 'auth.logout')->sole()->user_id)->toBe($owner->id);
});
