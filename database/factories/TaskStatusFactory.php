<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskStatus>
 */
final class TaskStatusFactory extends Factory
{
    protected $model = TaskStatus::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'color' => fake()->hexColor(),
            'position' => fake()->numberBetween(1, 100),
            'is_default' => false,
            'is_completed' => false,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['is_completed' => true]);
    }

    public function default(): static
    {
        return $this->state(fn (): array => ['is_default' => true]);
    }
}
