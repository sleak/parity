<?php

namespace Sleak\Parity\Render;

use Sleak\Parity\Concerns\EvaluatesConditions;

/**
 * Applies a component schema's `derived` entries to its props, in order, so the
 * PHP and JavaScript runtimes render the same derived values.
 */
final class DerivedProps
{
    use EvaluatesConditions;

    /** @var array<string, mixed> */
    private array $props;

    /** @param array<string, mixed> $props */
    private function __construct(array $props)
    {
        $this->props = $props;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    public static function apply(array $schema, array $props): array
    {
        $derived = $schema['derived'] ?? [];

        if (! is_array($derived) || $derived === []) {
            return $props;
        }

        $evaluator = new self($props);

        foreach ($derived as $entry) {
            if (! is_array($entry) || ! is_string($entry['prop'] ?? null) || $entry['prop'] === '') {
                continue;
            }

            $holds = $evaluator->evaluateCondition($entry['condition'] ?? null);
            $evaluator->props[$entry['prop']] = $holds
                ? ($entry['then'] ?? true)
                : ($entry['else'] ?? false);
        }

        return $evaluator->props;
    }

    protected function resolveConditionValue(string $prop): mixed
    {
        $value = $this->props;

        foreach (explode('.', $prop) as $part) {
            if (is_array($value) && array_key_exists($part, $value)) {
                $value = $value[$part];
            } elseif (is_object($value) && isset($value->{$part})) {
                $value = $value->{$part};
            } else {
                return null;
            }
        }

        return $value;
    }
}
