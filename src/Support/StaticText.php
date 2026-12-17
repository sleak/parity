<?php

namespace Sleak\Parity\Support;

/**
 * Resolves a static text node at render time, so a cached schema never holds a
 * translated string from the locale it was cached in.
 */
final class StaticText
{
    /**
     * @param  array{value?: mixed, domain?: mixed}|null  $text
     */
    public static function resolve(?array $text): ?string
    {
        $value = $text['value'] ?? null;

        if (! is_string($value) || $value === '') {
            return null;
        }

        $domain = $text['domain'] ?? null;
        $domain = is_string($domain) && $domain !== '' ? $domain : 'default';

        if (function_exists('translate')) {
            return (string) translate($value, $domain);
        }

        if (function_exists('__') && function_exists('app') && app()->bound('translator')) {
            $translated = __($value);

            return is_string($translated) ? $translated : $value;
        }

        return $value;
    }
}
