<?php

declare(strict_types=1);

use App\Modules\Users\Models\User;

it('forces every user to set up two factor by default', function (string $role): void {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('security.edit'));
    $this->actingAs($user)->get(route('projects.index'))->assertRedirect(route('security.edit'));
})->with(['admin', 'staff', 'client']);

it('lets users with two factor through', function (): void {
    $this->actingAs(staff())->get(route('dashboard'))->assertOk();
});

it('only forces admins in admins mode', function (): void {
    config(['projectmanager.require_two_factor' => 'admins']);

    $this->actingAs(User::factory()->staff()->create())->get(route('dashboard'))->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

it('can be turned off', function (): void {
    config(['projectmanager.require_two_factor' => 'none']);

    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertOk();
});

it('tells the security page that two factor is required', function (): void {
    $this->actingAs(User::factory()->staff()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn ($page) => $page->component('settings/Security')->where('twoFactorRequired', true));
});
