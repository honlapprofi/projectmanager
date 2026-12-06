<?php

declare(strict_types=1);

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('renders the forgot password page', function (): void {
    $this->get(route('password.request'))->assertOk();
});

it('sends a reset link to active users', function (): void {
    Notification::fake();
    $user = staff();

    $this->post(route('password.email'), ['email' => $user->email] + honeypot())->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('does not reveal whether an email exists', function (): void {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'nobody@example.com'] + honeypot())
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

it('resets the password with a valid token', function (): void {
    Notification::fake();
    $user = staff();

    $this->post(route('password.email'), ['email' => $user->email] + honeypot());

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'Uj-Jelszo-2026!',
            'password_confirmation' => 'Uj-Jelszo-2026!',
        ] + honeypot())->assertSessionHasNoErrors()->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('Uj-Jelszo-2026!', $user->fresh()->password))->toBeTrue();
});

it('enforces the password policy on reset', function (): void {
    Notification::fake();
    $user = staff();

    $this->post(route('password.email'), ['email' => $user->email] + honeypot());

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ] + honeypot())->assertSessionHasErrors('password');

        return true;
    });
});
