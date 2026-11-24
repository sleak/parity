<?php

namespace Sleak\Parity\Support;

final class AttributeFactory
{
    private array $attributes = [];

    public function add(string $attr = '', mixed $value = ''): void
    {
        if ($attr === '' || ! self::isValidName($attr)) {
            return;
        }

        if (is_array($value) || is_object($value)) {
            $value = htmlspecialchars(json_encode($value), ENT_QUOTES, 'UTF-8');
        }

        $this->attributes[$attr] = $value;
    }

    public function remove(string $attr): void
    {
        unset($this->attributes[$attr]);
    }

    public function has(string $attr): bool
    {
        return array_key_exists($attr, $this->attributes);
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public static function isValidName(string $attr): bool
    {
        return (bool) preg_match('/^(?:[a-zA-Z_:]|@(?=[A-Za-z]))[\w:.-]*$/', $attr);
    }
}
