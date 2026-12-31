<?php

declare(strict_types=1);

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Modules\Users\Notifications\AccountSetupNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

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

it('frees the email of a deleted user for new and existing accounts', function (string $way): void {
    $admin = admin();
    $deleted = staff(['email' => 'anna@example.com']);
    $other = staff();
    $this->actingAs($admin)->delete(route('admin.users.destroy', $deleted))->assertRedirect();

    match ($way) {
        'create' => $this->post(route('admin.users.store'), [
            'name' => 'Anna', 'email' => 'Anna@example.com', 'role' => 'staff',
            'password' => 'Uj-Jelszo-2026!x', 'password_confirmation' => 'Uj-Jelszo-2026!x', 'send_invitation' => false,
        ])->assertSessionHasNoErrors(),
        'update' => $this->put(route('admin.users.update', $other), [
            'name' => 'Anna', 'email' => 'anna@example.com', 'role' => 'staff', 'is_active' => true,
        ])->assertSessionHasNoErrors(),
        'command' => $this->artisan('app:create-admin', ['--name' => 'Anna', '--email' => 'anna@example.com'])
            ->expectsQuestion('Jelszó (min. '.config('projectmanager.password.min_length').' karakter, kis- és nagybetű, szám, jel)', 'Uj-Jelszo-2026!x')
            ->assertSuccessful(),
    };

    expect(User::query()->where('email', 'anna@example.com')->sole()->id)->not->toBe($deleted->id)
        ->and(User::onlyTrashed()->sole()->email)->toBe('anna@example.com');
})->with(['create', 'update', 'command']);

it('still allows only one live account per email in the database', function (): void {
    staff(['email' => 'anna@example.com']);

    expect(fn () => staff(['email' => 'ANNA@example.com']))->toThrow(UniqueConstraintViolationException::class);
});

it('drops the pending password links of a deleted user', function (): void {
    $user = staff();
    Password::broker('users')->createToken($user);
    Password::broker('invitations')->createToken($user);

    $this->actingAs(admin())->delete(route('admin.users.destroy', $user))->assertRedirect();

    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    $this->assertDatabaseMissing('account_setup_tokens', ['email' => $user->email]);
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

it('protects the owner account from other admins', function (): void {
    $owner = admin(['is_owner' => true]);
    $other = admin();

    $this->actingAs($other)->get(route('admin.users.edit', $owner))->assertForbidden();
    $this->actingAs($other)->put(route('admin.users.update', $owner), [
        'name' => 'X', 'email' => 'x@example.com', 'role' => 'client', 'is_active' => false,
    ])->assertForbidden();
    $this->actingAs($other)->delete(route('admin.users.destroy', $owner))->assertForbidden();
    $this->actingAs($other)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.users.reset-two-factor', $owner))->assertForbidden();

    $owner->refresh();
    expect($owner->isOwner())->toBeTrue()->and($owner->is_active)->toBeTrue();
});

it('lets the owner manage other admins but not demote themselves', function (): void {
    $owner = admin(['is_owner' => true]);
    $other = admin();

    $this->actingAs($owner)->delete(route('admin.users.destroy', $other))->assertRedirect();
    $this->assertSoftDeleted($other);

    $this->actingAs($owner)->put(route('admin.users.update', $owner), [
        'name' => 'Főnök', 'email' => $owner->email, 'role' => 'staff', 'is_active' => false,
    ])->assertRedirect();

    expect($owner->fresh())->name->toBe('Főnök')->isOwner()->toBeTrue();
});

it('transfers ownership from the command line', function (): void {
    $old = admin(['is_owner' => true]);
    $new = admin();

    $this->artisan('app:set-owner', ['email' => $new->email])->assertSuccessful();

    expect($new->fresh()->isOwner())->toBeTrue()->and($old->fresh()->isOwner())->toBeFalse();
    $this->artisan('app:set-owner', ['email' => staff()->email])->assertFailed();
});

it('resets a password from the command line with hidden input', function (): void {
    $user = staff(['is_active' => false]);
    $label = 'Új jelszó (min. '.config('projectmanager.password.min_length').' karakter, kis- és nagybetű, szám, jel)';

    $this->artisan('app:reset-password', ['email' => strtoupper($user->email), '--activate' => true])
        ->expectsQuestion($label, 'Uj-Jelszo-2026!x')
        ->expectsQuestion('Új jelszó még egyszer', 'Uj-Jelszo-2026!x')
        ->assertSuccessful();

    $user->refresh();
    expect(Hash::check('Uj-Jelszo-2026!x', $user->password))->toBeTrue()
        ->and($user->is_active)->toBeTrue();
});

it('refuses mismatched or weak passwords and unknown e-mails', function (): void {
    $user = staff();
    $label = 'Új jelszó (min. '.config('projectmanager.password.min_length').' karakter, kis- és nagybetű, szám, jel)';
    $before = $user->password;

    $this->artisan('app:reset-password', ['email' => $user->email])
        ->expectsQuestion($label, 'Uj-Jelszo-2026!x')
        ->expectsQuestion('Új jelszó még egyszer', 'mas')
        ->assertFailed();

    $this->artisan('app:reset-password', ['email' => $user->email])
        ->expectsQuestion($label, 'gyenge')
        ->expectsQuestion('Új jelszó még egyszer', 'gyenge')
        ->assertFailed();

    $this->artisan('app:reset-password', ['email' => 'nincs@example.com'])->assertFailed();

    expect($user->fresh()->password)->toBe($before);
});
