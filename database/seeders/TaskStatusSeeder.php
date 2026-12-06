<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Database\Seeder;

final class TaskStatusSeeder extends Seeder
{
    public function run(): void
    {
        if (TaskStatus::query()->exists()) {
            return;
        }

        $statuses = [
            ['name' => 'Új', 'color' => '#64748b', 'position' => 1, 'is_default' => true, 'is_completed' => false],
            ['name' => 'Folyamatban', 'color' => '#0ea5e9', 'position' => 2, 'is_default' => false, 'is_completed' => false],
            ['name' => 'Kész', 'color' => '#22c55e', 'position' => 3, 'is_default' => false, 'is_completed' => true],
        ];

        foreach ($statuses as $status) {
            TaskStatus::query()->create($status);
        }
    }
}
