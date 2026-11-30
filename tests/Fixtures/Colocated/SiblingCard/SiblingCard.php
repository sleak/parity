<?php

namespace Sleak\Parity\Tests\Fixtures\Colocated\SiblingCard;

use Sleak\Parity\Component;
use Sleak\Parity\Node;
use Sleak\Parity\View\Component as ParityComponent;

class SiblingCard extends ParityComponent
{
    /** @return array<string, mixed> */
    public static function compose(): array
    {
        return Component::make('sibling-card', tag: 'article')
            ->classes('sibling-card')
            ->children([
                Node::make('content')->fragment()->slot(),
            ])
            ->toSchema();
    }
}
