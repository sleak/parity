<?php

return [
    'schemaVersion' => '1.0',
    'name' => 'derived-props',
    'tag' => 'span',
    'derived' => [
        [
            'prop' => 'isInteractive',
            'condition' => ['prop' => 'element', 'operator' => 'in', 'value' => ['a', 'button']],
            'then' => true,
            'else' => false,
        ],
        [
            'prop' => 'tone',
            'condition' => ['prop' => 'isInteractive', 'operator' => 'truthy'],
            'then' => 'action',
            'else' => 'static',
        ],
    ],
    'classRules' => [
        ['classes' => 'cta', 'condition' => null],
        ['classes' => 'cta--interactive', 'condition' => ['prop' => 'isInteractive', 'operator' => 'truthy']],
    ],
    'matches' => [
        [
            'props' => ['tone'],
            'cases' => [
                ['values' => ['action'], 'outcomes' => [['type' => 'classes', 'value' => 'tone-action']]],
                ['values' => ['static'], 'outcomes' => [['type' => 'classes', 'value' => 'tone-static']]],
            ],
            'default' => [],
        ],
    ],
    'attributes' => [],
    'styles' => [],
];
