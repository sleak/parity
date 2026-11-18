<?php

use Sleak\Parity\Contracts\Host;
use Sleak\Parity\Host\LaravelHost;
use Sleak\Parity\Providers\WordPressServiceProvider;

it('binds the laravel host outside wordpress', function () {
    expect(app(Host::class))->toBeInstanceOf(LaravelHost::class)
        ->and(app(Host::class)->name())->toBe('laravel');
});

it('does not load the wordpress provider when the host is laravel', function () {
    expect(app()->providerIsLoaded(WordPressServiceProvider::class))->toBeFalse();
});
