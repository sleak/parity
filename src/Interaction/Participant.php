<?php

namespace Sleak\Parity\Interaction;

use Sleak\Parity\Support\Html;

final class Participant
{
    /**
     * Attribute map for a participant rendered outside the schema.
     *
     * `$current` is the initial selected or expanded state.
     *
     * @return array<string, mixed>
     */
    public static function attributes(string $role, string $interaction, ?string $value = null, bool $current = false): array
    {
        $attributes = [
            'data-parity-role' => $role,
            'data-parity-for' => $interaction,
        ];

        if ($role === 'tablist') {
            $attributes['role'] = 'tablist';

            return $attributes;
        }

        if ($value === null || $value === '') {
            return $attributes;
        }

        $optionId = Ids::selection($interaction, 'option', $value);
        $panelId = Ids::selection($interaction, 'panel', $value);
        $attributes['data-parity-value'] = $value;

        if ($role === 'option') {
            $attributes['id'] = $optionId;
            $attributes['role'] = 'tab';
            $attributes['aria-selected'] = $current ? 'true' : 'false';
            $attributes['aria-controls'] = $panelId;
            $attributes['tabindex'] = $current ? '0' : '-1';
            $attributes['type'] = 'button';
        }

        if ($role === 'panel') {
            $attributes['id'] = $panelId;
            $attributes['role'] = 'tabpanel';
            $attributes['aria-labelledby'] = $optionId;

            if (! $current) {
                $attributes['hidden'] = true;
            }
        }

        if ($role === 'trigger') {
            $attributes['aria-expanded'] = $current ? 'true' : 'false';
        }

        return $attributes;
    }

    public static function toHtml(string $role, string $interaction, ?string $value = null, bool $current = false): string
    {
        $html = '';

        foreach (self::attributes($role, $interaction, $value, $current) as $name => $attrValue) {
            if (is_bool($attrValue) || Html::isBooleanAttribute($name)) {
                if ($attrValue) {
                    $html .= ' '.$name;
                }

                continue;
            }

            $html .= ' '.$name.'="'.htmlspecialchars((string) $attrValue, ENT_QUOTES, 'UTF-8').'"';
        }

        return trim($html);
    }
}
