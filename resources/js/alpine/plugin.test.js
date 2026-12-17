import { describe, expect, it } from 'vitest';
import { nextSelectionIndex } from './selection.js';
import { bootParityInteractions, collapseTiming, isReactOwned } from './plugin.js';

const styleWith = (values) => ({
    getPropertyValue: (name) => values[name] ?? '',
});

describe('parity interactions plugin', () => {
    it('reads collapse timing from custom properties with 200ms ease as fallback', () => {
        expect(collapseTiming(styleWith({}))).toEqual({ duration: '200ms', easing: 'ease', ms: 200 });
        expect(collapseTiming(styleWith({
            '--parity-collapse-duration': ' 0.35s ',
            '--parity-collapse-easing': 'cubic-bezier(0.2, 0, 0, 1)',
        }))).toEqual({ duration: '0.35s', easing: 'cubic-bezier(0.2, 0, 0, 1)', ms: 350 });
        expect(collapseTiming(styleWith({ '--parity-collapse-duration': '0ms' })).ms).toBe(0);
        expect(collapseTiming(styleWith({ '--parity-collapse-duration': 'fast' })).duration).toBe('200ms');
        expect(collapseTiming(undefined).ms).toBe(200);
    });

    it('moves selection with arrow home and end keys', () => {
        expect(nextSelectionIndex(0, 3, 'ArrowRight')).toBe(1);
        expect(nextSelectionIndex(0, 3, 'ArrowLeft')).toBe(2);
        expect(nextSelectionIndex(1, 3, 'Home')).toBe(0);
        expect(nextSelectionIndex(1, 3, 'End')).toBe(2);
        expect(nextSelectionIndex(0, 3, 'Enter')).toBeNull();
    });

    it('skips roots owned by react', () => {
        const reactRoot = {
            closest(selector) {
                return selector === '[data-parity-owner="react"]' ? this : null;
            },
        };
        const serverRoot = {
            closest() {
                return null;
            },
        };

        expect(isReactOwned(reactRoot)).toBe(true);
        expect(isReactOwned(serverRoot)).toBe(false);
    });

    it('toggles a disclosure and leaves a react-owned root alone', () => {
        const clicks = [];
        const panel = {
            hidden: true,
            style: {},
            hasAttribute() {
                return false;
            },
            getAttribute(name) {
                return name === 'data-parity-for' ? 'item' : null;
            },
        };
        const trigger = {
            listeners: {},
            setAttribute(name, value) {
                this[name] = value;
            },
            getAttribute(name) {
                return name === 'data-parity-for' ? 'item' : (this[name] ?? null);
            },
            addEventListener(type, handler) {
                this.listeners[type] = handler;
            },
        };
        const disclosure = makeRoot('disclosure', {
            'data-parity-name': 'item',
            'data-parity-state': 'false',
        });
        disclosure.query = {
            'trigger:item': [trigger],
            'panel:item': [panel],
        };

        const react = makeRoot('disclosure', { 'data-parity-owner': 'react' });
        react.closest = () => react;

        const document = {
            readyState: 'complete',
            documentElement: null,
            querySelectorAll() {
                return [];
            },
        };
        globalThis.document = document;

        bootParityInteractions(collection([disclosure, react]));

        expect(disclosure.getAttribute('data-parity-open')).toBe('false');
        expect(react.getAttribute('data-parity-open')).toBeNull();

        trigger.listeners.click({ preventDefault() {
            clicks.push('click');
        } });

        expect(clicks).toEqual(['click']);
        expect(disclosure.getAttribute('data-parity-state')).toBe('true');
        expect(panel.hidden).toBe(false);
        expect(trigger['aria-expanded']).toBe('true');
    });
});

function makeRoot(contract, attributes) {
    const attrs = { 'data-parity-interaction': contract, ...attributes };

    return {
        attrs,
        listeners: {},
        query: {},
        nodeType: 1,
        style: {},
        classList: { toggle() {} },
        getAttribute(name) {
            return attrs[name] ?? null;
        },
        setAttribute(name, value) {
            attrs[name] = value;
        },
        hasAttribute(name) {
            return attrs[name] !== undefined;
        },
        closest() {
            return null;
        },
        matches(selector) {
            return selector === '[data-parity-interaction]';
        },
        contains() {
            return true;
        },
        addEventListener(type, handler) {
            this.listeners[type] = handler;
        },
        dispatchEvent(event) {
            this.listeners[event.type]?.(event);
        },
        querySelectorAll(selector) {
            const match = selector.match(/data-parity-role="([^"]+)"/);

            if (! match) {
                return [];
            }

            return this.query[`${match[1]}:${this.getAttribute('data-parity-name')}`] ?? [];
        },
    };
}

function collection(elements) {
    return {
        nodeType: 1,
        matches() {
            return false;
        },
        querySelectorAll() {
            return elements;
        },
    };
}
