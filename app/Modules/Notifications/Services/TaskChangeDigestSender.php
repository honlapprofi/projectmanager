<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Models\TaskChangeDigest;
use App\Modules\Notifications\Notifications\TaskChangesDigest;
use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Az esedékes feladatváltozás-összefoglalók azonnali (sor nélküli) kiküldése.
 * Minden gyűjtősort zárolva "lefoglalunk", így két párhuzamos kérés sem
 * küldheti ki kétszer ugyanazt.
 */
final readonly class TaskChangeDigestSender
{
    public function __construct(private ActivityLogger $activity) {}

    public function hasDue(): bool
    {
        return TaskChangeDigest::query()
            ->whereNotNull('send_after')
            ->where('send_after', '<=', now())
            ->exists();
    }

    /**
     * @return int az elküldött levelek száma
     */
    public function flushDue(int $limit = 25): int
    {
        $ids = TaskChangeDigest::query()
            ->whereNotNull('send_after')
            ->where('send_after', '<=', now())
            ->orderBy('send_after')
            ->limit($limit)
            ->pluck('id');

        $sent = 0;

        foreach ($ids as $id) {
            if ($this->sendOne(Cast::int($id))) {
                $sent++;
            }
        }

        return $sent;
    }

    private function sendOne(int $id): bool
    {
        /** @var array{0: int, 1: int, 2: list<array<string, mixed>>}|null $claimed */
        $claimed = DB::transaction(static function () use ($id): ?array {
            $digest = TaskChangeDigest::query()->whereKey($id)->lockForUpdate()->first();

            if ($digest === null || $digest->send_after === null || $digest->send_after->isFuture()) {
                return null;
            }

            $entries = $digest->entries ?? [];
            $digest->forceFill(['entries' => null, 'send_after' => null, 'last_sent_at' => now()])->save();

            return $entries === [] ? null : [$digest->user_id, $digest->project_id, $entries];
        });

        if ($claimed === null) {
            return false;
        }

        [$userId, $projectId, $entries] = $claimed;
        $user = User::query()->active()->find($userId);
        $project = Project::query()->find($projectId);

        if ($user === null || $project === null) {
            return false;
        }

        // A szerepkör azóta változhatott: ügyfél belső hozzászólásról nem kap hírt.
        if ($user->isClient()) {
            $entries = array_values(array_filter($entries, static fn (array $entry): bool => ($entry['internal'] ?? false) !== true));
        }

        if ($entries === []) {
            return false;
        }

        try {
            $user->notifyNow(new TaskChangesDigest($project->id, $project->name, $entries));
        } catch (Throwable $exception) {
            Log::warning('Feladatváltozás-értesítő küldése sikertelen.', [
                'user_id' => $user->id,
                'project_id' => $project->id,
                'exception' => $exception->getMessage(),
            ]);
            $this->activity->log('notification.task_changes_failed', $user, ['project_id' => $project->id]);

            return false;
        }

        return true;
    }
}
