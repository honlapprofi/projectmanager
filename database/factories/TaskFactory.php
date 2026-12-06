<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
final class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $due = fake()->boolean(80) ? fake()->dateTimeBetween('-10 days', '+30 days')->format('Y-m-d') : null;

        return [
            'project_id' => Project::factory(),
            'status_id' => static function (): int {
                $default = TaskStatus::query()->where('is_default', true)->first();

                return $default instanceof TaskStatus ? $default->id : TaskStatus::factory()->default()->create()->id;
            },
            'title' => rtrim(fake()->sentence(fake()->numberBetween(2, 6)), '.'),
            'description' => fake()->optional()->paragraph(),
            'priority' => TaskPriority::Normal,
            'start_date' => null,
            'due_date' => $due,
            'position' => fake()->numberBetween(1, 1000),
        ];
    }
}
