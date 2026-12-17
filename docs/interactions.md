# Interactions

The schema describes behavior. Alpine and React are adapters.

`schemaVersion` stays `1.0`. The fields are additive.

## Authoring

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

`state` is the prop that holds the initial value. On the published page Alpine keeps local UI state after that. It does not write back to WordPress. In Gutenberg the same prop is the block attribute.

`mode` on a `disclosure-group` names a boolean prop. Truthy means exclusive. Falsy means multiple.

```php
Component::make('accordion', tag: 'div')
    ->interaction('disclosure-group', name: 'accordion')
        ->mode('single')
        ->end();
```

```php
Component::make('tabs', tag: 'nav')
    ->interaction('selection', name: 'tabs')
        ->state('defaultTab')
        ->end();
```

Pilot contracts:

| Contract | Roles |
|----------|--------|
| `disclosure` | `trigger`, `panel` |
| `disclosure-group` | none; descendant disclosures share `data-parity-group` |
| `selection` | `tablist`, `option`, `panel` |

A participant whose interaction lives on a parent block is still valid. Tabs panels are separate blocks and use `participates('panel', 'tabs', 'id')`. The value argument is the prop stored in `data-parity-value`. Options rendered in a PHP loop use `parity_participant()`:

```blade
<button {!! parity_participant('option', 'tabs', $tab['id'], $selected) !!}>
```

The resolver derives ids and ARIA. Disclosure ids come from the instance id bag (`parity-{instance}-item-trigger`). Selection ids are shared across components: `parity-{interaction}-option-{value}` and `parity-{interaction}-panel-{value}`.

`data-parity-collapse` on a panel opts into a height transition. It is not `x-collapse`.

Set `--parity-collapse-duration` and `--parity-collapse-easing` on the panel to follow the host's motion tokens (`200ms` and `ease` by default, `0s` turns the animation off). Only `height` animates: put open-state padding on an element inside the panel, not on the panel, so it does not jump.

```css
[data-parity-collapse] {
    --parity-collapse-duration: var(--motion-duration-medium);
    --parity-collapse-easing: var(--motion-easing-standard);
}
```

## Frontend

`@parity/alpine` exports `parityInteractions`. Register it on the Alpine instance the page already owns:

```js
import { parityInteractions } from '@parity/alpine';

Alpine.plugin(parityInteractions);
```

The plugin walks `[data-parity-interaction]`. It skips any root inside `[data-parity-owner="react"]`.

## Editor

`createComponent` sets `data-parity-owner="react"` on every canvas root. `useDisclosure` and `useSelection` from `@parity/runtime` read the graph from `window.parity.config` and write block attributes.

`parity.editor.alpine` stays `suppress`. Schema `x-*` attributes are still omitted on the canvas. The iframe may boot Alpine, including `parityInteractions`, so ACF blocks and other server-rendered HTML keep working. React roots are excluded by the owner attribute.

`xData`, `xInit`, `xShow`, `xCloak`, `xOn`, and `xBind` are deprecated. `parity:doctor` warns when a schema still emits those directives and errors on an unknown contract, a duplicate name, a disclosure missing a trigger or panel, or a participant that references an interaction it cannot see.
