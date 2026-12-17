<?php

use Sleak\Parity\Builders\ConditionBuilder;
use Sleak\Parity\Component;
use Sleak\Parity\Node;
use Sleak\Parity\Registries\TransformRegistry;
use Sleak\Parity\Render\SchemaRenderer;

function markSchema(): array
{
    return Component::make('mark-demo', tag: 'span')
        ->children([
            Node::make('dot', tag: 'span')->visible(ConditionBuilder::equals('mark', 'dot')),
            Node::make('icon', tag: 'span')->visible(ConditionBuilder::any([
                ConditionBuilder::equals('mark', 'icon'),
                ConditionBuilder::equals('mark', 'both'),
            ])),
            Node::make('label', tag: 'span')->hidden(ConditionBuilder::in('mark', ['none'])),
            Node::make('badge', tag: 'span')->visible('badge'),
        ])
        ->toSchema();
}

it('writes the condition given to visible() and hidden() into the schema', function () {
    $schema = markSchema();
    $children = collect($schema['children'])->keyBy('key');

    expect($children['dot']['visible'])->toBe(['prop' => 'mark', 'operator' => 'equals', 'value' => 'dot'])
        ->and($children['icon']['visible']['operator'])->toBe('any')
        ->and($children['label']['hidden'])->toBe(['prop' => 'mark', 'operator' => 'in', 'value' => ['none']])
        ->and($children['badge']['visible'])->toBe(['prop' => 'badge', 'operator' => 'truthy']);
});

it('renders only the children whose condition holds', function (array $props, array $keys) {
    $structure = (new SchemaRenderer(new TransformRegistry))
        ->renderStructure(markSchema(), $props, 'mark-demo');

    expect(array_keys(array_filter($structure)))->toEqualCanonicalizing($keys);
})->with([
    'dot' => [['mark' => 'dot'], ['dot', 'label']],
    'icon' => [['mark' => 'icon', 'badge' => true], ['icon', 'label', 'badge']],
    'none' => [['mark' => 'none'], []],
]);
