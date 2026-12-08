<?php

declare(strict_types=1);

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Modules\Users\Notifications\AccountSetupNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mime\Email;

/*
| A meghívó (jelszóbeállító link) azonnal megy ki, nem a sorból: éles
| tárhelyen a sor csak cron mellett fut, a hiba pedig azonnal látszódjon.
*/

function useArrayMailer(): void
{
    config()->set('mail.default', 'array');
}

/**
 * @return list<Email>
 */
function sentEmails(): array
{
    /** @var ArrayTransport $transport */
    $transport = app('mail.manager')->mailer('array')->getSymfonyTransport();

    return $transport->messages()->map(fn ($message) => $message->getOriginalMessage())->values()->all();
}

it('is not a queued notification', function (): void {
    expect(new AccountSetupNotification('token'))->not->toBeInstanceOf(ShouldQueue::class);
});

it('sends the setup link immediately when creating a user, even with no queue worker', function (): void {
    Queue::fake();
    useArrayMailer();

    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'Teszt Ügyfél',
        'email' => 'teszt.ugyfel@example.com',
        'role' => RoleSlug::Client->value,
        'password' => '',
        'password_confirmation' => '',
    ])->assertRedirect(route('admin.users.index'));

    Queue::assertNothingPushed();

    $emails = sentEmails();
    expect($emails)->toHaveCount(1)
        ->and($emails[0]->getTo()[0]->getAddress())->toBe('teszt.ugyfel@example.com')
        ->and((string) $emails[0]->getHtmlBody())->toContain('/account/setup/');
});

it('sends the setup link immediately when resending it', function (): void {
    Queue::fake();
    useArrayMailer();
    $user = staff(['email' => 'ujrakuldes@example.com']);

    $this->actingAs(admin())->post(route('admin.users.invitation', $user))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    Queue::assertNothingPushed();
    expect(sentEmails())->toHaveCount(1);
});

it('keeps the new user but shows an error when the mail server refuses the invitation', function (): void {
    config()->set('mail.default', 'smtp');
    config()->set('mail.mailers.smtp.host', '127.0.0.1');
    config()->set('mail.mailers.smtp.port', 1);
    config()->set('mail.mailers.smtp.timeout', 2);

    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'Hibás Küldés',
        'email' => 'hibas@example.com',
        'role' => RoleSlug::Client->value,
        'password' => '',
        'password_confirmation' => '',
    ])->assertRedirect(route('admin.users.index'))
        ->assertInertiaFlash('toast.type', 'error');

    $user = User::query()->where('email', 'hibas@example.com')->firstOrFail();

    $this->assertDatabaseMissing('activity_logs', ['event' => 'user.invitation_sent', 'subject_id' => $user->id]);
    $this->assertDatabaseHas('activity_logs', ['event' => 'user.invitation_failed', 'subject_id' => $user->id]);
});

it('shows an error instead of success when resending fails', function (): void {
    config()->set('mail.default', 'smtp');
    config()->set('mail.mailers.smtp.host', '127.0.0.1');
    config()->set('mail.mailers.smtp.port', 1);
    config()->set('mail.mailers.smtp.timeout', 2);
    $user = staff();

    $this->actingAs(admin())->post(route('admin.users.invitation', $user))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'error');
});

it('uses the application name from the configuration in the subject', function (): void {
    useArrayMailer();
    config()->set('app.name', 'Honlap-profi Projektkezelő');
    $user = staff();

    $this->actingAs(admin())->post(route('admin.users.invitation', $user))->assertRedirect();

    expect(sentEmails()[0]->getSubject())->toBe('Elkészült a fiókja: Honlap-profi Projektkezelő');
});
