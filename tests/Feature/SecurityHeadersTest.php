<?php

declare(strict_types=1);

it('sends security headers', function (): void {
    $this->get(route('login'))
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy')
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('Strict-Transport-Security');
});

it('uses Hungarian locale', function (): void {
    expect(app()->getLocale())->toBe('hu')
        ->and(__('auth.failed'))->not->toBe('auth.failed');
});
