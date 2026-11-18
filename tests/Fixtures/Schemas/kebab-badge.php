<?php

use Sleak\Parity\Component;
use Sleak\Parity\Node;

return Component::make('badge')
    ->variant('pill')
    ->variant('size')
    ->variant('themeColor')
    ->is('active')
    ->children([
        Node::make('content', tag: 'span')
            ->element('label')
            ->variant('size')
            ->slot(),
    ])
    ->toSchema();
