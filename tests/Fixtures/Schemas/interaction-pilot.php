<?php

use Sleak\Parity\Component;
use Sleak\Parity\Node;

$disclosure = Component::make('disclosure-item', tag: 'div')
    ->interaction('disclosure', name: 'item')->state('open')->group('accordion')->end()
    ->children([
        Node::make('trigger', tag: 'button')->participates('trigger', 'item'),
        Node::make('panel', tag: 'div')->participates('panel', 'item'),
    ])
    ->toSchema();

$group = Component::make('accordion', tag: 'div')
    ->interaction('disclosure-group', name: 'accordion')->mode('single')->end()
    ->toSchema();

$selection = Component::make('tabs', tag: 'nav')
    ->interaction('selection', name: 'tabs')->state('defaultTab')->end()
    ->children([
        Node::make('tablist', tag: 'div')->participates('tablist', 'tabs'),
        Node::make('overview', tag: 'button')->participates('option', 'tabs', 'overviewId'),
        Node::make('details', tag: 'button')->participates('option', 'tabs', 'detailsId'),
        Node::make('overview-panel', tag: 'div')->participates('panel', 'tabs', 'overviewId'),
        Node::make('details-panel', tag: 'div')->participates('panel', 'tabs', 'detailsId'),
    ])
    ->toSchema();

return [
    'disclosure-open' => [
        'schema' => $disclosure,
        'props' => [
            'open' => true,
            'instanceId' => 'fix',
        ],
    ],
    'disclosure-closed' => [
        'schema' => $disclosure,
        'props' => [
            'open' => false,
            'instanceId' => 'fix',
        ],
    ],
    'disclosure-group-exclusive' => [
        'schema' => $group,
        'props' => [
            'single' => true,
            'instanceId' => 'group',
        ],
    ],
    'disclosure-group-multiple' => [
        'schema' => $group,
        'props' => [
            'single' => false,
            'instanceId' => 'group',
        ],
    ],
    'selection-overview' => [
        'schema' => $selection,
        'props' => [
            'defaultTab' => 'overview',
            'overviewId' => 'overview',
            'detailsId' => 'details',
            'instanceId' => 'tabs',
        ],
    ],
];
