<?php

declare(strict_types=1);

use App\Modules\Tasks\Enums\TaskPriority;

it('orders priorities by weight', function (): void {
    expect(array_map(static fn (TaskPriority $p): string => $p->value, TaskPriority::cases()))
        ->toBe(['low', 'normal', 'high', 'urgent']);
});
