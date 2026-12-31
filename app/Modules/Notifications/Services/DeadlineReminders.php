<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Notifications\Notifications\DeadlineReminder;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reggeli emlekezteto a felelosoknek a lejart, a mai es a holnapi feladataikrol.
 * Naponta es szemelyenkent legfeljebb egy level; ha nincs mirol, nem megy semmi.
 */
final readonly class DeadlineReminders
{
    /**
     * @return int az elkuldott levelek szama
     */
    public function send(): int
    {
        if (! config()->boolean('projectmanager.deadline_reminder.enabled')) {
            return 0;
        }

        $today = CarbonImmutable::now(config()->string('projectmanager.display_timezone'));

        return User::query()->active()->get()
            ->filter(static fn (User $user): bool => in_array(NotificationCategory::Deadline, NotificationCategory::availableTo($user), true)
                && $user->wantsMail(NotificationCategory::Deadline))
            ->filter(fn (User $user): bool => $this->remind($user, $today))
            ->count();
    }

    private function remind(User $user, CarbonImmutable $today): bool
    {
        // Elobb lefoglaljuk a napot, igy parhuzamos futas sem kuld kettot.
        if (! $this->claim($user, $today->toDateString())) {
            return false;
        }

        try {
            $groups = $this->groups($user, $today);

            if ($groups === []) {
                return false;
            }

            $user->notifyNow(new DeadlineReminder($groups));

            return true;
        } catch (Throwable $exception) {
            // A kovetkezo futas ujraprobalja.
            User::query()->whereKey($user->id)->toBase()->update(['deadline_reminded_on' => null]);
            Log::warning('Hatarido-emlekezteto kuldese sikertelen.', ['user_id' => $user->id, 'exception' => $exception->getMessage()]);

            return false;
        }
    }

    private function claim(User $user, string $date): bool
    {
        return User::query()
            ->whereKey($user->id)
            ->where(static fn (Builder $q) => $q->whereNull('deadline_reminded_on')->orWhere('deadline_reminded_on', '<', $date))
            ->toBase()
            ->update(['deadline_reminded_on' => $date]) === 1;
    }

    /**
     * @return array<string, list<array{title: string, project: string, due: string}>>
     */
    private function groups(User $user, CarbonImmutable $today): array
    {
        $date = $today->toDateString();
        $groups = [];

        $tasks = Task::query()
            ->visibleTo($user)
            ->open()
            ->assignedTo($user)
            ->whereHas('project', static fn (Builder $q) => $q->whereNull('archived_at'))
            ->where('due_date', '<=', $today->addDay()->toDateString())
            ->with('project')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        foreach ($tasks as $task) {
            $due = (string) $task->due_date?->toDateString();
            $group = match (true) {
                $due < $date => 'overdue',
                $due === $date => 'today',
                default => 'tomorrow',
            };
            $groups[$group][] = ['title' => $task->title, 'project' => $task->project->name, 'due' => (string) $task->due_date?->format('Y. m. d.')];
        }

        return $groups;
    }
}
