<?php

namespace Sleak\Parity\Interaction;

final class Ids
{
    public static function selection(string $interaction, string $role, string $value): string
    {
        $safe = strtolower($value);
        $safe = preg_replace('/[^a-z0-9_-]+/', '-', $safe) ?? '';
        $safe = trim($safe, '-');

        if ($safe === '') {
            $safe = 'item';
        }

        return 'parity-'.$interaction.'-'.$role.'-'.$safe;
    }
}
