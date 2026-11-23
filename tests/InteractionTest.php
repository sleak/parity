<?php

use Sleak\Parity\Component;
use Sleak\Parity\Interaction\GraphInspector;
use Sleak\Parity\Interaction\Participant;
use Sleak\Parity\Node;
use Sleak\Parity\Registries\TransformRegistry;
use Sleak\Parity\Render\SchemaRenderer;
use Sleak\Parity\Schema\SchemaValidator;

require_once dirname(__DIR__).'/src/helpers.php';

function interactionCases(): array
{
    return require __DIR__.'/Fixtures/Schemas/interaction-pilot.php';
}

function affordanceAttributes(array $attributes): array
{
    $keep = [];
    $names = ['role', 'hidden', 'tabindex', 'id', 'type'];

    foreach ($attributes as $key => $value) {
        if ($key === 'class' || $key === 'className') {
            continue;
        }

        if (str_starts_with((string) $key, 'data-parity-') || str_starts_with((string) $key, 'aria-') || in_array($key, $names, true)) {
            $keep[$key] = $value;
        }
    }

    ksort($keep);

    return $keep;
}

function affordanceTree(array $structure): array
{
    ksort($structure);
    $tree = [];

    foreach ($structure as $key => $node) {
        $children = $node['children'] ?? [];
        $tree[$key] = [
            'attributes' => affordanceAttributes($node['attributes'] ?? []),
            'children' => affordanceTree(is_array($children) ? $children : []),
        ];
    }

    return $tree;
}

it('validates the pilot interaction schemas', function () {
    $validator = new SchemaValidator;

    foreach (interactionCases() as $case) {
        expect($validator->validate($case['schema']))->toBe([]);
    }
});

it('emits disclosure affordances for the open and closed states', function () {
    $renderer = new SchemaRenderer(new TransformRegistry);
    $open = interactionCases()['disclosure-open'];
    $closed = interactionCases()['disclosure-closed'];

    $openRoot = $renderer->renderComponentAttributes($open['schema'], $open['props'], 'disclosure-item');
    $openStructure = $renderer->renderStructure($open['schema'], $open['props'], 'disclosure-item');
    $closedStructure = $renderer->renderStructure($closed['schema'], $closed['props'], 'disclosure-item');

    expect($openRoot['data-parity-interaction'])->toBe('disclosure')
        ->and($openRoot['data-parity-state'])->toBe('true')
        ->and($openRoot['data-parity-open'])->toBe('true')
        ->and($openRoot['data-parity-group'])->toBe('accordion')
        ->and($openStructure['trigger']['attributes']['aria-expanded'])->toBe('true')
        ->and($openStructure['trigger']['attributes']['aria-controls'])->toBe('parity-fix-item-panel')
        ->and($openStructure['trigger']['attributes']['id'])->toBe('parity-fix-item-trigger')
        ->and($openStructure['panel']['attributes'])->not->toHaveKey('hidden')
        ->and($openStructure['panel']['attributes']['role'])->toBe('region')
        ->and($closedStructure['trigger']['attributes']['aria-expanded'])->toBe('false')
        ->and($closedStructure['panel']['attributes']['hidden'])->toBeTrue();
});

it('resolves disclosure group mode from the single prop', function () {
    $renderer = new SchemaRenderer(new TransformRegistry);
    $cases = interactionCases();

    $exclusive = $renderer->renderComponentAttributes(
        $cases['disclosure-group-exclusive']['schema'],
        $cases['disclosure-group-exclusive']['props'],
        'accordion',
    );
    $multiple = $renderer->renderComponentAttributes(
        $cases['disclosure-group-multiple']['schema'],
        $cases['disclosure-group-multiple']['props'],
        'accordion',
    );

    expect($exclusive['data-parity-interaction'])->toBe('disclosure-group')
        ->and($exclusive['data-parity-mode'])->toBe('exclusive')
        ->and($multiple['data-parity-mode'])->toBe('multiple');
});

it('emits selection affordances for the selected option', function () {
    $renderer = new SchemaRenderer(new TransformRegistry);
    $case = interactionCases()['selection-overview'];
    $structure = $renderer->renderStructure($case['schema'], $case['props'], 'tabs');

    expect($structure['tablist']['attributes']['role'])->toBe('tablist')
        ->and($structure['overview']['attributes']['aria-selected'])->toBe('true')
        ->and($structure['overview']['attributes']['tabindex'])->toBe('0')
        ->and($structure['overview']['attributes']['id'])->toBe('parity-tabs-option-overview')
        ->and($structure['overview']['attributes']['aria-controls'])->toBe('parity-tabs-panel-overview')
        ->and($structure['details']['attributes']['aria-selected'])->toBe('false')
        ->and($structure['details']['attributes']['tabindex'])->toBe('-1')
        ->and($structure['overview-panel']['attributes'])->not->toHaveKey('hidden')
        ->and($structure['details-panel']['attributes']['hidden'])->toBeTrue()
        ->and($structure['details-panel']['attributes']['role'])->toBe('tabpanel');
});

it('matches php and js interaction affordances', function () {
    $script = dirname(__DIR__).'/scripts/structure-parity.mjs';
    $cases = interactionCases();
    $js = runNodeParityScript($script, $cases);
    $renderer = new SchemaRenderer(new TransformRegistry);

    foreach ($cases as $name => $case) {
        $root = affordanceAttributes($renderer->renderComponentAttributes($case['schema'], $case['props']));
        $structure = affordanceTree($renderer->renderStructure($case['schema'], $case['props']));

        expect($js[$name]['affordances']['root'] ?? [])->toBe($root, "Root affordance mismatch for {$name}")
            ->and($js[$name]['affordances']['structure'] ?? [])->toBe($structure, "Structure affordance mismatch for {$name}");
    }
});

it('reports broken interaction graphs and deprecated alpine directives', function () {
    $broken = Component::make('broken', tag: 'div')
        ->interaction('accordion', name: 'item')->end()
        ->xData('accordion()')
        ->children([
            Node::make('trigger', tag: 'button')->participates('trigger', 'missing'),
        ])
        ->toSchema();

    $issues = GraphInspector::inspect($broken);
    $errors = array_values(array_filter($issues, fn (array $issue) => $issue['level'] === 'error'));
    $warnings = array_values(array_filter($issues, fn (array $issue) => $issue['level'] === 'warning'));

    expect(array_column($errors, 'message'))->toContain('Unknown interaction contract "accordion".')
        ->and(array_column($errors, 'message'))->toContain('Participant "trigger" references unknown interaction "missing".')
        ->and(array_column($warnings, 'message'))->toContain('Alpine directive "x-data" is deprecated. Use an interaction contract.');
});

it('prints selection participant attributes for a dynamic option', function () {
    $html = parity_participant('option', 'tabs', 'overview', true);

    expect($html)->toContain('data-parity-role="option"')
        ->and($html)->toContain('data-parity-for="tabs"')
        ->and($html)->toContain('data-parity-value="overview"')
        ->and($html)->toContain('id="parity-tabs-option-overview"')
        ->and($html)->toContain('aria-selected="true"')
        ->and($html)->toContain('aria-controls="parity-tabs-panel-overview"')
        ->and(Participant::toHtml('tablist', 'tabs'))->toContain('role="tablist"');
});
