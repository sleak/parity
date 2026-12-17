<?php

use Sleak\Parity\Registries\TransformRegistry;
use Sleak\Parity\Render\SchemaRenderer;

function parityCases(): array
{
    return require __DIR__.'/Fixtures/Cases/parity-cases.php';
}

function expectedClassSnapshots(): array
{
    return [
        'button-sm-primary' => 'bg-primary-500 font-semibold gap-x-2 inline-flex items-center px-4 py-2 rounded-full text-sm text-white',
        'button-lg-default' => 'bg-gray-900 font-semibold gap-x-1 inline-flex items-center px-8 py-4 rounded-lg text-lg text-white',
        'button-md-outline' => 'border border-primary-500 font-semibold gap-x-1 inline-flex items-center px-6 py-3 rounded-lg text-primary-600 text-sm',
        'docs-button-lg-primary' => 'bg-primary-500 font-semibold gap-x-1 inline-flex items-center px-8 py-4 text-lg text-white',
        'badge-md-primary' => 'bg-primary-500 font-medium inline-flex items-center justify-center px-2.5 py-1 rounded-full text-sm text-white',
        'link-md-arrow' => 'font-bold gap-x-1.5 inline-flex items-center leading-6 text-primary-600',
        'conditions-any-affordance' => 'base gap-4 has-affordance text-sm',
        'conditions-all-safe-link' => 'base gap-4 safe-link text-base',
        'bem-badge' => 'c-badge c-badge--pill c-badge--size-md c-badge--theme-outline-primary c-badge--theme-primary has-icon is-active',
        'bem-button' => 'c-button c-button--pill c-button--size-md c-button--theme-primary c-button--theme-solid-primary has-arrow has-icon is-active',
        'bem-button-inactive' => 'c-button c-button--size-lg c-button--theme-outline-primary c-button--theme-primary',
        'kebab-badge' => 'badge badge-md badge-pill badge-primary is-active',
        'bem-grid-responsive' => 'o-grid o-grid@md--cols-2',
        'bem-grid-inferred' => 'o-grid o-grid@md--cols-2',
        'kebab-grid-responsive' => 'grid grid-md-2',
        'bem-organizer' => 'o-tabs o-tabs--orientation-vertical',
        'naming-omission' => 'c-card',
        'derived-props-button' => 'cta cta--interactive tone-action',
        'derived-props-span' => 'cta tone-static',
    ];
}

it('produces stable normalized classes from the php renderer', function () {
    $renderer = new SchemaRenderer(new TransformRegistry);

    foreach (parityCases() as $name => $case) {
        bindParityConfig($case['config'] ?? null);

        $attributes = $renderer->renderComponentAttributes(
            $case['schema'],
            $case['props'],
            $name
        );

        $normalized = normalizeClassString($attributes['class'] ?? '');

        expect($normalized)->not->toBe('')
            ->and($normalized)->toBe(expectedClassSnapshots()[$name], "Class snapshot mismatch for case {$name}");
    }
});

it('matches php and js renderers for parity cases', function () {
    if (! file_exists(dirname(__DIR__).'/dist/parity.js')) {
        $this->markTestSkipped('dist/parity.js not built');
    }

    $script = dirname(__DIR__).'/scripts/render-parity.mjs';

    if (! file_exists($script)) {
        $this->markTestSkipped('Parity script missing');
    }

    $phpRenderer = new SchemaRenderer(new TransformRegistry);
    $cases = parityCases();
    $jsResults = runNodeParityScript($script, $cases);

    foreach ($cases as $name => $case) {
        bindParityConfig($case['config'] ?? null);

        $phpClass = normalizeClassString(
            ($phpRenderer->renderComponentAttributes($case['schema'], $case['props'], $name))['class'] ?? ''
        );

        $jsClass = normalizeClassString($jsResults[$name]['className'] ?? '');

        expect($jsClass)->toBe($phpClass, "PHP/JS parity mismatch for case {$name}");
    }
});
