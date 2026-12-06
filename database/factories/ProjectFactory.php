<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Projects\Models\Project;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
final class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-1 month', '+1 month');

        return [
            'workspace_id' => Workspace::factory(),
            'name' => rtrim(fake()->sentence(3), '.'),
            'description' => fake()->optional()->paragraph(),
            'color' => fake()->hexColor(),
            'start_date' => $start->format('Y-m-d'),
            'due_date' => (clone $start)->modify('+'.fake()->numberBetween(7, 90).' days')->format('Y-m-d'),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['archived_at' => now()]);
    }
}
