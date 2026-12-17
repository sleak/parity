# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.4.0] - 2026-12-17

### Added

- `visible()` and `hidden()` take a condition as well as a prop name: a `ConditionBuilder`, or a group from `ConditionBuilder::any()` / `all()`.
- `Node::text($text, $domain)` outputs a fixed, escaped string that is not editable in the editor. It is translated when it renders, so the schema cache stays locale-free.
- `Component::derive($prop, $condition, $then, $else)` derives a prop from the others. Both the PHP and the JavaScript runtime apply it before rendering, so the editor no longer needs the value passed in.
- The disclosure collapse reads `--parity-collapse-duration` and `--parity-collapse-easing` from the panel. `200ms` and `ease` are the fallbacks, and a zero duration toggles without animating.

### Changed

- `parity:manifest` no longer writes `generatedAt`, so the manifest only changes when a component changes. The stale-manifest check already compares file times.

### Fixed

- The collapse finishes on the panel's own `height` transition. A transition on a child no longer ends it early, and it also finishes when `transitionend` never fires.

## [1.3.2] - 2026-12-09

### Fixed

- The default shell returns its Blade view instead of rendered HTML. Laravel no longer writes a compiled view for every unique component render, and slot text is not compiled as Blade a second time.

### Changed

- `renderDefaultShell()` returns a `View` instead of a string.

## [1.3.1] - 2026-12-02

### Changed

- The release skill lives in `.agents/skills`. Claude Code reads it through `.claude/skills`.

## [1.3.0] - 2026-12-02

### Changed

- PHP 8.4 and Laravel 13 are the only supported versions.
- Tests run on Pest 5.3.
- The editor build uses Vite 8, Vitest 5, and the current WordPress packages. `tailwind-merge` is a runtime dependency, so a host that compiles the editor source installs it with npm.

## [1.2.1] - 2026-11-30

### Fixed

- Pint accepts `ConfigCollector`, and the facade documents `Sleak\Parity` classes.
- `TransformRegistry` no longer takes an unused host.

### Changed

- Bug and feature-request templates match the other packages.

### Added

- A release skill for Cursor and Claude.

## [1.2.0] - 2026-11-30

### Added

- Semantic interaction contracts for disclosure, disclosure groups, and selection. Schema version stays `1.0`.
- `@parity/alpine` (`parityInteractions`) runs those contracts on the published page. The editor uses `useDisclosure` and `useSelection`.
- `parity_participant()` for participants rendered outside the schema, such as a tab button in a loop.
- `parity:doctor` checks interaction graphs. Alpine directive attributes warn and do not fail the command.
- Component folders. A `{name}.blade.php` next to the component class replaces the default shell before `components.{category}.{name}` is tried.
- `parity.components.locations` and `Parity::addComponentLocation()` scan more component directories.
- `parity:make` takes a category (`Ui/Button` or `--category=Ui`) and `--view`.

### Changed

- `parity:make` writes `{Category}/{Name}/{Name}.php` by default and follows `parity.components.path` and `.namespace`. `--flat` keeps the old layout.
- The package name is `sleak/parity`. The PHP namespace is `Sleak\Parity`. `@parity` and `window.parity` are unchanged.

### Deprecated

- `xData`, `xInit`, `xShow`, `xCloak`, `xOn`, and `xBind`. Prefer an interaction contract. `parity.editor.alpine` stays `suppress`.

### Fixed

- Discovery no longer passes views, scripts, or lowercase PHP files next to a component to `class_exists()`. PSR-4 autoloading would include them as PHP.
- The Vite plugin's stale-manifest check ignores `*.blade.php` files.
- Class strings are no longer HTML-escaped inside the attribute array. The Blade view escapes them, so a child class such as `[&>svg]:size-full` was encoded twice and never matched.
- `@click` and its modifiers are valid attribute names. The editor still suppresses them with the other Alpine directives.

## [1.1.2] - 2026-11-17

### Fixed

- Tailwind merging keeps configuration the host registered before the first render. `TailwindMerge::instance()` cleared that configuration, so custom font sizes such as `text-body` were treated as text colors and dropped beside utilities like `text-button-primary-solid-text`

### Added

- `parity.classes.fontSize` is exported on `window.parity.config`. The editor merger treats those suffixes as font sizes, matching the PHP strategy

## [1.1.1] - 2026-07-30

### Fixed

- Pint style issues in `tests/ParityTest.php` and `tests/Pest.php` that failed CI

## [1.1.0] - 2026-07-30

### Added

- BEM / kebab / state class naming via `classRules` (`element`, `modifier`, `variant`, `state`)
- Fluent API: `->category()`, `->block()`, `->element()`, `->modifier()`, `->variant()`, `->is()`, `->has()`
- Config roots `parity.bem`, `parity.variant`, and `parity.state` (exported on `window.parity.config`)
- Responsive naming: BEM `{block}@{bp}--{key}-{value}`, kebab `{block}-{bp}-{value}`, with prop inference (`cols` + `md` → `colsMd`)
- Shared `ClassNameGenerator` in PHP and JS with parity fixtures

### Changed

- Reserved naming modes are now generated (no longer no-ops); unknown modes still no-op
- CSS-naming projects should prefer `passthrough` class strategy so generated tokens are not Tailwind-merged

## [1.0.7] - 2026-07-28

### Performance

Frontend Blade rendering of deeply nested component trees. Measured on a `button` schema: ~1.24ms → ~0.010ms per component render.

- Reuse a single `TailwindMerge` instance and memoize merge results. `TailwindMerge::instance()` rebuilds the entire merged config on every call, which dominated render cost on nested trees
- Cache immutable `compose()` schemas per component class, so nested instances of the same component do not rebuild their schema
- Build root attributes and structure in one `SchemaRenderer::renderComponent()` pass instead of two, sharing instance IDs and prop lookups
- Cache prop lookups, presets/tokens, class strategy, debug flag, and reflected class metadata (public props, view path, theme-view existence)
- Defer Tailwind class merging until `ClassFactory::get()` so each node merges once instead of on every `apply()` (mirrored in the JS runtime)
- Skip schema auto-discovery on public WordPress pages; `shouldAutoDiscover()` is now console/admin only. Run `wp acorn parity:cache` to keep admin/editor loads warm

### Added

- `TailwindClassStrategy::flush()` for resetting the shared merger and memo cache

## [1.0.6] - 2026-07-27

### Fixed

- `parity:make` closes each match outcome with `->end()` and scaffolds root components under `App\View\Components` (not `Components\Components`)
- `parity:doctor` fails on WordPress hosts when the editor manifest or `dist/parity.js` is missing
- Release workflow uses `composer update` (no committed lockfile) and `softprops/action-gh-release@v3`

### Changed

- `gehrisandro/tailwind-merge-php` is a hard `require` so the default `tailwind` class strategy works after `composer require`
- Security policy covers the latest 1.x line and `main`

## [1.0.5] - 2026-07-27

### Fixed

- Grant `contents: write` so the release workflow can publish GitHub Release assets
- Use Pest 4 on the Laravel 13 matrix and keep Composer requires in `--dev`
- Bare-Laravel smoke uses the passthrough class strategy without requiring Tailwind Merge

## [1.0.4] - 2026-07-27

### Fixed

- Apply Pint formatting so release CI style checks pass

## [1.0.3] - 2026-07-27

### Fixed

- Rename `tests/fixtures` to `tests/Fixtures` so PSR-4 class fixtures load on Linux CI
- Correct bare-Laravel smoke import to `Sleak\Parity\Component`
- Disable Composer advisory blocking in CI so matrix installs can resolve Laravel versions with published advisories

## [1.0.2] - 2026-07-27

### Fixed

- Regenerate `package-lock.json` with Node 22 so CI `npm ci` stays in sync

## [1.0.1] - 2026-07-27

### Fixed

- Commit `package-lock.json` so CI `npm ci` and npm caching work
- Bump GitHub Actions to `checkout`/`setup-node` v5 and Node 22

### Added

- VS Code Intelephense include paths for Laravel framework stubs

## [1.0.0] - 2026-07-27

Initial public release. Schema version **1.0**.

### Added

- Schema-driven components with a static `compose()` API (`Sleak\Parity\View\Component`, `ComposesMarkup`, `Composable`)
- PHP and Gutenberg renderers kept at parity, with coverage enforced from the JSON Schema
- Host adapters: `LaravelHost` and `WordPressHost` behind `Sleak\Parity\Contracts\Host`
- First-party Vite plugin (`vite.js`) resolving `@parity/runtime`, `@parity/components`, and `@parity/canvas`
- Canvas helpers: `bridgeCanvasConfig()`, opt-in `bootAlpine()`
- Commands: `parity:make`, `parity:manifest`, `parity:safelist`, `parity:cache`, `parity:clear`, `parity:doctor`
- Presets and tokens (`->preset()`, `->token()`), pluggable class strategies (`tailwind`, `passthrough`)
- Alpine schema bindings with dual-driver editor convention (React owns canvas state)
- Documentation suite: installation, components, schema-v1, editor, transforms, classes, hosts, testing, upgrading
- Content-hash cache busting for the editor script; committed `dist/parity.js` for zero-config installs
- CI matrix across PHP 8.2–8.4 and Laravel 11–13, plus a bare-Laravel smoke job

### Schema

- Schema version `1.0` on every serialized component
- Runtime and `parity:doctor` warn on **major** mismatch only; minor differences are tolerated
- Reserved class-rule modes `element` and `modifier` for upcoming BEM support (1.1) — additive, no schema major

### Notes

Pre-1.0 internal builds were never published for external use. There is no upgrade path from those builds — install `^1.0` and author against the current API.
