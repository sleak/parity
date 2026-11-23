<?php

use Sleak\Parity\Interaction\Participant;

if (! function_exists('parity_participant')) {
    /**
     * HTML attributes for an interaction participant rendered outside the schema.
     *
     * The third argument is the option value. The fourth is the initial
     * selected or expanded state.
     */
    function parity_participant(string $role, string $interaction, ?string $value = null, bool $current = false): string
    {
        return Participant::toHtml($role, $interaction, $value, $current);
    }
}
