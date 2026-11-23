<?php

namespace Sleak\Parity\Interaction;

final class Contracts
{
    public const DISCLOSURE = 'disclosure';

    public const DISCLOSURE_GROUP = 'disclosure-group';

    public const SELECTION = 'selection';

    /** @var list<string> */
    public const ALL = [
        self::DISCLOSURE,
        self::DISCLOSURE_GROUP,
        self::SELECTION,
    ];

    /** @var list<string> */
    public const ROLES = [
        'trigger',
        'panel',
        'option',
        'tablist',
    ];
}
