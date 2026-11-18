<?php

namespace Sleak\Parity\Tests\Fixtures\Components;

use Sleak\Parity\Component;
use Sleak\Parity\View\Component as ParityComponent;

class PresetProbeComponent extends ParityComponent
{
    /** @return array<string, mixed> */
    public static function compose(): array
    {
        return Component::make('preset-probe', tag: 'div')
            ->preset('cols')
            ->toSchema();
    }
}
