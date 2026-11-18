<?php

namespace Sleak\Parity\Contracts;

interface Composable
{
    /** @return array<string, mixed> */
    public static function compose(): array;
}
