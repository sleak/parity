<?php

namespace Sleak\Parity\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Parity\Config\ConfigCollector collector()
 * @method static \Parity\Registries\TransformRegistry transforms()
 * @method static \Parity\Render\SchemaRenderer renderer()
 * @method static void discoverComponents()
 * @method static void rediscoverComponents()
 * @method static void addComponentLocation(string $path, string $namespace)
 *
 * @see \Parity\Parity
 */
class Parity extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'parity';
    }
}
