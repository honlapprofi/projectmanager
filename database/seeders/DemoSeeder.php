<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Bemutató adatok HELYI fejlesztéshez: php artisan db:seed --class=DemoSeeder
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('A bemutató adatok éles környezetben nem tölthetők be.');
        }

        $this->call(DatabaseSeeder::class);

        $admin = User::query()->whereHas('role', fn ($q) => $q->where('slug', 'admin'))->first()
            ?? User::factory()->admin()->create(['name' => 'Admin Felhasználó', 'email' => 'admin@projectmanager.local']);

        $staff = User::factory()->staff()->count(3)->create();
        $client = User::factory()->client()->create(['name' => 'Ügyfél Kft.', 'email' => 'ugyfel@projectmanager.local']);

        $statuses = TaskStatus::query()->ordered()->get();

        foreach (['Ügyfélprojektek', 'Belső fejlesztés'] as $index => $name) {
            $workspace = Workspace::factory()->create(['name' => $name]);

            Project::factory()->count(3)->for($workspace)->create(['owner_id' => $staff[$index]->id])
                ->each(function (Project $project) use ($admin, $staff, $client, $statuses, $index): void {
                    $members = collect([$admin->id, ...$staff->pluck('id')->all()]);

                    if ($index === 0) {
                        $members->push($client->id);
                    }

                    $project->members()->sync($members->all());

                    Task::factory()->count(8)->for($project)->create([
                        'status_id' => fn () => $statuses->random()->id,
                        'priority' => fn () => fake()->randomElement(TaskPriority::cases()),
                    ])->each(function (Task $task) use ($staff, $statuses): void {
                        $task->assignees()->sync($staff->random(fake()->numberBetween(1, 2))->pluck('id')->all());

                        if ($statuses->firstWhere('id', $task->status_id)?->is_completed) {
                            $task->forceFill(['completed_at' => now()])->save();
                        }
                    });
                });
        }
    }
}
