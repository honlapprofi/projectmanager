<?php

declare(strict_types=1);

namespace App\Modules\Activity\Services;

use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Egységes tevékenységnaplózás. A naplózás hibája soha nem törheti el az
 * üzleti műveletet: ilyenkor csak a rendszernaplóba írunk.
 */
final readonly class ActivityLogger
{
    public function __construct(private AuthFactory $auth) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $event,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
    ): void {
        try {
            $actor ??= $this->currentUser();
            // Mindig az aktuális kérést olvassuk (a naplózó tovább élhet egy kérésnél).
            $request = request();

            ActivityLog::query()->create([
                'user_id' => $actor?->id,
                'event' => $event,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'project_id' => $this->projectIdFor($subject),
                'properties' => $properties === [] ? null : $properties,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Tevékenységnapló írása sikertelen.', [
                'event' => $event,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function currentUser(): ?User
    {
        $user = $this->auth->guard()->user();

        return $user instanceof User ? $user : null;
    }

    private function projectIdFor(?Model $subject): ?int
    {
        return match (true) {
            $subject instanceof Project => $subject->id,
            $subject instanceof Task => $subject->project_id,
            default => null,
        };
    }
}
