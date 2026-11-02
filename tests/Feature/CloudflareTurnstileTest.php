<?php

use App\Services\CloudflareTurnstile;
use Illuminate\Support\Facades\Http;

test('turnstile is skipped when disabled', function () {
    config([
        'services.turnstile.enabled' => false,
        'services.turnstile.key' => 'site',
        'services.turnstile.secret' => 'secret',
    ]);

    $service = app(CloudflareTurnstile::class);

    expect($service->enabled())->toBeFalse()
        ->and($service->verify(null))->toBeTrue();
});

test('turnstile verifies successful tokens', function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.key' => 'site',
        'services.turnstile.secret' => 'secret',
    ]);

    Http::fake([
        'challenges.cloudflare.com/*' => Http::response([
            'success' => true,
            'error-codes' => [],
        ]),
    ]);

    expect(app(CloudflareTurnstile::class)->verify('token-ok', '127.0.0.1'))->toBeTrue();
});

test('turnstile rejects failed tokens', function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.key' => 'site',
        'services.turnstile.secret' => 'secret',
    ]);

    Http::fake([
        'challenges.cloudflare.com/*' => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ]),
    ]);

    expect(app(CloudflareTurnstile::class)->verify('bad'))->toBeFalse();
});
