<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Egy címzett egy projektre vonatkozó, még ki nem küldött változásai.
 *
 * @property int $id
 * @property int $user_id
 * @property int $project_id
 * @property list<array<string, mixed>>|null $entries
 * @property CarbonImmutable|null $send_after
 * @property CarbonImmutable|null $last_sent_at
 * @property-read User|null $user
 * @property-read Project|null $project
 */
#[Fillable(['user_id', 'project_id', 'entries', 'send_after', 'last_sent_at'])]
final class TaskChangeDigest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entries' => 'array',
            'send_after' => 'immutable_datetime',
            'last_sent_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
