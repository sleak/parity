<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Host environment
    |--------------------------------------------------------------------------
    |
    | null = auto-detect (WordPress when add_action exists, otherwise Laravel).
    | Override with "laravel" or "wordpress".
    |
    */
    'host' => env('PARITY_HOST'),

    /*
    |--------------------------------------------------------------------------
    | Schema version
    |--------------------------------------------------------------------------
    */
    'schema_version' => '1.0',

    /*
    |--------------------------------------------------------------------------
    | Component discovery
    |--------------------------------------------------------------------------
    |
    | Namespace prefix and path for Parity Blade components that expose a
    | static compose() method. Components may be flat (Ui/Button.php) or own
    | a folder (Ui/Button/Button.php). Only StudlyName.php files are treated
    | as classes, so views, scripts and styles can sit next to the class.
    |
    | "locations" adds more directories as path => namespace pairs. Packages
    | can call Parity::addComponentLocation() instead.
    |
    */
    'components' => [
        'namespace' => 'App\\View\\Components',
        'path' => null,
        'locations' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preset class maps
    |--------------------------------------------------------------------------
    |
    | Shared value-to-class maps referenced via ->preset('cols').
    |
    */
    'presets' => [],

    /*
    |--------------------------------------------------------------------------
    | Design tokens
    |--------------------------------------------------------------------------
    |
    | Token tables for ->token('p', 'md') style class resolution.
    |
    */
    'tokens' => [],

    /*
    |--------------------------------------------------------------------------
    | Class composition strategy
    |--------------------------------------------------------------------------
    |
    | "tailwind" uses tailwind-merge (default). "passthrough" concatenates and
    | deduplicates class tokens without conflict resolution.
    |
    */
    'classes' => [
        'strategy' => env('PARITY_CLASS_STRATEGY', 'tailwind'),

        /*
        | Font-size suffixes (body, heading-sm) the editor merger should keep
        | in the font-size group. PHP hosts still register the same names with
        | TailwindMerge\Support\Config::setAdditionalConfig().
        |
        */
        'fontSize' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | BEM naming
    |--------------------------------------------------------------------------
    |
    | Category prefixes and BEM structural separators for ->modifier() /
    | ->element() generation. Kebab/variant settings live under "variant".
    |
    */
    'bem' => [
        'categories' => [
            'component' => 'c-',
            'object' => 'o-',
            'organizer' => 'o-',
            'module' => 'm-',
            'utility' => 'u-',
        ],
        'element' => '__',
        'modifier' => '--',
        'breakpoint' => '@',
    ],

    /*
    |--------------------------------------------------------------------------
    | Variant (kebab) naming
    |--------------------------------------------------------------------------
    |
    | Separators for ->variant() / kebab ->element(), plus shared value
    | formatting used when turning prop values into class segments (BEM and
    | kebab alike).
    |
    */
    'variant' => [
        'element' => '-',
        'join' => '-',
        'format' => 'kebab',
    ],

    /*
    |--------------------------------------------------------------------------
    | State class prefixes
    |--------------------------------------------------------------------------
    |
    | ->is('active') / ->has('icon') emit is-active / has-icon when truthy.
    |
    */
    'state' => [
        'is' => 'is-',
        'has' => 'has-',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default component shell view
    |--------------------------------------------------------------------------
    |
    | Used when a Parity component has no theme blade override at
    | resources/views/components/{namespace}/{name}.blade.php.
    |
    */
    'shell_view' => 'Parity::shell',

    /*
    |--------------------------------------------------------------------------
    | Editor script
    |--------------------------------------------------------------------------
    */
    'editor' => [
        'script_handle' => 'parity',
        'script_path' => 'dist/parity.js',
        'runtime_global' => 'parity',
        'manifest_path' => 'resources/js/parity/manifest.json',
        /*
        | "suppress" (default) — strip Alpine x-* / :bind attrs in Gutenberg.
        | "emit" — leave Alpine attrs on the canvas (requires Alpine in the editor).
        */
        'alpine' => env('PARITY_EDITOR_ALPINE', 'suppress'),

        /*
        | When true, PHP SchemaRenderer throws on unknown match outcomes even if
        | app.debug is off. The editor still uses Host::isDebug() / window.parity.config.debug.
        */
        'debug' => env('PARITY_EDITOR_DEBUG', false),
    ],

];
