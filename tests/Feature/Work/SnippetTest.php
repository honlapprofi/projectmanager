<?php

declare(strict_types=1);

use App\Modules\Snippets\Models\CodeSnippet;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string, mixed> */
function snippetPayload(array $overrides = []): array
{
    return [
        'title' => 'Laravel cache ürítés',
        'language' => 'bash',
        'folder' => 'Laravel',
        'description' => 'Deploy után.',
        'code' => "php artisan optimize:clear\r\nphp artisan optimize",
        'is_pinned' => false,
        ...$overrides,
    ];
}

it('lets a team member save and list their own snippets only', function (): void {
    $me = staff();
    $other = staff();

    $this->actingAs($me)->post(route('snippets.store'), snippetPayload())->assertRedirect();
    CodeSnippet::query()->forceCreate([...snippetPayload(['title' => 'Más kódja']), 'user_id' => $other->id]);

    $snippet = CodeSnippet::query()->where('user_id', $me->id)->sole();
    expect($snippet->code)->toBe("php artisan optimize:clear\nphp artisan optimize")
        ->and($snippet->folder)->toBe('Laravel');

    $this->actingAs($me)->get(route('snippets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('snippets/Index')
            ->has('snippets', 1)
            ->where('snippets.0.title', 'Laravel cache ürítés')
            ->where('snippets.0.language_label', 'Bash / Shell')
            ->has('languages'));
});

it('keeps snippets private between users', function (): void {
    $owner = staff();
    $snippet = CodeSnippet::query()->forceCreate([...snippetPayload(), 'user_id' => $owner->id]);
    $intruder = admin();

    $this->actingAs($intruder)->put(route('snippets.update', $snippet), snippetPayload(['title' => 'Feltört']))->assertForbidden();
    $this->actingAs($intruder)->patch(route('snippets.pin', $snippet))->assertForbidden();
    $this->actingAs($intruder)->delete(route('snippets.destroy', $snippet))->assertForbidden();

    expect($snippet->fresh()?->title)->toBe('Laravel cache ürítés');
});

it('does not give clients access to the code store', function (): void {
    $client = client();

    $this->actingAs($client)->get(route('snippets.index'))->assertForbidden();
    $this->actingAs($client)->post(route('snippets.store'), snippetPayload())->assertForbidden();

    expect(CodeSnippet::query()->count())->toBe(0);
});

it('validates the language, the title and the code', function (): void {
    $this->actingAs(staff())
        ->post(route('snippets.store'), snippetPayload(['language' => 'brainfuck', 'title' => '', 'code' => '']))
        ->assertSessionHasErrors(['language', 'title', 'code']);

    expect(CodeSnippet::query()->count())->toBe(0);
});

it('updates, pins and deletes the owner snippet', function (): void {
    $me = staff();
    $snippet = CodeSnippet::query()->forceCreate([...snippetPayload(), 'user_id' => $me->id]);

    $this->actingAs($me)->put(route('snippets.update', $snippet), snippetPayload(['title' => 'Új név', 'folder' => '', 'language' => 'php']))->assertRedirect();
    $snippet->refresh();
    expect($snippet->title)->toBe('Új név')
        ->and($snippet->folder)->toBeNull()
        ->and($snippet->language->value)->toBe('php');

    $this->actingAs($me)->patch(route('snippets.pin', $snippet))->assertRedirect();
    expect($snippet->fresh()?->is_pinned)->toBeTrue();

    $this->actingAs($me)->delete(route('snippets.destroy', $snippet))->assertRedirect();
    expect(CodeSnippet::query()->count())->toBe(0);
});
