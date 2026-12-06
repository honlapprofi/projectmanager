<?php

declare(strict_types=1);

use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\MailSettings;
use Illuminate\Support\Facades\DB;

$valid = [
    'host' => 'mail.example.hu',
    'port' => 465,
    'encryption' => 'ssl',
    'username' => 'noreply@example.hu',
    'password' => 'titkos-smtp-jelszo',
    'from_address' => 'noreply@example.hu',
    'from_name' => 'Projektkezelő',
];

it('saves smtp settings encrypted and never exposes the password', function () use ($valid): void {
    $admin = admin();

    $this->actingAs($admin)->put(route('admin.settings.mail.update'), $valid)->assertSessionHasNoErrors();

    $raw = (string) DB::table('settings')->where('key', 'mail.password')->value('value');
    expect($raw)->not->toContain('titkos-smtp-jelszo');

    $this->actingAs($admin)->get(route('admin.settings.mail.edit'))
        ->assertInertia(fn ($page) => $page
            ->where('settings.host', 'mail.example.hu')
            ->where('settings.has_password', true)
            ->missing('settings.password'));
});

it('keeps the stored password when the field is left empty', function () use ($valid): void {
    $admin = admin();
    $this->actingAs($admin)->put(route('admin.settings.mail.update'), $valid);
    $this->actingAs($admin)->put(route('admin.settings.mail.update'), ['password' => ''] + $valid);

    expect(Setting::query()->where('key', 'mail.password')->firstOrFail()->value)->toBe('titkos-smtp-jelszo');
});

it('applies the stored settings to the mailer', function () use ($valid): void {
    $this->actingAs(admin())->put(route('admin.settings.mail.update'), $valid);

    app(MailSettings::class)->apply();

    expect(config('mail.mailers.smtp.host'))->toBe('mail.example.hu')
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtps')
        ->and(config('mail.from.address'))->toBe('noreply@example.hu');
});

it('validates the host', function () use ($valid): void {
    $this->actingAs(admin())->put(route('admin.settings.mail.update'), ['host' => 'mail.example.hu; rm -rf /'] + $valid)
        ->assertSessionHasErrors('host');
});

it('is forbidden for non admins', function () use ($valid): void {
    $this->actingAs(staff())->put(route('admin.settings.mail.update'), $valid)->assertForbidden();
});
