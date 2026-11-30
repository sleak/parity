<?php

namespace Sleak\Parity;

use Illuminate\Contracts\Foundation\Application;
use Sleak\Parity\Config\ConfigCollector;
use Sleak\Parity\Registries\TransformRegistry;
use Sleak\Parity\Render\SchemaRenderer;

class Parity
{
    public function __construct(
        protected Application $app,
    ) {}

    public function collector(): ConfigCollector
    {
        return $this->app->make(ConfigCollector::class);
    }

    public function transforms(): TransformRegistry
    {
        return $this->app->make(TransformRegistry::class);
    }

    public function renderer(): SchemaRenderer
    {
        return $this->app->make(SchemaRenderer::class);
    }

    public function discoverComponents(): void
    {
        $this->collector()->ensureDiscovered();
    }

    public function rediscoverComponents(): void
    {
        $this->collector()->rediscover();
    }

    /**
     * Scan another directory for Composable components, e.g. from a package
     * service provider's register() method.
     */
    public function addComponentLocation(string $path, string $namespace): void
    {
        $this->collector()->addLocation($path, $namespace);
    }
}
