<?php

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Sleak\Parity\Component;
use Sleak\Parity\Registries\TransformRegistry;
use Sleak\Parity\Render\SchemaRenderer;
use Sleak\Parity\Support\ClassFactory;

beforeEach(function () {
    $container = Container::getInstance();

    if (! $container->bound('config')) {
        $container->instance('config', new Repository([]));
    }

    config([
        'parity.presets' => [
            'verticalSpacing' => [
                4 => 'space-y-4',
            ],
            'verticalSpacingNested' => [
                4 => 'space-nested-y-4',
            ],
        ],
    ]);
});

it('applies nested companion map via preset', function () {
    $schema = Component::make('container', tag: 'div')
        ->preset('verticalSpacing')
        ->toSchema();

    $renderer = new SchemaRenderer(new TransformRegistry);
    $classes = new ClassFactory;

    $reflection = new ReflectionClass($renderer);
    $method = $reflection->getMethod('applyPresetMatch');
    $method->setAccessible(true);

    $method->invoke($renderer, [
        'preset' => 'verticalSpacing',
        'props' => ['verticalSpacing'],
        'condition' => null,
    ], ['verticalSpacing' => 4], $classes);

    expect($classes->get())->toContain('space-y-4')
        ->and($classes->get())->toContain('space-nested-y-4');
});
