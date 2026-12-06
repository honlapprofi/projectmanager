<?php

declare(strict_types=1);

use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Users\Models\User;

it('renders the login page with honeypot data', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/Login')
            ->where('honeypot.enabled', true)
            ->has('honeypot.token'));
});

it('does not offer public registration', function (): void {
    expect(Route::has('register'))->toBeFalse();
    $this->get('/register')->assertNotFound();
});

it('logs in an active user and redirects to the two factor challenge', function (): void {
    $user = staff();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + honeypot())
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
});

it('logs in a user without two factor and sends them to the security page', function (): void {
    $user = User::factory()->staff()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + honeypot())
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    $this->get(route('dashboard'))->assertRedirect(route('security.edit'));
    $this->get(route('security.edit'))->assertOk();
});

it('rejects a wrong password', function (): void {
    $user = staff();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'] + honeypot())
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(ActivityLog::query()->where('event', 'auth.failed')->exists())->toBeTrue();
});

it('rejects inactive users even with a correct password', function (): void {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + honeypot())
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out an already signed in user who was deactivated', function (): void {
    $user = staff();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('blocks a filled honeypot field', function (): void {
    $user = staff();
    $data = ['email' => $user->email, 'password' => 'password'] + honeypot();
    $data[(string) config('projectmanager.honeypot.field')] = 'https://spam.example';

    $this->post(route('login.store'), $data)->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(ActivityLog::query()->where('event', 'security.honeypot_triggered')->exists())->toBeTrue();
});

it('blocks forms submitted too fast', function (): void {
    $user = staff();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + honeypot(0))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('blocks a forged timestamp', function (): void {
    $user = staff();
    $data = ['email' => $user->email, 'password' => 'password'] + honeypot();
    $data[(string) config('projectmanager.honeypot.time_field')] = (string) (time() - 100);

    $this->post(route('login.store'), $data)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('rate limits repeated login attempts', function (): void {
    $user = staff();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'] + honeypot());
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'] + honeypot())
        ->assertTooManyRequests();
});

it('records the last login time', function (): void {
    $user = User::factory()->staff()->create(['last_login_at' => null]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + honeypot());

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('logs users out', function (): void {
    $this->actingAs(staff())->post(route('logout'))->assertRedirect();
    $this->assertGuest();
});

it('stores passwords with argon2id', function (): void {
    $user = staff();

    expect(password_get_info($user->password)['algoName'])->toBe('argon2id');
});
