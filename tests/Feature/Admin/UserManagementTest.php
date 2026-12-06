<?php

declare(strict_types=1);

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Modules\Users\Notifications\AccountSetupNotification;
use Illuminate\Support\Facades\Notification;

it('is only available to admins', function (string $role): void {
    $this->actingAs(userWithRole($role))->get(route('admin.users.index'))->assertForbidden();
})->with(['staff', 'client']);

it('lists users for admins', function (): void {
    $admin = admin();
    staff(['name' => 'Kiss Anna']);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'Kiss']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/users/Index')->has('users.data', 1));
});

it('creates a user and sends an account setup link when no password is given', function (): void {
    Notification::fake();

    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'Új Munkatárs',
        'email' => 'uj@example.com',
        'role' => RoleSlug::Staff->value,
        'password' => '',
        'password_confirmation' => '',
    ])->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('email', 'uj@example.com')->firstOrFail();

    expect($user->role->slug)->toBe(RoleSlug::Staff)
        ->and($user->is_active)->toBeTrue();
    Notification::assertSentTo($user, AccountSetupNotification::class);
});

it('creates a user with a given password without sending an invitation', function (): void {
    Notification::fake();

    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'Ügyfél Kft.',
        'email' => 'ugyfel@example.com',
        'role' => RoleSlug::Client->value,
        'password' => 'Ugyfel-Jelszo-2026!',
        'password_confirmation' => 'Ugyfel-Jelszo-2026!',
        'send_invitation' => false,
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'ugyfel@example.com')->firstOrFail();

    expect(Hash::check('Ugyfel-Jelszo-2026!', $user->password))->toBeTrue();
    Notification::assertNothingSent();
});

it('validates unique emails and the password policy', function (): void {
    $existing = staff();

    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'Teszt',
        'email' => $existing->email,
        'role' => 'staff',
        'password' => 'weak',
        'password_confirmation' => 'weak',
    ])->assertSessionHasErrors(['email', 'password']);
});

it('updates role and status of another user', function (): void {
    $user = staff();

    $this->actingAs(admin())->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'role' => 'client',
        'is_active' => false,
    ])->assertRedirect(route('admin.users.index'));

    $user->refresh();
    expect($user->role->slug)->toBe(RoleSlug::Client)->and($user->is_active)->toBeFalse();
});

it('does not let admins demote or deactivate themselves', function (): void {
    $admin = admin();

    $this->actingAs($admin)->put(route('admin.users.update', $admin), [
        'name' => 'Új Név',
        'email' => $admin->email,
        'role' => 'client',
        'is_active' => false,
    ])->assertRedirect();

    $admin->refresh();
    expect($admin->name)->toBe('Új Név')
        ->and($admin->role->slug)->toBe(RoleSlug::Admin)
        ->and($admin->is_active)->toBeTrue();
});

it('soft deletes users but not the current admin', function (): void {
    $admin = admin();
    $user = staff();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect();
    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();

    $this->assertSoftDeleted($user);
    $this->assertNotSoftDeleted($admin);
});

it('resends the invitation', function (): void {
    Notification::fake();
    $user = staff();

    $this->actingAs(admin())->post(route('admin.users.invitation', $user))->assertRedirect();

    Notification::assertSentTo($user, AccountSetupNotification::class);
});

it('requires password confirmation to reset two factor', function (): void {
    $user = staff();

    $this->actingAs(admin())->post(route('admin.users.reset-two-factor', $user))
        ->assertRedirect(route('password.confirm'));

    $this->actingAs(admin())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.users.reset-two-factor', $user))
        ->assertRedirect();

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('creates the first admin from the command line', function (): void {
    $label = 'Jelszó (min. '.config('projectmanager.password.min_length').' karakter, kis- és nagybetű, szám, jel)';

    $this->artisan('app:create-admin', ['--name' => 'Rendszergazda', '--email' => 'root@example.com'])
        ->expectsQuestion($label, 'Rendszer-Gazda-2026!')
        ->assertSuccessful();

    expect(User::query()->where('email', 'root@example.com')->firstOrFail()->isAdmin())->toBeTrue();
});
