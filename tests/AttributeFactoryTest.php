<?php

use Sleak\Parity\Support\AttributeFactory;

it('accepts safe attribute names', function () {
    expect(AttributeFactory::isValidName('href'))->toBeTrue()
        ->and(AttributeFactory::isValidName('data-foo'))->toBeTrue()
        ->and(AttributeFactory::isValidName('aria-label'))->toBeTrue()
        ->and(AttributeFactory::isValidName('xml:lang'))->toBeTrue()
        ->and(AttributeFactory::isValidName('@click'))->toBeTrue()
        ->and(AttributeFactory::isValidName('@click.prevent'))->toBeTrue()
        ->and(AttributeFactory::isValidName('@'))->toBeFalse();
});

it('rejects unsafe attribute names', function () {
    $factory = new AttributeFactory;
    $factory->add('"><script>', 'x');
    $factory->add(' foo', 'bar');
    $factory->add('href', '/ok');

    expect($factory->toArray())->toBe(['href' => '/ok']);
});
