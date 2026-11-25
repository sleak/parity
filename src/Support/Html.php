<?php

namespace Sleak\Parity\Support;

final class Html
{
    /** @var list<string> */
    public const VOID_ELEMENTS = [
        'area',
        'base',
        'br',
        'col',
        'embed',
        'hr',
        'img',
        'input',
        'link',
        'meta',
        'param',
        'source',
        'track',
        'wbr',
    ];

    /** @var list<string> */
    public const BOOLEAN_ATTRIBUTES = [
        'disabled',
        'checked',
        'required',
        'readonly',
        'multiple',
        'selected',
        'open',
        'hidden',
        'controls',
        'autoplay',
        'muted',
        'loop',
        'playsinline',
        'defer',
        'async',
        'novalidate',
        'reversed',
        'itemscope',
    ];

    public static function isVoid(?string $tag): bool
    {
        if ($tag === null || $tag === '') {
            return false;
        }

        return in_array(strtolower($tag), self::VOID_ELEMENTS, true);
    }

    /** @var list<string> */
    public const DENIED_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'base',
        'meta',
        'link',
    ];

    public static function isBooleanAttribute(string $name): bool
    {
        return in_array(strtolower($name), self::BOOLEAN_ATTRIBUTES, true);
    }

    /**
     * A tag name with no attributes and none of the tags that execute or load other documents.
     */
    public static function safeTag(string $tag, string $fallback = 'div'): string
    {
        if (self::isSafeTag($tag)) {
            return strtolower(trim($tag));
        }

        $fallback = strtolower(trim($fallback));

        return self::isSafeTag($fallback) ? $fallback : 'div';
    }

    /**
     * http, https, mailto, tel, and relative URLs. No HTML encoding.
     */
    public static function safeUrl(string $value): string
    {
        $value = trim($value);

        if ($value === '' || preg_match('/[\s\x00-\x1F\x7F]/', $value) === 1) {
            return '';
        }

        if (preg_match('/^(https?:|mailto:|tel:)/i', $value) === 1) {
            return $value;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $value) === 1 || str_starts_with($value, '//') || str_starts_with($value, '\\')) {
            return '';
        }

        return $value;
    }

    protected static function isSafeTag(string $tag): bool
    {
        $tag = strtolower(trim($tag));

        if (preg_match('/^[a-z][a-z0-9]*$/', $tag) !== 1) {
            return false;
        }

        return ! in_array($tag, self::DENIED_TAGS, true);
    }
}
