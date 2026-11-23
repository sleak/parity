import { describe, expect, it } from 'vitest';
import { SchemaRenderer } from './schemaRenderer.js';
import { isTruthy, selectionId } from './interactionResolver.js';

describe('interaction resolver', () => {
    it('builds stable selection ids', () => {
        expect(selectionId('tabs', 'option', 'Overview')).toBe('parity-tabs-option-overview');
        expect(selectionId('tabs', 'panel', 'Overview')).toBe('parity-tabs-panel-overview');
        expect(isTruthy(false)).toBe(false);
        expect(isTruthy('0')).toBe(false);
        expect(isTruthy(true)).toBe(true);
    });

    it('emits disclosure attributes from the schema', () => {
        const schema = {
            schemaVersion: '1.0',
            name: 'disclosure-item',
            tag: 'div',
            interactions: [
                { contract: 'disclosure', name: 'item', state: 'open', group: 'accordion', mode: null },
            ],
            children: {
                trigger: {
                    tag: 'button',
                    interaction: { role: 'trigger', for: 'item', value: null },
                },
                panel: {
                    tag: 'div',
                    interaction: { role: 'panel', for: 'item', value: null },
                },
            },
        };

        const renderer = new SchemaRenderer('disclosure-item', { open: false, instanceId: 'fix' }, schema);
        const root = renderer.renderComponentAttributes();
        const structure = renderer.renderStructure();

        expect(root['data-parity-state']).toBe('false');
        expect(root['data-parity-group']).toBe('accordion');
        expect(structure.trigger.attributes['aria-expanded']).toBe('false');
        expect(structure.trigger.attributes['aria-controls']).toBe('parity-fix-item-panel');
        expect(structure.panel.attributes.hidden).toBe(true);
        expect(structure.panel.attributes.role).toBe('region');
    });
});
