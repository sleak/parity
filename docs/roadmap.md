# Parity roadmap

Working plan from the shipped 1.1 line toward interactive components that stay honest across Blade and the Gutenberg editor.

The single promise is that **a component defined once in PHP renders equivalently on the front end (Blade) and in the Gutenberg editor (React)**. Behavior is described in the schema; each runtime owns its implementation.

- [Shipped](#shipped)
- [Current state](#current-state)
- [Guiding principles](#guiding-principles)
- [Decisions](#decisions)
- [1.2 — Semantic interaction API](#12--semantic-interaction-api)
- [Reference theme track (Sleak)](#reference-theme-track-sleak)
- [Versioning policy](#versioning-policy)
- [Later / out of scope for 1.2](#later--out-of-scope-for-12)

---

## Shipped

Completed through package **1.1.x**. Detail lives in `CHANGELOG.md`.

**1.0 — Foundations.** Schema-driven components (`compose()`), Blade + React parity, Host adapters (`LaravelHost` / `WordPressHost`), class strategies (`tailwind` / `passthrough`), unique IDs, conditions, presets/tokens, Vite plugin + committed manifest, doctor/manifest tooling, Pest + Vitest CI matrix.

**Dual-driver interactivity (interim).** Alpine bindings expressible in the schema (`x-data`, `x-on:*`, …). Editor suppresses Alpine by default; React owns canvas state. This works but leaks a frontend library into the shared contract — supersede in [1.2](#12--semantic-interaction-api).

**1.1 — BEM / kebab naming.** `category` / `block` / `element` / `modifier` / `variant` / `is` / `has`, separate `parity.bem` / `parity.variant` / `parity.state` config, PHP/JS parity. Schema version stays `1.0` (additive). See [classes.md](classes.md).

---

## Current state

| Area | Status |
|------|--------|
| Package on Packagist | `^1.1` (latest 1.1.1) |
| Schema version | `1.0` |
| Schema builder / renderers | Stable for markup, classes, matches, slots |
| Class naming (BEM / kebab / state) | Shipped in 1.1 |
| Alpine-in-schema (`xData`, `xOn`, …) | Shipped; **deprecated by 1.2** |
| Semantic interaction API | Planned — [1.2](#12--semantic-interaction-api) |
| Reference theme (Sleak) | On Parity 1.1; dual-driver organizers still Alpine + React |

---

## Guiding principles

1. **Parity is the product.** Any feature that can diverge between Blade and the editor is not done until both runtimes agree and a test proves it.
2. **Describe behavior, not implementation.** The schema names contracts and roles (disclosure, trigger, panel). Renderers choose Alpine, React state, or another library.
3. **The schema is a public contract.** Additive keys/modes are schema-minor-friendly; breaking serialization needs a schema major and usually a package major.
4. **Fail at build time.** Malformed interaction graphs should break `parity:doctor`, not fail silently in Gutenberg.
5. **Laravel-native, WordPress adapted.** Schema and render layers stay host-agnostic.
6. **Small vocabulary, high coverage.** Prefer a handful of contracts that cover many UI skins over one API per widget.
7. **Editor is first-class.** Every interaction contract needs a React driver in the same release as the Blade driver — not “Blade first, editor later.”

---

## Decisions

### D1. Interactions are semantic contracts, not Alpine directives — Planned for 1.2

The schema describes *what* interactive behavior exists (roles, relationships, open mode, state source). It does **not** embed Alpine (or React) expressions.

**Rationale.** Alpine-in-schema forced `editor.alpine = suppress` and dual-driver hacks. A semantic layer lets Blade emit Alpine (or another library later) while React uses attributes/context natively — same promise as markup/classes, without leaking one runtime into the contract.

**Consequences.** `->xData()`, `->xInit()`, `->xShow()`, `->xCloak()`, `->xOn()`, `->xBind()` and their serialized Alpine attributes are **deprecated in 1.2** and removed in a later minor/major once Sleak (and docs) migrate. Prefer the interaction API for all new interactive components.

### D2. Contracts over one-off widgets — Planned for 1.2

Author against reusable contracts (disclosure, selection, overlay, …). Accordion and tabs are skins of those contracts, not separate schema primitives.

**Rationale.** Ten to fifteen author-facing patterns can share fewer underlying contracts, keeping the schema and both renderers maintainable.

### D3. Pilot two or three patterns before the full catalog — Planned for 1.2

Ship the authoring surface + both renderers for a **pilot set** first. Expand to the full 1.2 catalog only after parity fixtures and a reference-theme migration prove the model.

**Pilot (implement and harden first):**

1. **Disclosure** — collapse / single accordion item (trigger ↔ panel)
2. **Exclusive disclosure group** — accordion (one open, or configurable)
3. **Selection** — tabs / segmented control

**Then** roll out the remaining patterns listed under [1.2](#12--semantic-interaction-api).

### D4. State ownership is explicit

Each contract declares where open/selected state lives (component prop / block attribute, local UI state, etc.) so Blade and React do not invent conflicting sources.

### D5. ARIA falls out of the graph

Unique IDs, `aria-expanded` / `aria-controls` / roles are derived from the interaction graph where possible, not hand-authored Alpine strings.

---

## 1.2 — Semantic interaction API

Ships as package **1.2**. Additive schema fields (schema stays major `1.0` unless serialization proves breaking — prefer additive). Deprecates Alpine fluent helpers; does not remove them in 1.2.

### Goals

- Semantic fluent API + schema serialization for interaction contracts
- Blade renderer: `@parity/alpine` (`parityInteractions`) reads `data-parity-*`. No Alpine strings in the schema.
- React/editor renderer: native state, block attributes, context — never Alpine sync
- Parity fixtures: behavior description + ARIA/affordances (not identical `x-show` strings)
- Docs: authoring guide, migration from Alpine-in-schema
- `parity:doctor` validates interaction graphs (unknown contract, missing trigger/panel, orphan refs)

### Authoring direction

```php
Component::make('accordion-item', tag: 'div')
    ->interaction('disclosure', name: 'item')
        ->state('open')
        ->group('accordion')
        ->end()
    ->children([
        Node::make('trigger', tag: 'button')->participates('trigger', 'item'),
        Node::make('panel', tag: 'div')->participates('panel', 'item')->slot(),
    ]);
```

`participates()` is the role method. `role()` would collide with the HTML `role` attribute. The Alpine plugin and the React hooks are the drivers. See [interactions.md](interactions.md).

### Implementation order

1. **Schema + fluent seam** for contracts/roles/refs (additive JSON Schema)
2. **Pilot drivers** — disclosure, exclusive disclosure group, selection — Blade (Alpine) + React
3. **Parity fixtures + doctor rules** for the pilot
4. **Migrate Sleak accordion + tabs** onto the pilot; prove dual-driver without Alpine suppress fights
5. **Expand catalog** (patterns below) with the same dual-driver + fixture bar
6. **Deprecate** Alpine fluent API (`xData`, `xInit`, `xShow`, `xCloak`, `xOn`, `xBind`); docs warn; doctor may warn on use
7. **CHANGELOG / upgrading** notes for 1.2; removal scheduled for a later release

### Pattern catalog (1.2 target)

Author-facing patterns. Pilot rows first; the rest ship in the same 1.2 line once the pilot is green.

| # | Pattern | Contract family | Pilot |
|---|---------|-----------------|-------|
| 1 | Collapse / disclose | Disclosure | ✓ |
| 2 | Accordion (exclusive or multi-open group) | Exclusive / grouped disclosure | ✓ |
| 3 | Tabs / segmented selection | Selection | ✓ |
| 4 | Modal / dialog | Overlay | |
| 5 | Offcanvas / drawer | Overlay (side) | |
| 6 | Dropdown menu | Popover + dismiss | |
| 7 | Popover | Popover | |
| 8 | Tooltip | Tooltip | |
| 9 | Dismissible notice | Dismissible | |
| 10 | Boolean toggle (e.g. play/pause, theme affordance) | Toggle | |
| 11 | Disclosure navigation (mobile nav panel) | Disclosure + overlay traits | |
| 12 | Combobox / listbox (simple) | Selection (list) | |
| 13 | Tabs with URL/hash sync (optional) | Selection + state source | |
| 14 | Hover/focus submenu | Popover (hover/focus) | |
| 15 | Toast / transient status (optional stretch) | Dismissible + timer | |

Patterns 13–15 are included in the 1.2 *catalog goal* but may slip if the pilot + core overlays absorb the release; they must not block shipping disclosure/selection/overlay.

### Checklist

#### Pilot (must ship)

- [x] Schema shape + fluent API for disclosure, grouped disclosure, selection
- [x] Blade driver (`parityInteractions`) for the three pilots
- [x] React/editor driver for the three pilots (attributes/context; no Alpine)
- [x] ARIA + instance id integration
- [x] Parity fixtures for open/closed and selected states
- [x] `parity:doctor` rules for broken graphs
- [x] Sleak Accordion + Tabs migrated off raw Alpine schema bindings
- [x] Docs: interaction authoring + dual-driver notes

#### Full 1.2 catalog

- [ ] Modal / dialog
- [ ] Offcanvas / drawer
- [ ] Dropdown menu
- [ ] Popover
- [ ] Tooltip
- [ ] Dismissible notice
- [ ] Boolean toggle
- [ ] Disclosure navigation
- [ ] Simple combobox / listbox
- [ ] Optional: URL/hash-synced tabs, hover submenu, toast

#### Deprecation

- [x] Mark `xData` / `xInit` / `xShow` / `xCloak` / `xOn` / `xBind` deprecated in PHP (docblocks + upgrading.md)
- [x] Doctor warning when schemas still emit Alpine directive attributes from those helpers
- [ ] Remove Alpine fluent helpers in a follow-up release (not required to tag 1.2)
- [ ] `parity.editor.alpine` stays `suppress` while `x-*` schemas and server-rendered Alpine HTML still exist. Narrow it only after those are gone.

---

## Reference theme track (Sleak)

Sleak remains the proving ground for 1.2.

- [x] Pilot: Accordion + Tabs on semantic interactions (no schema-level Alpine)
- [ ] Modal / offcanvas / dropdown once those patterns land
- [ ] Keep `parity:doctor` green in theme CI
- [ ] Track workarounds as package issues, not theme-only forks
- [ ] Remaining schema-only component migrations (ongoing)

---

## Versioning policy

**Package version** — semver on PHP/JS API, config, hosts, published files.

**Schema version** (`Parity\Schema\Version::CURRENT`, currently `1.0`) — serialized contract for the editor runtime.

- Schema **minor**: additive keys/modes; older runtimes ignore unknowns; newer runtimes read older schemas.
- Schema **major**: breaking serialization; requires a package major.
- Package major does **not** necessarily imply a schema major.

**1.2 expectation:** additive interaction fields → keep schema major `1.0` (optionally advertise a schema minor in docs if useful). Deprecations are package-level; removal may be 1.3+ or 2.0 depending on breakage.

Documented in [upgrading.md](upgrading.md).

---

## Later / out of scope for 1.2

- Drag and drop, reordering, virtualized lists
- Rich form wizards / multi-step flows as interaction primitives
- First-class non-Alpine Blade drivers (HTMX, Stimulus, …) — seam should allow them later; Alpine remains the default Blade driver in 1.2
- Removing Alpine fluent helpers in the same tag as the new API (deprecate in 1.2, remove later)
- Global project CSS prefix and other deferred 1.1 naming items
