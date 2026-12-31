<?php

declare(strict_types=1);

use App\Modules\Comments\Notifications\MentionedInComment;
use App\Modules\Notifications\Notifications\DeadlineReminder;
use App\Modules\Notifications\Notifications\TaskChangesDigest;
use Illuminate\Notifications\Notification;

/*
 * Feladatcimet ugyfel is irhat (hibabejelentes), a levelben ebbol nem lehet link vagy kep.
 */
it('never turns user text in mails into links or images', function (Closure $make): void {
    /** @var Notification $notification */
    $notification = $make('[Belepes](https://rossz.example/) ![kep](https://rossz.example/x.png)');
    $html = (string) $notification->toMail(staff())->render();

    expect($html)->toContain('[Belepes](https://rossz.example/)')
        ->not->toContain('href="https://rossz.example')
        ->not->toContain('src="https://rossz.example');
})->with([
    'emlekezteto' => [fn (string $title) => new DeadlineReminder(['today' => [['title' => $title, 'project' => 'P', 'due' => '2027. 01. 13.']]])],
    'valtozasok' => [fn (string $title) => new TaskChangesDigest(1, 'P', [['task_id' => 1, 'task_title' => $title, 'type' => 'created', 'actor' => 'A']])],
    'megemlites' => [fn (string $title) => new MentionedInComment(1, 1, $title, 'A', false)],
]);

it('still renders the group headings of the reminder in bold', function (): void {
    $html = (string) (new DeadlineReminder(['today' => [['title' => 'T', 'project' => 'P', 'due' => '2027. 01. 13.']]]))->toMail(staff())->render();

    expect($html)->toMatch('/<strong[^>]*>Ma esedékes \(1\)<\/strong>/');
});
