import { describe, expect, it } from 'vitest';
import { isReactOwned } from './plugin.js';
import { nextSelectionIndex } from './selection.js';
import { selectionId } from '../render/interactionResolver.js';

describe('selection keyboard', () => {
    it('moves and wraps the selected index', () => {
        expect(nextSelectionIndex(0, 3, 'ArrowRight')).toBe(1);
        expect(nextSelectionIndex(2, 3, 'ArrowDown')).toBe(0);
        expect(nextSelectionIndex(0, 3, 'ArrowLeft')).toBe(2);
        expect(nextSelectionIndex(1, 3, 'Home')).toBe(0);
        expect(nextSelectionIndex(0, 3, 'End')).toBe(2);
        expect(nextSelectionIndex(0, 3, 'Enter')).toBeNull();
    });

    it('builds the same ids as the php resolver', () => {
        expect(selectionId('tabs', 'option', 'Overview')).toBe('parity-tabs-option-overview');
        expect(selectionId('tabs', 'panel', 'tab item')).toBe('parity-tabs-panel-tab-item');
    });

    it('skips interaction roots owned by react', () => {
        expect(isReactOwned({ closest: () => null })).toBe(false);
        expect(isReactOwned({ closest: () => ({}) })).toBe(true);
    });
});
