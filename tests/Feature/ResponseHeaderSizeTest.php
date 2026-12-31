<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;

/*
 * Az eles LiteSpeed szerver 503-at ad, ha egy valaszfejlec tul hosszu (kb. 8 KB).
 * A Vite elotoltesi listaja (Link fejlec) a projekt oldalon ezt lepte tul.
 */
it('keeps every response header small on a full page load of a project', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    Task::factory()->for($project)->create();

    $response = $this->actingAs($admin)->get(route('projects.show', $project))->assertOk();

    $longest = 0;
    foreach ($response->headers->all() as $name => $values) {
        foreach ($values as $value) {
            $longest = max($longest, strlen($name.': '.$value));
        }
    }

    expect($longest)->toBeLessThan(4096)
        // Az elotoltes a HTML-ben megmarad.
        ->and($response->getContent())->toContain('rel="modulepreload"');
});
