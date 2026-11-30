<?php

namespace Sleak\Parity\Tests\Fixtures\Extra;

use Sleak\Parity\Component;
use Sleak\Parity\View\Component as ParityComponent;

class ExtraBadge extends ParityComponent
{
    /** @return array<string, mixed> */
    public static function compose(): array
    {
        return Component::make('extra-badge', tag: 'span')
            ->classes('extra-badge')
            ->toSchema();
    }
}
