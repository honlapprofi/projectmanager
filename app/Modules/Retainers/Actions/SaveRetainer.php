<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Retainers\Models\Retainer;
use App\Modules\Retainers\Services\RetainerAlerts;
use Illuminate\Support\Facades\DB;

/**
 * Keret letrehozasa / modositasa a hozza tartozo projektekkel.
 */
final readonly class SaveRetainer
{
    public function __construct(
        private ActivityLogger $activity,
        private RetainerAlerts $alerts,
    ) {}

    /**
     * @param  array{name: string, monthly_minutes: int, warning_percent: int, is_active: bool, note: string|null}  $attributes
     * @param  list<int>  $projectIds
     */
    public function handle(array $attributes, array $projectIds, ?Retainer $retainer = null): Retainer
    {
        return DB::transaction(function () use ($attributes, $projectIds, $retainer): Retainer {
            $isNew = $retainer === null;
            $retainer ??= new Retainer;
            $retainer->fill($attributes);
            $limitChanged = ! $isNew && $retainer->isDirty(['monthly_minutes', 'warning_percent']);
            $retainer->save();

            Project::query()->where('retainer_id', $retainer->id)->whereNotIn('id', $projectIds)->toBase()->update(['retainer_id' => null]);
            Project::query()->whereKey($projectIds)->toBase()->update(['retainer_id' => $retainer->id]);

            if ($limitChanged) {
                $this->alerts->reset($retainer);
            }

            $this->activity->log($isNew ? 'retainer.created' : 'retainer.updated', properties: ['name' => $retainer->name]);

            return $retainer;
        });
    }
}
