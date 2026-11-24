<?php

namespace Sleak\Parity\Support;

use Sleak\Parity\Contracts\ClassStrategy;
use Sleak\Parity\Support\ClassStrategies\PassthroughClassStrategy;
use Sleak\Parity\Support\ClassStrategies\TailwindClassStrategy;

final class ClassFactory
{
    private array $classes = [];

    private string $classString = '';

    private bool $dirty = false;

    private ClassStrategy $strategy;

    public function __construct(?ClassStrategy $strategy = null)
    {
        $this->strategy = $strategy ?? self::resolveStrategy();
    }

    public static function resolveStrategy(?string $name = null): ClassStrategy
    {
        if ($name === null) {
            $name = 'tailwind';

            try {
                if (function_exists('config')) {
                    $name = (string) config('parity.classes.strategy', 'tailwind');
                }
            } catch (\Throwable) {
                $name = 'tailwind';
            }
        }

        return match ($name) {
            'passthrough' => new PassthroughClassStrategy,
            default => new TailwindClassStrategy,
        };
    }

    public function get(): string
    {
        if ($this->dirty) {
            $this->join();
        }

        return $this->classString;
    }

    public function add(string|array $class = ''): void
    {
        if (is_array($class)) {
            foreach ($class as $c) {
                $this->addClassesFromString($c);
            }
        } else {
            $this->addClassesFromString($class);
        }

        $this->dirty = true;
    }

    public function apply(string|array $class = ''): self
    {
        $this->add($class);

        return $this;
    }

    public function remove(string $remove): bool
    {
        if ($this->dirty) {
            $this->join();
        }

        if (($key = array_search($remove, $this->classes, true)) !== false) {
            unset($this->classes[$key]);
            $this->classes = array_values($this->classes);
            $this->dirty = true;

            return true;
        }

        return false;
    }

    private function addClassesFromString(string $classString): void
    {
        if ($classString === '') {
            return;
        }

        foreach (array_filter(array_map('trim', explode(' ', $classString))) as $c) {
            if ($c !== '') {
                $this->classes[] = $c;
            }
        }
    }

    private function join(): void
    {
        $this->dirty = false;

        if ($this->classes === []) {
            $this->classString = '';

            return;
        }

        $this->classString = $this->strategy->merge($this->classes);
        $this->classes = $this->classString === ''
            ? []
            : array_values(array_filter(explode(' ', $this->classString)));
    }
}
