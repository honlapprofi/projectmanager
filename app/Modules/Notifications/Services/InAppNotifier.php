<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ertesites a feluleten (harang). Az e-mail beallitasoktol fuggetlenul mindig megjelenik.
 */
final class InAppNotifier
{
    /**
     * @param  iterable<User>  $users
     * @param  array<string, mixed>  $data
     */
    public function send(iterable $users, NotificationCategory $category, array $data): void
    {
        $rows = [];
        $now = now();
        $json = json_encode(['type' => $category->value, ...$data], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach ($users as $user) {
            $rows[] = [
                'id' => (string) Str::orderedUuid(),
                'type' => 'in_app',
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->id,
                'data' => $json,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('notifications')->insert($rows);
        }
    }
}
