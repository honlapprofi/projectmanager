<?php

declare(strict_types=1);

use App\Modules\Users\Actions\SendAccountSetupLink;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Password;

function setupToken(User $user): string
{
    return Password::broker(SendAccountSetupLink::BROKER)->createToken($user);
}

it('renders the account setup page', function (): void {
    $user = User::factory()->staff()->create();

    $this->get(route('account-setup.show', ['token' => setupToken($user), 'email' => $user->email]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/AccountSetup')->where('email', $user->email));
});

it('sets the first password with a valid invitation token', function (): void {
    $user = User::factory()->staff()->create();

    $this->post(route('account-setup.store'), [
        'token' => setupToken($user),
        'email' => $user->email,
        'password' => 'Elso-Jelszo-2026!',
        'password_confirmation' => 'Elso-Jelszo-2026!',
    ] + honeypot())->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(Hash::check('Elso-Jelszo-2026!', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid token', function (): void {
    $user = User::factory()->staff()->create();

    $this->post(route('account-setup.store'), [
        'token' => 'invalid',
        'email' => $user->email,
        'password' => 'Elso-Jelszo-2026!',
        'password_confirmation' => 'Elso-Jelszo-2026!',
    ] + honeypot())->assertSessionHasErrors('email');
});

it('does not accept password reset tokens as invitations', function (): void {
    $user = User::factory()->staff()->create();
    $resetToken = Password::broker('users')->createToken($user);

    $this->post(route('account-setup.store'), [
        'token' => $resetToken,
        'email' => $user->email,
        'password' => 'Elso-Jelszo-2026!',
        'password_confirmation' => 'Elso-Jelszo-2026!',
    ] + honeypot())->assertSessionHasErrors('email');
});
