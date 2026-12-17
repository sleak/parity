<?php

namespace Sleak\Parity\Editor;

use Sleak\Parity\Config\ConfigCollector;
use Sleak\Parity\Contracts\Host;
use Sleak\Parity\Support\StaticText;

class EditorConfigBuilder
{
    public function __construct(
        protected ConfigCollector $collector,
        protected Host $host,
    ) {}

    /**
     * Top-level keys always present in the editor config payload before
     * discovered component schemas are merged in. Used by doctor/manifest
     * so a component slug never collides with package config.
     *
     * @return list<string>
     */
    public static function reservedConfigKeys(): array
    {
        return [
            'schemaVersion',
            'presets',
            'tokens',
            'classes',
            'bem',
            'variant',
            'state',
            'debug',
            'editor',
        ];
    }

    /** @return array<string, mixed> */
    public function build(): array
    {
        $config = array_merge([
            'schemaVersion' => config('parity.schema_version', '1.0'),
            'presets' => config('parity.presets', []),
            'tokens' => config('parity.tokens', []),
            'classes' => [
                'strategy' => config('parity.classes.strategy', 'tailwind'),
                'fontSize' => config('parity.classes.fontSize', []),
            ],
            'bem' => config('parity.bem', []),
            'variant' => config('parity.variant', []),
            'state' => config('parity.state', []),
            'debug' => $this->host->isDebug(),
            'editor' => [
                'alpine' => config('parity.editor.alpine', 'suppress'),
            ],
        ], array_map(
            fn ($schema) => is_array($schema) ? $this->resolveStaticText($schema) : $schema,
            $this->collector->all(),
        ));

        return $this->host->filter('parity/editor/config', $config);
    }

    /**
     * Translate text() nodes for this request, so the editor shows the same string as
     * the front end while the schema cache stays locale-free.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    protected function resolveStaticText(array $node): array
    {
        if (isset($node['text']) && is_array($node['text'])) {
            $node['text']['value'] = StaticText::resolve($node['text']) ?? '';
        }

        if (isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $key => $child) {
                if (is_array($child)) {
                    $node['children'][$key] = $this->resolveStaticText($child);
                }
            }
        }

        return $node;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function encode(array $config): string
    {
        return $this->host->jsonEncode($config);
    }
}
